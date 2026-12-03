<?php

use App\Models\Machine;
use App\Models\MachineStatus;
use App\Models\Lager;
use App\Models\Material;
use App\Models\Project;
use App\Models\ProjectStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('admin dashboard uses timeline status categories for activity totals and heatmap', function () {
    $this->travelTo(now()->startOfDay()->addHours(18));

    $user = User::factory()->create();
    $project = Project::factory()->create();
    $machine = Machine::factory()->create(['company' => 'ZT']);
    $positionId = DB::table('positions')->insertGetId([
        'project_id' => $project->id,
        'name' => 'Position 1',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $start = now()->startOfDay()->addHours(8);
    $recordId = DB::table('time_records')->insertGetId([
        'user_id' => $user->id,
        'project_id' => $project->id,
        'position_id' => $positionId,
        'machine_id' => $machine->id,
        'start_time' => $start,
        'end_time' => $start->copy()->addHours(6),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    foreach ([
        ['Rustzeit', 0, 1],
        ['Mit Aufsicht', 1, 3],
        ['Ohne Aufsicht', 3, 6],
    ] as [$statusName, $startHour, $endHour]) {
        $status = MachineStatus::firstOrCreate(['name' => $statusName]);

        DB::table('time_logs')->insert([
            'time_record_id' => $recordId,
            'machine_status_id' => $status->id,
            'start_time' => $start->copy()->addHours($startHour),
            'end_time' => $start->copy()->addHours($endHour),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    $runningRecordId = DB::table('time_records')->insertGetId([
        'user_id' => $user->id,
        'project_id' => $project->id,
        'position_id' => $positionId,
        'machine_id' => $machine->id,
        'start_time' => now()->startOfDay()->addHours(17),
        'end_time' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('time_logs')->insert([
        'time_record_id' => $runningRecordId,
        'machine_status_id' => MachineStatus::firstOrCreate(['name' => 'Rustzeit'])->id,
        'start_time' => now()->startOfDay()->addHours(17),
        'end_time' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $response = $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertDontSee('Rustzeit + Mit Aufsicht; laufende Buchungen bis jetzt')
        ->assertDontSee('Aktuelle Ausnahmen, die geprüft werden sollten');

    expect(strpos($response->getContent(), 'Gebuchte Stunden heute'))
        ->toBeLessThan(strpos($response->getContent(), 'Maschinenaktivität nach Tagesstunde'));

    expect($response->viewData('mostActiveUser')->hours)->toEqual(3)
        ->and($response->viewData('mostActiveMachine')->hours)->toEqual(5)
        ->and(array_sum($response->viewData('activityHeatmap')['data'][0]))->toEqual(5)
        ->and($response->viewData('dailyWorkSummary')['totalHours'])->toEqual(4)
        ->and($response->viewData('dailyWorkSummary')['byUser'][0]['hours'])->toEqual(4)
        ->and($response->viewData('dailyWorkSummary')['byProject'][0]['hours'])->toEqual(4);
});

test('admin dashboard shows project status and current actionable exceptions', function () {
    $status = ProjectStatus::create(['name' => 'In Arbeit', 'color' => '#123456']);
    $atRiskProject = Project::factory()->create([
        'project_name' => 'Bald fällig',
        'project_status_id' => $status->id,
        'start_time' => now(),
        'end_time' => now()->addDays(3),
    ]);
    $upcomingProject = Project::factory()->create([
        'project_name' => 'Später fällig',
        'project_status_id' => $status->id,
        'end_time' => now()->addDays(10),
    ]);
    Project::factory()->create([
        'project_name' => 'Noch nicht relevant',
        'project_status_id' => $status->id,
        'end_time' => now()->addDays(31),
    ]);

    $lager = Lager::create([
        'name' => 'Testlager',
        'description' => 'test',
        'type' => 'standard',
        'is_active' => true,
        'status' => 'active',
    ]);
    Material::create([
        'name' => 'Niedriger Bestand',
        'code' => 'LOW-001',
        'quantity' => 1,
        'on_hold_quantity' => 0,
        'order_quantity' => 0,
        'threshold' => 3,
        'unit' => 'Stück',
        'lager_id' => $lager->id,
        'is_active' => true,
    ]);
    Material::create([
        'name' => 'Ohne Meldebestand',
        'code' => 'NO-THRESHOLD',
        'quantity' => 0,
        'lager_id' => $lager->id,
        'is_active' => true,
    ]);
    Material::create([
        'name' => 'Ausreichend bestellt',
        'code' => 'ORDERED-01',
        'quantity' => 1,
        'order_quantity' => 3,
        'threshold' => 3,
        'lager_id' => $lager->id,
        'is_active' => true,
    ]);

    $response = $this->actingAs(User::factory()->create(['role' => 'admin']))
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('In Arbeit')
        ->assertSee('Gebuchte Stunden heute')
        ->assertSee('Offene Handlungsbedarfe')
        ->assertSee('Niedriger Bestand');

    expect($response->viewData('overdueAndAtRiskProjects')->pluck('id')->all())
        ->toContain($atRiskProject->id)
        ->not->toContain($upcomingProject->id)
        ->and($response->viewData('upcomingDeadlines')->pluck('id')->all())
        ->toContain($upcomingProject->id)
        ->not->toContain($atRiskProject->id);

    expect($response->viewData('atRiskProjectCount'))->toEqual(1)
        ->and($response->viewData('lowStockCount'))->toEqual(1);
});
