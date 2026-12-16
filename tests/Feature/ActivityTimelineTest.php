<?php

use App\Models\Machine;
use App\Models\MachineStatus;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('activity timeline filters log dates and separates user and machine status time', function () {
    $user = User::factory()->create();
    $project = Project::factory()->create();
    $machine = Machine::factory()->create(['company' => 'ZT']);
    $positionId = DB::table('positions')->insertGetId([
        'project_id' => $project->id,
        'name' => 'Position 1',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $recordId = DB::table('time_records')->insertGetId([
        'user_id' => $user->id,
        'project_id' => $project->id,
        'position_id' => $positionId,
        'machine_id' => $machine->id,
        'start_time' => '2026-03-10 08:00:00',
        'end_time' => '2026-03-10 14:00:00',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    foreach ([
        ['Rustzeit', '08:00:00', '09:00:00'],
        ['Mit Aufsicht', '09:00:00', '11:00:00'],
        ['Ohne Aufsicht', '11:00:00', '14:00:00'],
    ] as [$statusName, $startTime, $endTime]) {
        $status = MachineStatus::firstOrCreate(['name' => $statusName]);

        DB::table('time_logs')->insert([
            'time_record_id' => $recordId,
            'machine_status_id' => $status->id,
            'start_time' => "2026-03-10 {$startTime}",
            'end_time' => "2026-03-10 {$endTime}",
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    $nextDayRecordId = DB::table('time_records')->insertGetId([
        'user_id' => $user->id,
        'project_id' => $project->id,
        'position_id' => $positionId,
        'machine_id' => $machine->id,
        'start_time' => '2026-03-11 08:00:00',
        'end_time' => '2026-03-11 09:00:00',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $rustzeit = MachineStatus::firstOrCreate(['name' => 'Rustzeit']);
    DB::table('time_logs')->insert([
        'time_record_id' => $nextDayRecordId,
        'machine_status_id' => $rustzeit->id,
        'start_time' => '2026-03-11 08:00:00',
        'end_time' => '2026-03-11 09:00:00',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs(User::factory()->create(['role' => 'admin']));

    $this->get(route('admin.time.activity-timeline'))
        ->assertOk()
        ->assertSee('Maschinenzeit')
        ->assertDontSee('Activity Timeline');

    $data = $this->getJson(route('admin.time.activity-timeline.data', [
        'start_date' => '2026-03-10',
        'end_date' => '2026-03-10',
    ]))->assertOk()->json();

    expect($data['userActivity']['chartData'])->toHaveCount(1)
        ->and($data['userActivity']['chartData'][0]['hours'])->toEqual(3)
        ->and($data['machineActivity']['chartData'])->toHaveCount(1)
        ->and($data['machineActivity']['chartData'][0]['hours'])->toEqual(5)
        ->and($data['detailedActivity'])->toHaveCount(1)
        ->and($data['detailedActivity'][0]['userDuration'])->toEqual(3)
        ->and($data['detailedActivity'][0]['machineDuration'])->toEqual(5);

    $nextDayData = $this->getJson(route('admin.time.activity-timeline.data', [
        'start_date' => '2026-03-11',
        'end_date' => '2026-03-11',
    ]))->assertOk()->json();

    expect($nextDayData['userActivity']['chartData'])->toHaveCount(1)
        ->and($nextDayData['userActivity']['chartData'][0]['hours'])->toEqual(1)
        ->and($nextDayData['machineActivity']['chartData'])->toBeEmpty();
});

test('activity timeline rejects a date range with an end before its start', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->getJson(route('admin.time.activity-timeline.data', [
            'start_date' => '2026-03-11',
            'end_date' => '2026-03-10',
        ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('end_date');
});
