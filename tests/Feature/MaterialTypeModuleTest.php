<?php

use App\Models\Lager;
use App\Models\Material;
use App\Models\MaterialType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    $lager = Lager::create([
        'name' => 'Hochregal',
        'is_active' => true,
    ]);
    $this->lagerId = $lager->id;
});

test('admin can list material types', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $materialType = MaterialType::create([
        'name' => 'Fräser',
        'description' => 'Zerspanungswerkzeuge',
        'color' => '#123456',
    ]);

    $this->get(route('admin.lager.types.index'))
        ->assertOk()
        ->assertSee('Fräser')
        ->assertSee('#123456');
});

test('edit action populates the form on the right after the list', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $materialType = MaterialType::create([
        'name' => 'Stahl',
        'description' => 'Metall',
        'color' => '#123456',
    ]);

    $this->get(route('admin.lager.types.edit', $materialType))
        ->assertOk()
        ->assertViewHas('editingType', fn ($editingType) => $editingType->is($materialType))
        ->assertSeeInOrder([
            __('tablar.material_type.list_title'),
            __('tablar.material_type.edit_title'),
        ])
        ->assertSee('value="Stahl"', false)
        ->assertSee('value="#123456"', false);
});

test('admin can create material types with description and color', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));

    $this->post(route('admin.lager.types.store'), [
        'name' => 'Stahl',
        'description' => 'Metallische Werkstoffe',
        'color' => '#1A2B3C',
    ])->assertRedirect(route('admin.lager.types.index'))
        ->assertSessionHas('success');

    $this->get(route('admin.lager.types.index'))
        ->assertOk()
        ->assertSee(__('tablar.material_type.created'));

    $this->assertDatabaseHas('material_types', [
        'name' => 'Stahl',
        'description' => 'Metallische Werkstoffe',
        'color' => '#1A2B3C',
    ]);
});

test('admin can update a material type without treating its own name as a duplicate', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $materialType = MaterialType::create([
        'name' => 'Stahl',
        'description' => 'Alt',
        'color' => '#123456',
    ]);

    $this->put(route('admin.lager.types.update', $materialType), [
        'name' => ' stahl ',
        'description' => 'Aktualisiert',
        'color' => '#ABCDEF',
    ])->assertRedirect(route('admin.lager.types.index'))
        ->assertSessionHas('success', __('tablar.material_type.updated'));

    $this->assertDatabaseHas('material_types', [
        'id' => $materialType->id,
        'name' => 'stahl',
        'description' => 'Aktualisiert',
        'color' => '#ABCDEF',
    ]);
});

test('admin can delete a material type and its materials become unassigned', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $materialType = MaterialType::create([
        'name' => 'Aluminium',
        'color' => '#ABCDEF',
    ]);
    $material = Material::create([
        'name' => 'Profil',
        'quantity' => 3,
        'lager_id' => $this->lagerId,
        'material_type_id' => $materialType->id,
    ]);

    $this->delete(route('admin.lager.types.destroy', $materialType))
        ->assertRedirect(route('admin.lager.types.index'))
        ->assertSessionHas('success', __('tablar.material_type.deleted'));

    $this->assertDatabaseMissing('material_types', ['id' => $materialType->id]);
    $this->assertDatabaseHas('materials', [
        'id' => $material->id,
        'material_type_id' => null,
    ]);
});

test('material type names are trimmed and normalized duplicates and invalid colors are rejected', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    MaterialType::create([
        'name' => 'Stahl',
        'color' => '#123456',
    ]);

    $this->from(route('admin.lager.types.index'))
        ->post(route('admin.lager.types.store'), [
            'name' => ' stahl ',
            'color' => '#654321',
        ])
        ->assertSessionHasErrors('name');

    $this->from(route('admin.lager.types.index'))
        ->post(route('admin.lager.types.store'), [
            'name' => 'Kupfer',
            'color' => 'navy',
        ])
        ->assertSessionHasErrors('color');

    expect(MaterialType::count())->toBe(1);
});

test('migration merges legacy type variants and rollback restores material type names', function () {
    $connectionName = 'material_type_migration_test';
    $originalConnection = DB::getDefaultConnection();
    config([
        "database.connections.{$connectionName}" => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ],
    ]);
    DB::purge($connectionName);
    DB::setDefaultConnection($connectionName);

    try {
        Schema::create('materials', function ($table) {
            $table->id();
            $table->string('type')->nullable();
        });
        DB::table('materials')->insert([
            ['type' => 'Steel'],
            ['type' => ' steel '],
            ['type' => 'STEEL'],
            ['type' => null],
        ]);

        $migration = require database_path('migrations/2026_12_01_110510_normalize_material_types.php');
        $migration->up();

        $materialTypes = DB::table('material_types')->get();
        expect($materialTypes)->toHaveCount(1)
            ->and($materialTypes->first()->name)->toBe('Steel')
            ->and($materialTypes->first()->color)->toBe('#64748B')
            ->and(DB::table('materials')->whereNotNull('material_type_id')->count())->toBe(3)
            ->and(Schema::hasColumn('materials', 'type'))->toBeFalse();

        $migration->down();

        expect(DB::table('materials')->where('type', 'Steel')->count())->toBe(3)
            ->and(DB::table('materials')->whereNull('type')->count())->toBe(1)
            ->and(Schema::hasTable('material_types'))->toBeFalse();
    } finally {
        DB::disconnect($connectionName);
        DB::purge($connectionName);
        DB::setDefaultConnection($originalConnection);
    }
});

