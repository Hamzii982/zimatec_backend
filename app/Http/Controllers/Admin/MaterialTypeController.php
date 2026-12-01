<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveMaterialTypeRequest;
use App\Models\MaterialType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MaterialTypeController extends Controller
{
    public function index(): View
    {
        return $this->renderIndex();
    }

    public function edit(MaterialType $materialType): View
    {
        return $this->renderIndex($materialType);
    }

    public function store(SaveMaterialTypeRequest $request): RedirectResponse
    {
        MaterialType::create($request->validated());

        return redirect()
            ->route('admin.lager.types.index')
            ->with('success', __('tablar.material_type.created'));
    }

    public function update(SaveMaterialTypeRequest $request, MaterialType $materialType): RedirectResponse
    {
        $materialType->update($request->validated());

        return redirect()
            ->route('admin.lager.types.index')
            ->with('success', __('tablar.material_type.updated'));
    }

    public function destroy(MaterialType $materialType): RedirectResponse
    {
        DB::transaction(function () use ($materialType) {
            $materialType->materials()->update(['material_type_id' => null]);
            $materialType->delete();
        });

        return redirect()
            ->route('admin.lager.types.index')
            ->with('success', __('tablar.material_type.deleted'));
    }

    private function renderIndex(?MaterialType $editingType = null): View
    {
        $materialTypes = MaterialType::query()
            ->orderBy('name')
            ->get();

        return view('admin.lager.types.index', compact('materialTypes', 'editingType'));
    }
}
