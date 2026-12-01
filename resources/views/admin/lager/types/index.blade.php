@extends('admin.layouts.index')

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 mb-1 text-dark">{{ __('tablar.material_type.title') }}</h1>
            {{-- <p class="text-muted mb-0">{{ __('tablar.material_type.description_intro') }}</p> --}}
        </div>
        <a href="{{ route('admin.lager.dashboard') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>{{ __('tablar.material_type.back_to_dashboard') }}
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif

    <div class="row g-4">
        <div class="col-lg-7">
            <section class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3">
                    <h2 class="h5 mb-0 text-dark">{{ __('tablar.material_type.list_title') }}</h2>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">{{ __('tablar.material_type.name') }}</th>
                                <th scope="col">{{ __('tablar.material_type.description') }}</th>
                                <th scope="col">{{ __('tablar.material_type.color') }}</th>
                                <th scope="col" class="text-end">{{ __('tablar.material_type.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($materialTypes as $materialType)
                                <tr>
                                    <td class="fw-semibold text-dark">{{ $materialType->name }}</td>
                                    <td class="text-muted">{{ $materialType->description ?: '—' }}</td>
                                    <td>
                                        <span class="badge rounded-pill" style="background-color: {{ $materialType->color }}; color: #fff;">
                                            <span class="me-1" aria-hidden="true">●</span>{{ $materialType->color }}
                                        </span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a
                                            href="{{ route('admin.lager.types.edit', $materialType) }}"
                                            class="btn btn-sm btn-outline-primary"
                                        >
                                            <i class="bi bi-pencil me-1" aria-hidden="true"></i>{{ __('tablar.material_type.edit') }}
                                        </a>
                                        <form
                                            method="POST"
                                            action="{{ route('admin.lager.types.destroy', $materialType) }}"
                                            class="d-inline"
                                            onsubmit="return confirm('{{ __('tablar.material_type.confirm_delete') }}')"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                <i class="bi bi-trash me-1" aria-hidden="true"></i>{{ __('tablar.material_type.delete') }}
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">{{ __('tablar.material_type.empty') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <div class="col-lg-5">
            <section class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3">
                    <h2 class="h5 mb-0 text-dark">
                        {{ $editingType ? __('tablar.material_type.edit_title') : __('tablar.material_type.create_title') }}
                    </h2>
                </div>
                <div class="card-body">
                    <form
                        method="POST"
                        action="{{ $editingType ? route('admin.lager.types.update', $editingType) : route('admin.lager.types.store') }}"
                    >
                        @csrf
                        @if($editingType)
                            @method('PUT')
                        @endif

                        <div class="mb-3">
                            <label for="materialTypeName" class="form-label fw-semibold">{{ __('tablar.material_type.name') }}</label>
                            <input
                                type="text"
                                id="materialTypeName"
                                name="name"
                                class="form-control @error('name') is-invalid @enderror"
                                value="{{ old('name', $editingType?->name) }}"
                                maxlength="100"
                                required
                            >
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="materialTypeDescription" class="form-label fw-semibold">{{ __('tablar.material_type.description') }}</label>
                            <textarea
                                id="materialTypeDescription"
                                name="description"
                                class="form-control @error('description') is-invalid @enderror"
                                rows="3"
                                maxlength="2000"
                            >{{ old('description', $editingType?->description) }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="materialTypeColor" class="form-label fw-semibold">{{ __('tablar.material_type.color') }}</label>
                            <div class="d-flex align-items-center gap-3">
                                <input
                                    type="color"
                                    id="materialTypeColor"
                                    name="color"
                                    class="form-control form-control-color @error('color') is-invalid @enderror"
                                    value="{{ old('color', $editingType?->color ?? '#1F3A5F') }}"
                                    title="{{ __('tablar.material_type.color') }}"
                                    required
                                >
                                <span class="form-text">{{ __('tablar.material_type.color_help') }}</span>
                            </div>
                            @error('color')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi {{ $editingType ? 'bi-check-lg' : 'bi-plus-lg' }} me-1" aria-hidden="true"></i>
                                {{ $editingType ? __('tablar.material_type.update') : __('tablar.material_type.create') }}
                            </button>
                            @if($editingType)
                                <a href="{{ route('admin.lager.types.index') }}" class="btn btn-outline-secondary">
                                    {{ __('tablar.material_type.cancel') }}
                                </a>
                            @endif
                        </div>
                    </form>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection
