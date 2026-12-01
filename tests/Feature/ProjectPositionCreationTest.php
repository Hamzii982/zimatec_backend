<?php

use App\Models\Project;
use App\Models\ProjectStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('project creation form shows the optional position count only when selected', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    $response = $this->actingAs($admin)->get(route('admin.projects.create'));

    $response->assertOk()
        ->assertSee('Mit Positionen')
        ->assertSee('Anzahl der Positionen')
        ->assertSee('id="position_count_field" class="mt-2 d-none"', false)
        ->assertSee('name="position_count"', false)
        ->assertSee('disabled', false);
});

test('admin can create a project with numbered positions', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $status = ProjectStatus::create(['name' => 'Neu']);

    $response = $this->actingAs($admin)->post(route('admin.projects.store'), [
        'project_name' => 'Auftrag mit Positionen',
        'project_status_id' => $status->id,
        'auftragsnummer_zt' => 'ZT-POS-001',
        'save_to_db' => '1',
        'with_positions' => '1',
        'position_count' => '3',
    ]);

    $project = Project::where('project_name', 'Auftrag mit Positionen')->firstOrFail();

    $response->assertRedirect(route('admin.projects.show', $project));
    expect($project->positions()->orderBy('id')->pluck('name')->all())
        ->toBe(['1', '2', '3']);

    $this->assertDatabaseCount('positions', 3);
    $this->assertDatabaseHas('positions', [
        'project_id' => $project->id,
        'name' => '3',
    ]);
});

test('project creation without the positions option creates no positions', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $status = ProjectStatus::create(['name' => 'Neu']);

    $response = $this->actingAs($admin)->post(route('admin.projects.store'), [
        'project_name' => 'Auftrag ohne Positionen',
        'project_status_id' => $status->id,
        'auftragsnummer_zt' => 'ZT-POS-002',
        'save_to_db' => '1',
        'position_count' => '3',
    ]);

    $project = Project::where('project_name', 'Auftrag ohne Positionen')->firstOrFail();

    $response->assertRedirect(route('admin.projects.show', $project));
    expect($project->positions)->toBeEmpty();
    $this->assertDatabaseCount('positions', 0);
});

test('requested position count must be between one and one hundred', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $status = ProjectStatus::create(['name' => 'Neu']);

    $this->actingAs($admin)->post(route('admin.projects.store'), [
        'project_name' => 'Ungültige Positionen',
        'project_status_id' => $status->id,
        'auftragsnummer_zt' => 'ZT-POS-003',
        'save_to_db' => '1',
        'with_positions' => '1',
        'position_count' => '0',
    ])->assertSessionHasErrors('position_count');

    expect(Project::where('project_name', 'Ungültige Positionen')->exists())->toBeFalse();
    $this->assertDatabaseCount('positions', 0);
});
