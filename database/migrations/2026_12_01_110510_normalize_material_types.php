<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->text('description')->nullable();
            $table->string('color', 7);
            $table->timestamps();
        });

        Schema::table('materials', function (Blueprint $table) {
            $table->foreignId('material_type_id')
                ->nullable()
                ->after('type')
                ->constrained('material_types')
                ->nullOnDelete();
        });

        $typeIds = [];
        $legacyMaterials = DB::table('materials')
            ->select('id', 'type')
            ->whereNotNull('type')
            ->orderBy('id')
            ->get();

        foreach ($legacyMaterials as $material) {
            $name = trim((string) $material->type);

            if ($name === '') {
                continue;
            }

            $normalizedName = mb_strtolower($name, 'UTF-8');

            if (! array_key_exists($normalizedName, $typeIds)) {
                $now = now();
                $typeIds[$normalizedName] = DB::table('material_types')->insertGetId([
                    'name' => $name,
                    'description' => null,
                    'color' => '#64748B',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            DB::table('materials')
                ->where('id', $material->id)
                ->update(['material_type_id' => $typeIds[$normalizedName]]);
        }

        Schema::table('materials', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }

    public function down(): void
    {
        Schema::table('materials', function (Blueprint $table) {
            $table->string('type')->nullable()->after('material_type_id');
        });

        foreach (DB::table('material_types')->select('id', 'name')->get() as $materialType) {
            DB::table('materials')
                ->where('material_type_id', $materialType->id)
                ->update(['type' => $materialType->name]);
        }

        Schema::table('materials', function (Blueprint $table) {
            $table->dropForeign(['material_type_id']);
            $table->dropColumn('material_type_id');
        });

        Schema::dropIfExists('material_types');
    }
};
