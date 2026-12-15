<?php

use App\Models\Machine;
use App\Models\MachineStatus;
use App\Models\Process;
use App\Models\Project;
use App\Models\TimeChangeRequest;
use App\Models\TimeLog;
use App\Models\TimeRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('admin direct log changes save unattended processes with matching log times', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $project = Project::factory()->create();
    $machine = Machine::factory()->create(['company' => 'ZT']);
    $positionId = DB::table('positions')->insertGetId([
        'project_id' => $project->id,
        'name' => 'Position A',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $record = TimeRecord::create([
        'user_id' => $admin->id,
        'project_id' => $project->id,
        'position_id' => $positionId,
        'machine_id' => $machine->id,
        'start_time' => now()->subHour(),
    ]);
    $status = MachineStatus::create([
        'name' => 'Ohne Aufsicht',
        'active' => true,
    ]);

    $process = Process::create([
        'project_id' => $project->id,
        'position_id' => $positionId,
        'machine_id' => $machine->id,
        'time_record_id' => $record->id,
        'name' => 'Existing process',
        'start_time' => now()->subHours(2),
        'end_time' => now()->subHour(),
        'total_seconds' => 3600,
    ]);
    $logStart = now()->subMinutes(50)->startOfSecond();
    $logEnd = now()->subMinutes(20)->startOfSecond();
    $processStart = now()->subHours(3)->startOfSecond();
    $processEnd = $processStart->copy()->addMinutes(45);

    $this->actingAs($admin)
        ->from(route('admin.time.change-logs', $record->id))
        ->get(route('admin.time.change-logs', $record->id))
        ->assertOk()
        ->assertSeeText('Manuelle Prozesse bearbeiten');

    $this->actingAs($admin)
        ->from(route('admin.time.change-logs', $record->id))
        ->post(route('admin.time.store-changed-logs', $record->id), [
            'logs' => [[
                'status_id' => $status->id,
                'start_time' => $logStart->format('Y-m-d\TH:i:s'),
                'end_time' => $logEnd->format('Y-m-d\TH:i:s'),
            ]],
            'processes' => [
                [
                    'id' => $process->id,
                    'name' => 'Updated process',
                    'start_time' => $processStart->format('Y-m-d\TH:i:s'),
                    'end_time' => $processEnd->format('Y-m-d\TH:i:s'),
                    'delete' => 'false',
                ],
                [
                    'name' => 'Ohne Aufsicht (automatisch)',
                    'start_time' => $logStart->format('Y-m-d\TH:i:s'),
                    'end_time' => $logEnd->format('Y-m-d\TH:i:s'),
                ],
            ],
            'record_start_time' => $logStart->format('Y-m-d\TH:i:s'),
            'record_end_time' => $logEnd->format('Y-m-d\TH:i:s'),
            'reason' => 'Admin direct edit',
        ])
        ->assertRedirect(route('admin.time.change-logs', $record->id));

    $createdLog = TimeLog::where('time_record_id', $record->id)->firstOrFail();
    $createdProcess = Process::where('time_record_id', $record->id)
        ->where('name', 'Ohne Aufsicht (automatisch)')
        ->firstOrFail();

    expect($createdLog->machine_status_id)->toBe($status->id)
        ->and(Carbon::parse($createdLog->start_time)->format('Y-m-d H:i:s'))->toBe($logStart->format('Y-m-d H:i:s'))
        ->and(Carbon::parse($createdLog->end_time)->format('Y-m-d H:i:s'))->toBe($logEnd->format('Y-m-d H:i:s'))
        ->and($createdProcess->start_time->format('Y-m-d H:i:s'))->toBe($logStart->format('Y-m-d H:i:s'))
        ->and($createdProcess->end_time->format('Y-m-d H:i:s'))->toBe($logEnd->format('Y-m-d H:i:s'))
        ->and($createdProcess->total_seconds)->toBe(1800)
        ->and($process->fresh()->name)->toBe('Updated process');

    $this->actingAs($admin)
        ->get(route('admin.time.show', $record->id))
        ->assertOk()
        ->assertSeeText('Manuelle Prozesse')
        ->assertSeeText('Ohne Aufsicht (automatisch)')
        ->assertSeeText($logStart->format('d.m.Y H:i:s'))
        ->assertSeeText($logEnd->format('d.m.Y H:i:s'));

    $payload = json_decode(TimeChangeRequest::latest()->firstOrFail()->payload, true);
    expect($payload['logs'])->toHaveCount(1)
        ->and($payload['processes'])->toHaveCount(2);
});
