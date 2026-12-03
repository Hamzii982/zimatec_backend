<?php

use App\Models\Machine;
use App\Models\MachineStatus;
use App\Models\Project;
use App\Models\TimeLog;
use App\Models\TimeRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('weekly overview rounds each row once and totals the displayed quarter-hours', function () {
    $user = User::factory()->create(['role' => 'admin']);
    $project = Project::factory()->create();
    $machine = Machine::factory()->create(['company' => 'ZT']);
    $status = MachineStatus::firstOrCreate(['name' => 'Rustzeit']);
    $date = now()->startOfWeek()->addDay()->setTime(8, 0);

    foreach (['Position 1', 'Position 2'] as $name) {
        $positionId = DB::table('positions')->insertGetId([
            'project_id' => $project->id,
            'name' => $name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $start = $date->copy();

        $record = TimeRecord::create([
            'user_id' => $user->id,
            'project_id' => $project->id,
            'position_id' => $positionId,
            'machine_id' => $machine->id,
            'start_time' => $start,
            'end_time' => $start->copy()->addMinutes(36),
        ]);

        TimeLog::create([
            'time_record_id' => $record->id,
            'machine_status_id' => $status->id,
            'start_time' => $start,
            'end_time' => $start->copy()->addMinutes(36),
        ]);
    }

    $this->actingAs($user)
        ->get(route('admin.time.overview'))
        ->assertOk()
        ->assertSeeTextInOrder(['0,50', '0,50', '1,00']);
});
