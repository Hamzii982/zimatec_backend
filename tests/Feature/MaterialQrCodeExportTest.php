<?php

use App\Models\Lager;
use App\Models\Material;
use App\Models\MaterialType;
use App\Models\Shelf;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    \DB::table('lager')->insert([
        'id' => 2,
        'name' => 'Hochregal',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs(User::factory()->create(['role' => 'admin']));
});

test('QR export selector searches materials across warehouses and applies all filters', function () {
    $lager = Lager::create([
        'name' => 'Nebenlager',
        'is_active' => true,
    ]);
    $shelf = Shelf::create([
        'lager_id' => $lager->id,
        'name' => 'Fach B2',
    ]);
    $fraeserType = MaterialType::create([
        'name' => 'Fräser',
        'color' => '#123456',
    ]);
    $bohrerType = MaterialType::create([
        'name' => 'Bohrer',
        'color' => '#234567',
    ]);

    $material = Material::create([
        'name' => 'Werkzeughalter',
        'description' => 'CNC Stahlaufnahme',
        'code' => 'ART-CNC-42',
        'material_type_id' => $fraeserType->id,
        'lager_id' => $lager->id,
        'shelf_id' => $shelf->id,
    ]);
    $descriptionMatch = Material::create([
        'name' => 'Kühlmittel',
        'description' => 'CNC-Kühlung',
        'lager_id' => 2,
    ]);
    Material::create([
        'name' => 'Bohrer',
        'description' => 'Metallbearbeitung',
        'code' => 'ART-BOHRER',
        'material_type_id' => $bohrerType->id,
        'lager_id' => 2,
    ]);

    $response = $this->get(route('admin.lager.materials.qr-codes.index', [
        'search' => 'CNC',
        'type' => $fraeserType->id,
        'lager' => $lager->id,
        'shelf' => 'B2',
    ]));

    $response->assertOk()
        ->assertViewHas('materials', function ($materials) use ($material) {
            return $materials->total() === 1
                && $materials->first()->is($material);
        })
        ->assertSee('id="qrSelectPage"', false)
        ->assertSee('id="qrResetFilters"', false)
        ->assertSee('zt-card', false)
        ->assertSee('qr-material-card__article', false)
        ->assertSee('name="type"', false)
        ->assertSee('name="lager"', false)
        ->assertSee('value="'.$fraeserType->id.'"', false)
        ->assertSee('value="'.$lager->id.'"', false)
        ->assertSee($fraeserType->name)
        ->assertSee($lager->name);

    $descriptionSearch = $this->get(route('admin.lager.materials.qr-codes.index', [
        'search' => 'CNC-Kühlung',
    ]));
    $descriptionSearch->assertOk()
        ->assertViewHas('materials', function ($materials) use ($descriptionMatch) {
            return $materials->total() === 1
                && $materials->first()->is($descriptionMatch);
        });

    $qrSearch = $this->get(route('admin.lager.materials.qr-codes.index', [
        'search' => route('materials.scan', ['material' => $material->id]),
    ]));
    $qrSearch->assertOk()
        ->assertViewHas('materials', function ($materials) use ($material) {
            return $materials->total() === 1
                && $materials->first()->is($material);
        });

    $articleNumberSearch = $this->get(route('admin.lager.materials.qr-codes.index', [
        'search' => 'ART-CNC-42',
    ]));
    $articleNumberSearch->assertOk()
        ->assertViewHas('materials', function ($materials) use ($material) {
            return $materials->total() === 1
                && $materials->first()->is($material);
        });
});

test('selector treats LIKE wildcard characters as literal search text', function () {
    $literalMatch = Material::create([
        'name' => '100% Baumwolle',
        'quantity' => 1,
        'lager_id' => 2,
    ]);
    Material::create([
        'name' => 'Stahlblech',
        'quantity' => 1,
        'lager_id' => 2,
    ]);

    $this->get(route('admin.lager.materials.qr-codes.index', ['search' => '%']))
        ->assertOk()
        ->assertViewHas('materials', function ($materials) use ($literalMatch) {
            return $materials->total() === 1
                && $materials->first()->is($literalMatch);
        });
});

test('selected material IDs are retained when browsing another page', function () {
    $materials = collect();

    for ($index = 1; $index <= 55; $index++) {
        $materials->push(Material::create([
            'name' => sprintf('Material %03d', $index),
            'quantity' => 1,
            'lager_id' => 2,
        ]));
    }

    $selectedMaterial = $materials->first();
    $response = $this->get(route('admin.lager.materials.qr-codes.index', [
        'selected' => [$selectedMaterial->id],
        'page' => 2,
    ]));

    $response->assertOk()
        ->assertViewHas('selectedIds', function ($selectedIds) use ($selectedMaterial) {
            return $selectedIds === [$selectedMaterial->id];
        })
        ->assertSee('name="selected[]" value="'.$selectedMaterial->id.'" class="qr-selected-hidden"', false)
        ->assertDontSee('id="qrResetFilters"', false);
});

test('print action renders selected QR codes with their existing scan payloads and article numbers', function () {
    $material = Material::create([
        'name' => 'Spannzange',
        'code' => 'ART-007',
        'quantity' => 1,
        'lager_id' => 2,
    ]);
    $materialWithoutCode = Material::create([
        'name' => 'Messstift',
        'quantity' => 1,
        'lager_id' => 2,
    ]);

    $response = $this->post(route('admin.lager.materials.qr-codes.print'), [
        'selected' => [$material->id, $materialWithoutCode->id],
    ]);

    $response->assertOk()
        ->assertViewIs('admin.tablar.qr-codes.print')
        ->assertSee('ART-007')
        ->assertSee('Spannzange')
        ->assertSee('Messstift')
        ->assertSee('qr-print-label__article', false)
        ->assertSee('qr-print-label__name', false);

    $labels = $response->viewData('rows')->first();

    expect($labels[0]['material']->is($material))->toBeTrue()
        ->and($labels[0]['qrPayload'])->toBe(route('materials.scan', ['material' => $material->id]))
        ->and($labels[1]['material']->is($materialWithoutCode))->toBeTrue();

    $response->assertDontSee('page-break-after: always')
        ->assertSee('qr-print-label__article', false)
        ->assertSee('qr-print-label__name', false);
});

test('print action rejects empty duplicate and nonexistent selections', function () {
    $material = Material::create([
        'name' => 'Prüfmaterial',
        'quantity' => 1,
        'lager_id' => 2,
    ]);

    $this->post(route('admin.lager.materials.qr-codes.print'), [])
        ->assertSessionHasErrors('selected');

    $this->post(route('admin.lager.materials.qr-codes.print'), [
        'selected' => [$material->id, $material->id],
    ])->assertSessionHasErrors('selected.1');

    $this->post(route('admin.lager.materials.qr-codes.print'), [
        'selected' => [999999],
    ])->assertSessionHasErrors('selected.0');
});

test('QR export routes remain admin-only', function () {
    auth()->logout();
    $this->get(route('admin.lager.materials.qr-codes.index'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->create(['role' => 'user']))
        ->get(route('admin.lager.materials.qr-codes.index'))
        ->assertForbidden();

    $this->actingAs(User::factory()->create(['role' => 'user']))
        ->post(route('admin.lager.materials.qr-codes.print'), ['selected' => [1]])
        ->assertForbidden();
});
