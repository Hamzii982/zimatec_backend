<?php

use App\Models\Bauteil;
use App\Models\Lager;
use App\Models\Material;
use App\Models\MaterialType;
use App\Models\Position;
use App\Models\Project;
use App\Models\ProjectStatus;
use App\Models\Role;
use App\Models\User;

beforeEach(function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
});

it('opens the full search page directly and supports an empty query', function () {
    $this->get(route('admin.search'))
        ->assertOk()
        ->assertViewIs('admin.home.search');
});

it('accepts q and the legacy keyword parameter for project search', function () {
    $project = Project::factory()->create([
        'project_name' => 'Bracket Assembly',
        'auftragsnummer_zt' => 'PRJ-1042',
    ]);

    $this->get(route('admin.search', ['q' => 'Bracket']))
        ->assertOk()
        ->assertSeeText($project->project_name)
        ->assertSee(route('admin.projects.show', ['project' => $project]));

    $this->get(route('admin.search', ['keyword' => 'Bracket']))
        ->assertOk()
        ->assertSeeText($project->project_name)
        ->assertSee(route('admin.projects.show', ['project' => $project]));
});

it('searches users by name and email', function () {
    $user = User::factory()->create([
        'name' => 'Hamza Mehmood',
        'email' => 'hamza@example.test',
        'department' => 'Werkstatt',
        'company' => 'ZT',
    ]);

    foreach (['Hamza', 'hamza@example.test'] as $query) {
        $this->get(route('admin.search', ['q' => $query, 'type' => 'users']))
            ->assertOk()
            ->assertSeeText($user->name)
            ->assertSee(route('admin.users.edit', ['user' => $user]));
    }

    foreach (['Werkstatt', 'ZT'] as $query) {
        $this->get(route('admin.search', ['q' => $query, 'type' => 'users']))
            ->assertOk()
            ->assertDontSeeText($user->name);
    }

    $this->get(route('admin.search', [
        'type' => 'users',
        'department' => 'Werkstatt',
        'company' => 'ZT',
    ]))->assertOk()->assertSeeText($user->name);
});

it('searches materials by code, description, type, shelf, and warehouse', function () {
    $lager = Lager::create([
        'name' => 'Nordlager',
        'is_active' => true,
    ]);
    $materialType = MaterialType::create([
        'name' => 'Aluminium',
        'color' => '#64748B',
    ]);
    $material = Material::create([
        'name' => 'Aluminium bracket',
        'code' => 'MAT-1042',
        'description' => 'Replacement support',
        'quantity' => 14,
        'lager_id' => $lager->id,
        'material_type_id' => $materialType->id,
        'is_active' => true,
    ]);

    foreach (['MAT-1042', 'Replacement', 'Aluminium', 'Nordlager'] as $query) {
        $this->get(route('admin.search', ['q' => $query, 'type' => 'materials']))
            ->assertOk()
            ->assertSeeText($material->name)
            ->assertSee(route('admin.tablar.show', ['lager_id' => $lager->id, 'id' => $material->id]));
    }
});

it('ranks an exact project order number before partial matches', function () {
    $partial = Project::factory()->create([
        'project_name' => 'PRJ-1042 replacement part',
        'auftragsnummer_zt' => 'PRJ-2042',
    ]);
    $exact = Project::factory()->create([
        'project_name' => 'Replacement bracket',
        'auftragsnummer_zt' => 'PRJ-1042',
    ]);

    $response = $this->get(route('admin.search', ['q' => 'PRJ-1042', 'type' => 'projects']))
        ->assertOk();

    $projects = $response->viewData('results')['projects'];

    expect($projects[0]['id'])->toBe($exact->id)
        ->and($projects[0]['id'])->not->toBe($partial->id);
});

it('parses a type prefix and returns suggestions for the selected scope', function () {
    $project = Project::factory()->create([
        'project_name' => 'Bracket fixture',
    ]);
    User::factory()->create(['name' => 'Bracket User']);

    $this->get(route('admin.search', ['q' => 'p:Bracket']))
        ->assertOk()
        ->assertSeeText($project->project_name)
        ->assertDontSeeText('Bracket User');

    $this->getJson(route('admin.search.suggestions', [
        'q' => 'Bracket',
        'scope' => 'projects',
    ]))
        ->assertOk()
        ->assertJsonPath('scope', 'projects')
        ->assertJsonPath('counts.projects', 1)
        ->assertJsonPath('results.projects.0.title', $project->project_name);
});

it('filters projects by status and related positions and components', function () {
    $status = ProjectStatus::create(['name' => 'In Arbeit']);
    $withRelations = Project::factory()->create([
        'project_name' => 'Filtered project',
        'project_status_id' => $status->id,
    ]);
    Position::create([
        'project_id' => $withRelations->id,
        'name' => 'Position A',
    ]);
    Bauteil::create([
        'project_id' => $withRelations->id,
        'name' => 'Bauteil A',
    ]);

    $withoutRelations = Project::factory()->create([
        'project_name' => 'Unrelated project',
        'project_status_id' => $status->id,
    ]);

    $this->get(route('admin.search', [
        'type' => 'projects',
        'project_status_id' => $status->id,
        'has_positions' => 'yes',
        'has_bauteile' => 'yes',
    ]))
        ->assertOk()
        ->assertSeeText($withRelations->project_name)
        ->assertDontSeeText($withoutRelations->project_name);
});