test('material type management remains admin-only', function () {
    $this->get(route('admin.lager.types.index'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create(['role' => 'user']));

    $this->get(route('admin.lager.types.index'))->assertForbidden();
    $materialType = MaterialType::create([
        'name' => 'Stahl',
        'color' => '#123456',
    ]);
    $this->get(route('admin.lager.types.edit', $materialType))->assertForbidden();
    $this->post(route('admin.lager.types.store'), [
        'name' => 'Stahl',
        'color' => '#123456',
    ])->assertForbidden();
    $this->put(route('admin.lager.types.update', $materialType), [
        'name' => 'Kupfer',
        'color' => '#654321',
    ])->assertForbidden();
    $this->delete(route('admin.lager.types.destroy', $materialType))->assertForbidden();
});

test('admin material CRUD assigns a type and the material list filters by it', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $materialType = MaterialType::create([
        'name' => 'Fräser',
        'description' => 'Schneidwerkzeuge',
        'color' => '#345678',
    ]);

    $this->postJson(route('admin.tablar.store', ['lager_id' => $this->lagerId]), [
        'name' => 'Hartmetallfräser',
        'quantity' => 2,
        'material_type_id' => $materialType->id,
    ])->assertOk()
        ->assertJsonPath('material_type_id', $materialType->id);

    $matchingMaterial = Material::where('name', 'Hartmetallfräser')->firstOrFail();
    Material::create([
        'name' => 'Schraube',
        'quantity' => 1,
        'lager_id' => $this->lagerId,
    ]);

    $newType = MaterialType::create([
        'name' => 'Bohrer',
        'color' => '#456789',
    ]);
    $this->putJson(route('admin.tablar.update', [
        'lager_id' => $this->lagerId,
        'id' => $matchingMaterial->id,
    ]), [
        'name' => 'Hartmetallfräser',
        'quantity' => 2,
        'material_type_id' => $newType->id,
    ])->assertOk()
        ->assertJsonPath('material_type_id', $newType->id);

    $this->get(route('admin.tablar.index', [
        'lager_id' => $this->lagerId,
        'material_type_id' => $newType->id,
    ]))->assertOk()
        ->assertSee('Hartmetallfräser')
        ->assertSee('Bohrer')
        ->assertSee(route('admin.lager.types.index'))
        ->assertSee(__('tablar.material_type.quick_add'))
        ->assertDontSee('Schraube');

    expect($matchingMaterial->fresh()->materialType->is($newType))->toBeTrue();
});

test('Lager dashboard links to material types and uses their colors in the chart', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $materialType = MaterialType::create([
        'name' => 'Aluminium',
        'color' => '#ABCDEF',
    ]);
    Material::create([
        'name' => 'Aluminiumprofil',
        'quantity' => 4,
        'lager_id' => $this->lagerId,
        'material_type_id' => $materialType->id,
    ]);

    $this->get(route('admin.lager.dashboard'))
        ->assertOk()
        ->assertSee(route('admin.lager.types.index'))
        ->assertSee(__('tablar.material_type.dashboard_link'))
        ->assertSee('#ABCDEF');
});

test('public and AI material searches return related type names and colors', function () {
    $materialType = MaterialType::create([
        'name' => 'Aluminium',
        'color' => '#ABCDEF',
    ]);
    $material = Material::create([
        'name' => 'Aluminiumprofil',
        'quantity' => 4,
        'lager_id' => $this->lagerId,
        'material_type_id' => $materialType->id,
    ]);

    $this->getJson(route('tablar.material-search', ['q' => 'Aluminiumprofil']))
        ->assertOk()
        ->assertJsonPath('materials.0.id', $material->id)
        ->assertJsonPath('materials.0.type', 'Aluminium')
        ->assertJsonPath('materials.0.material_type_id', $materialType->id)
        ->assertJsonPath('materials.0.type_color', '#ABCDEF');

    $result = app(\App\Services\AI\Tools\MaterialSearchTool::class)->handle([
        'keyword' => 'Aluminiumprofil',
        'type' => 'Aluminium',
    ]);

    expect($result['materials'][0]['type'])->toBe('Aluminium')
        ->and($result['materials'][0]['material_type_id'])->toBe($materialType->id)
        ->and($result['materials'][0]['type_color'])->toBe('#ABCDEF');
});

test('QR selector type filter matches the related material type name', function () {
    $this->actingAs(User::factory()->create(['role' => 'admin']));
    $materialType = MaterialType::create([
        'name' => 'Edelstahl',
        'color' => '#112233',
    ]);
    $material = Material::create([
        'name' => 'Rundstahl',
        'quantity' => 1,
        'lager_id' => $this->lagerId,
        'material_type_id' => $materialType->id,
    ]);
    Material::create([
        'name' => 'Kunststoffplatte',
        'quantity' => 1,
        'lager_id' => $this->lagerId,
    ]);

    $this->get(route('admin.lager.materials.qr-codes.index', ['type' => 'Edel']))
        ->assertOk()
        ->assertViewHas('materials', fn ($materials) => $materials->total() === 1
            && $materials->first()->is($material))
        ->assertSee('#112233');
});
