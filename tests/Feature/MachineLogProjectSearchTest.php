<?php

use App\Models\Process;
use App\Models\Project;
use App\Repositories\MachineLogRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;

uses(RefreshDatabase::class);

test('legacy machine logs can search projects by name and ZT or ZF while filtering by day', function () {
    $matchedProject = Project::factory()->create([
        'project_name' => 'Searchable machine project',
        'auftragsnummer_zt' => 'ZT-LOG-4821',
        'auftragsnummer_zf' => 'ZF-LOG-1753',
    ]);
    $otherProject = Project::factory()->create([
        'project_name' => 'Unrelated machine project',
        'auftragsnummer_zt' => 'ZT-OTHER-4821',
        'auftragsnummer_zf' => 'ZF-OTHER-1753',
    ]);
    $startTime = now()->startOfDay()->addHours(8);

    foreach ([$matchedProject, $otherProject] as $project) {
        Process::create([
            'project_id' => $project->id,
            'name' => 'Test process',
            'start_time' => $startTime,
            'end_time' => $startTime->copy()->addHour(),
            'total_seconds' => 3600,
        ]);
    }

    $repository = app(MachineLogRepository::class);

    foreach (['Searchable machine project', 'ZT-LOG-4821', 'ZF-LOG-1753'] as $search) {
        $projects = $repository->filter(Request::create('/admin/time/logs_old', 'GET', [
            'search' => $search,
            'day' => $startTime->toDateString(),
        ]))['projects'];

        expect($projects->getCollection()->modelKeys())->toBe([$matchedProject->id]);
    }
});