it('filters users by user type, company, role, and department', function () {
    $adminRole = Role::create([
        'name' => 'search_admin',
        'label' => 'Search Admin',
        'is_admin' => true,
    ]);
    $admin = User::factory()->create([
        'name' => 'Admin Match',
        'role' => 'user',
        'role_id' => $adminRole->id,
        'company' => 'ZT',
        'department' => 'Büro',
    ]);
    $regular = User::factory()->create([
        'name' => 'Regular Match',
        'role' => 'user',
        'company' => 'ZT',
        'department' => 'Büro',
    ]);

    $this->get(route('admin.search', [
        'type' => 'users',
        'company' => 'ZT',
        'department' => 'Büro',
        'user_type' => 'admin',
        'role_id' => $adminRole->id,
    ]))
        ->assertOk()
        ->assertSeeText($admin->name)
        ->assertDontSeeText($regular->name);
});

it('paginates single-type results while preserving the query and filters', function () {
    foreach (range(1, 21) as $index) {
        User::factory()->create([
            'name' => "Pagination User {$index}",
            'company' => 'ZT',
        ]);
    }

    $firstPage = $this->get(route('admin.search', [
        'q' => 'Pagination',
        'type' => 'users',
        'company' => 'ZT',
    ]))->assertOk();

    expect($firstPage->viewData('paginator')->currentPage())->toBe(1)
        ->and($firstPage->viewData('paginator')->count())->toBe(20);

    $secondPage = $this->get(route('admin.search', [
        'q' => 'Pagination',
        'type' => 'users',
        'company' => 'ZT',
        'page' => 2,
    ]))->assertOk();

    expect($secondPage->viewData('paginator')->currentPage())->toBe(2)
        ->and($secondPage->viewData('paginator')->count())->toBe(1)
        ->and($secondPage->viewData('paginator')->url(1))->toContain('q=Pagination')
        ->and($secondPage->viewData('paginator')->url(1))->toContain('company=ZT');
});

it('shows actionable guidance when a scoped search has no results', function () {
    $query = 'NoSuchMaterialExists';

    $this->get(route('admin.search', [
        'q' => $query,
        'type' => 'materials',
    ]))
        ->assertOk()
        ->assertSeeText(__('search.no_results_for', ['query' => $query]))
        ->assertSeeText(__('search.no_results_hint'))
        ->assertSeeText(__('search.search_all_types'))
        ->assertSee(route('admin.search', ['q' => $query, 'type' => 'all']));
});

it('filters materials by warehouse, category, quantity, and active state without a query', function () {
    $lager = Lager::create([
        'name' => 'Search Lager',
        'is_active' => true,
    ]);
    $materialType = MaterialType::create([
        'name' => 'Search Type',
        'color' => '#64748B',
    ]);
    $matching = Material::create([
        'name' => 'Matching material',
        'quantity' => 12,
        'lager_id' => $lager->id,
        'material_type_id' => $materialType->id,
        'is_active' => true,
    ]);
    $nonMatching = Material::create([
        'name' => 'Inactive material',
        'quantity' => 2,
        'lager_id' => $lager->id,
        'material_type_id' => $materialType->id,
        'is_active' => false,
    ]);

    $this->get(route('admin.search', [
        'type' => 'materials',
        'lager_id' => $lager->id,
        'material_type_id' => $materialType->id,
        'quantity_min' => 10,
        'is_active' => '1',
    ]))
        ->assertOk()
        ->assertSeeText($matching->name)
        ->assertDontSeeText($nonMatching->name);
});

it('omits project results when the projects module is disabled', function () {
    $project = Project::factory()->create(['project_name' => 'Disabled module project']);
    config(['modules.projects' => false]);

    $response = $this->get(route('admin.search', ['q' => 'Disabled module project']))
        ->assertOk();

    expect($response->viewData('counts')['projects'])->toBe(0)
        ->and($response->viewData('results')['projects'])->toBe([]);
});

it('keeps result snippets escaped and never exposes user credentials in suggestions', function () {
    $user = User::factory()->create([
        'name' => '<script>alert(1)</script>',
        'email' => 'safe@example.test',
    ]);

    $this->get(route('admin.search', ['q' => '<script>alert(1)</script>', 'type' => 'users']))
        ->assertOk()
        ->assertDontSee('<script>alert(1)</script>', false);

    $response = $this->getJson(route('admin.search.suggestions', [
        'q' => 'safe@example.test',
        'scope' => 'users',
    ]))->assertOk();

    expect($response->json('results.users.0.id'))->toBe($user->id)
        ->and(json_encode($response->json()))->not->toContain('password');
});

it('denies the search endpoints to non-admin users', function () {
    $this->actingAs(User::factory()->create(['role' => 'user']))
        ->get(route('admin.search'))
        ->assertForbidden();

    $this->getJson(route('admin.search.suggestions', ['q' => 'query']))
        ->assertForbidden();
});
