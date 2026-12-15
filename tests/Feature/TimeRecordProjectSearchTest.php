<?php

use App\Models\Machine;
use App\Models\Project;
use App\Models\TimeRecord;
use App\Models\User;
use App\Services\Time\TimeRecordService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

test('time records can be filtered by project name and ZT or ZF order number', function () {
    $user = User::factory()->create(['role' => 'admin']);
    $machine = Machine::factory()->create(['company' => 'ZT']);

    $matchedProject = Project::factory()->create([
        'project_name' => 'Searchable bracket',
        'auftragsnummer_zt' => 'ZT-SEARCH-4821',
        'auftragsnummer_zf' => 'ZF-SEARCH-1753',
    ]);
    $otherProject = Project::factory()->create([
        'project_name' => 'Unrelated component',
        'auftragsnummer_zt' => 'ZT-OTHER-4821',
        'auftragsnummer_zf' => 'ZF-OTHER-1753',
    ]);

    $matchedPositionId = DB::table('positions')->insertGetId([
        'project_id' => $matchedProject->id,
        'name' => 'Matched position',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $otherPositionId = DB::table('positions')->insertGetId([
        'project_id' => $otherProject->id,
        'name' => 'Other position',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $matchedRecord = TimeRecord::create([
        'user_id' => $user->id,
        'project_id' => $matchedProject->id,
        'position_id' => $matchedPositionId,
        'machine_id' => $machine->id,
        'start_time' => now(),
    ]);
    TimeRecord::create([
        'user_id' => $user->id,
        'project_id' => $otherProject->id,
        'position_id' => $otherPositionId,
        'machine_id' => $machine->id,
        'start_time' => now(),
    ]);

    $service = app(TimeRecordService::class);

    foreach (['Searchable bracket', 'ZT-SEARCH-4821', 'ZF-SEARCH-1753'] as $search) {
        $records = $service->getRecordsPageData(
            Request::create('/admin/time/records', 'GET', ['search' => $search])
        )['records'];

        expect($records->getCollection()->modelKeys())->toBe([$matchedRecord->id]);
    }
});
