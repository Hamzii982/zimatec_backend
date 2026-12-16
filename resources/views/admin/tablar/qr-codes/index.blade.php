@extends('admin.layouts.index')

@section('title', __('tablar.qr_export.title'))

@push('styles')
<style>
    .qr-material-card {
        height: 100%;
        min-width: 0;
        background-color: #f5f7fa;
        border: 1px solid #bdc9d6;
        border-radius: .75rem;
        box-shadow: 0 1px 3px rgba(0, 39, 82, .08);
        cursor: pointer;
        transition: background-color .15s ease, border-color .15s ease, box-shadow .15s ease;
    }

    .qr-material-card:hover {
        background-color: #eef3f8;
        border-color: #8da1b7;
        box-shadow: 0 3px 8px rgba(0, 39, 82, .14);
    }

    .qr-material-card:focus-within {
        border-color: #2f6cb0;
        box-shadow: 0 0 0 .2rem rgba(47, 108, 176, .2);
    }

    .qr-material-card:has(input:checked) {
        background-color: #e8edf3;
        border-color: #002752;
        box-shadow: 0 0 0 .15rem rgba(0, 39, 82, .2);
    }

    .zt-compare {
        --zt-bg: #F5F6F8;
        --zt-ink: #1B1F24;
        --zt-muted: #667085;
        --zt-line: #DFE3E8;
        color: var(--zt-ink);
        font-variant-numeric: tabular-nums;
    }

    .zt-card {
        border: 1px solid var(--zt-line);
        border-radius: 10px;
        overflow: hidden;
    }

    .zt-card > .card-header {
        background: var(--zt-ink);
        color: #fff;
        border-bottom: none;
    }

    .zt-card > .card-body {
        background: var(--zt-bg);
    }

    .qr-material-card__checkbox {
        width: 1.15rem;
        height: 1.15rem;
        flex: 0 0 auto;
        accent-color: #002752;
    }

    .qr-material-card__checkbox:checked {
        border-color: #002752;
        background-color: #002752;
    }

    .qr-material-card__checkbox:focus {
        border-color: #002752;
        box-shadow: 0 0 0 .25rem rgba(0, 39, 82, .2);
    }

    .qr-material-card__content {
        min-width: 0;
        flex: 1 1 0;
        overflow-wrap: anywhere;
        word-break: break-word;
    }

    .qr-material-card__article {
        color: #002752;
        overflow-wrap: anywhere;
        white-space: normal;
        word-break: break-all;
    }

    .qr-material-card__badges {
        min-width: 0;
    }

    .qr-material-card__badges .badge {
        max-width: 100%;
        white-space: normal;
        overflow-wrap: anywhere;
    }
</style>
@endpush

@section('content')
@php
    $currentPageIds = $materials->getCollection()->pluck('id')->map(fn ($id) => (int) $id)->all();
    $offPageSelectedIds = array_values(array_diff($selectedIds, $currentPageIds));
    $hasFilters = filled($filters['search'] ?? null)
        || filled($filters['type'] ?? null)
        || filled($filters['lager'] ?? null)
        || filled($filters['shelf'] ?? null);
    $filterResetUrl = route('admin.lager.materials.qr-codes.index', request()->except(['search', 'type', 'lager', 'shelf', 'page']));
@endphp

<div class="zt-compare container">
    <div class="card shadow-sm zt-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">{{ __('tablar.qr_export.title') }}</h5>
        </div>
        <div class="card-body">

                <form method="GET" action="{{ route('admin.lager.materials.qr-codes.index') }}" id="qrMaterialSelectionForm">
                    <div id="qrSelectedIdsHidden">
                        @foreach($offPageSelectedIds as $selectedId)
                            <input type="hidden" name="selected[]" value="{{ $selectedId }}" class="qr-selected-hidden">
                        @endforeach
                    </div>

                    <div class="row g-3 align-items-end mb-4">
                        <div class="col-lg-4">
                            {{-- <label for="qrMaterialSearch" class="form-label">{{ __('tablar.qr_export.search_label') }}</label> --}}
                            <input
                                type="search"
                                name="search"
                                id="qrMaterialSearch"
                                class="form-control"
                                value="{{ $filters['search'] ?? '' }}"
                                placeholder="{{ __('tablar.qr_export.search_placeholder') }}"
                            >
                        </div>
                        <div class="col-sm-6 col-lg-2">
                            {{-- <label for="qrMaterialType" class="form-label">{{ __('tablar.qr_export.type') }}</label> --}}
                            <select name="type" id="qrMaterialType" class="form-select">
                                <option value="">{{ __('tablar.qr_export.all_types') }}</option>
                                @foreach($types as $type)
                                    <option value="{{ $type->id }}" @selected((string) ($filters['type'] ?? '') === (string) $type->id)>
                                        {{ $type->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-6 col-lg-2">
                            {{-- <label for="qrMaterialLager" class="form-label">{{ __('tablar.qr_export.lager') }}</label> --}}
                            <select name="lager" id="qrMaterialLager" class="form-select">
                                <option value="">{{ __('tablar.qr_export.all_lagers') }}</option>
                                @foreach($lagers as $lager)
                                    <option value="{{ $lager->id }}" @selected((string) ($filters['lager'] ?? '') === (string) $lager->id)>
                                        {{ $lager->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-6 col-lg-2">
                            {{-- <label for="qrMaterialShelf" class="form-label">{{ __('tablar.qr_export.shelf') }}</label> --}}
                            <input type="text" name="shelf" id="qrMaterialShelf" class="form-control" value="{{ $filters['shelf'] ?? '' }}" placeholder="{{ __('tablar.qr_export.shelf') }}">
                        </div>
                        <div class="col-sm-6 col-lg-2 d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-grow-1" aria-label="{{ __('tablar.qr_export.apply_filters') }}">
                                <i class="bi bi-search" aria-hidden="true"></i>
                            </button>
                            @if($hasFilters)
                                <a href="{{ $filterResetUrl }}" class="btn btn-outline-secondary text-nowrap" id="qrResetFilters">
                                    <i class="bi bi-x-circle me-1" aria-hidden="true"></i>{{ __('tablar.qr_export.reset_filters') }}
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge text-bg-primary" id="qrSelectedCount">
                                {{ __('tablar.qr_export.selected_count', ['count' => count($selectedIds)]) }}
                            </span>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="qrSelectPage" aria-pressed="false">
                                {{ __('tablar.qr_export.select_page') }}
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="qrClearSelection">
                                {{ __('tablar.qr_export.clear_selection') }}
                            </button>
                        </div>
                        <button type="button" class="btn btn-primary" id="qrPrintSelected" data-print-url="{{ route('admin.lager.materials.qr-codes.print') }}" @disabled(count($selectedIds) === 0)>
                            <i class="bi bi-printer me-1" aria-hidden="true"></i>{{ __('tablar.qr_export.print_selected') }}
                        </button>
                    </div>

                    @if($materials->isEmpty())
                        <div class="alert alert-info">{{ __('tablar.qr_export.no_materials') }}</div>
                    @else
                        <div class="row g-3">
                            @foreach($materials as $material)
                                <div class="col-sm-6 col-lg-4 col-xl-3">
                                    <label class="qr-material-card card p-3">
                                        <div class="d-flex align-items-start gap-3">
                                            <input
                                                type="checkbox"
                                                name="selected[]"
                                                value="{{ $material->id }}"
                                                class="form-check-input qr-material-card__checkbox mt-1"
                                                @checked(in_array((int) $material->id, $selectedIds, true))
                                                aria-label="{{ __('tablar.qr_export.select_material', ['name' => $material->name]) }}"
                                            >
                                            <span class="qr-material-card__content">
                                                <span class="d-block fw-semibold text-break">{{ $material->name }}</span>
                                                <span class="d-block small text-muted">
                                                    {{ __('tablar.qr_export.article_number') }}:
                                                    <code class="qr-material-card__article">{{ filled($material->code) ? $material->code : __('tablar.qr_export.missing_code') }}</code>
                                                </span>
                                                @if($material->description)
                                                    <span class="d-block small mt-2 text-break">{{ \Illuminate\Support\Str::limit($material->description, 110) }}</span>
                                                @endif
                                                <span class="qr-material-card__badges d-flex flex-wrap gap-1 mt-2">
                                                    @if($material->materialType)
                                                        <span class="badge" style="background-color: {{ $material->materialType->color }}; color: #fff;">
                                                            {{ $material->materialType->name }}
                                                        </span>
                                                    @endif
                                                    @if($material->lager)
                                                        <span class="badge text-bg-secondary">{{ $material->lager->name }}</span>
                                                    @endif
                                                    @if($material->shelf?->name || $material->tablar)
                                                        <span class="badge text-bg-light">{{ $material->shelf?->name ?? $material->tablar }}</span>
                                                    @endif
                                                </span>
                                            </span>
                                        </div>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </form>

                <div class="d-flex justify-content-center mt-4">
                    {{ $materials->links() }}
                </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const hiddenContainer = document.getElementById('qrSelectedIdsHidden');
        const selectedCount = document.getElementById('qrSelectedCount');
        const printButton = document.getElementById('qrPrintSelected');
        const selectPageButton = document.getElementById('qrSelectPage');
        const clearButton = document.getElementById('qrClearSelection');
        const resetFiltersLink = document.getElementById('qrResetFilters');
        const checkboxes = Array.from(document.querySelectorAll('.qr-material-card__checkbox'));

        function selectedMaterialIds() {
            const ids = new Set(
                Array.from(document.querySelectorAll('.qr-selected-hidden')).map((input) => input.value)
            );

            checkboxes.filter((checkbox) => checkbox.checked).forEach((checkbox) => ids.add(checkbox.value));

            return Array.from(ids);
        }

        function removeSelectedParams(url) {
            Array.from(url.searchParams.keys())
                .filter((key) => key === 'selected[]' || key.startsWith('selected['))
                .forEach((key) => url.searchParams.delete(key));
        }

        function updateSelection() {
            const selectedIds = selectedMaterialIds();
            const visibleIds = new Set(checkboxes.map((checkbox) => checkbox.value));

            hiddenContainer.replaceChildren();
            selectedIds.filter((id) => !visibleIds.has(id)).forEach((id) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'selected[]';
                input.value = id;
                input.className = 'qr-selected-hidden';
                hiddenContainer.appendChild(input);
            });

            const currentUrl = new URL(window.location.href);
            removeSelectedParams(currentUrl);
            selectedIds.forEach((id) => currentUrl.searchParams.append('selected[]', id));
            window.history.replaceState(null, '', currentUrl);

            if (resetFiltersLink) {
                const resetUrl = new URL(resetFiltersLink.href, window.location.origin);
                removeSelectedParams(resetUrl);
                selectedIds.forEach((id) => resetUrl.searchParams.append('selected[]', id));
                resetFiltersLink.href = resetUrl.toString();
            }

            document.querySelectorAll('.pagination a').forEach((link) => {
                const pageUrl = new URL(link.href, window.location.origin);
                removeSelectedParams(pageUrl);
                selectedIds.forEach((id) => pageUrl.searchParams.append('selected[]', id));
                link.href = pageUrl.toString();
            });

            selectedCount.textContent = @json(__('tablar.qr_export.selected_count', ['count' => '__COUNT__']))
                .replace('__COUNT__', String(selectedIds.length));
            printButton.disabled = selectedIds.length === 0;

            const allVisibleSelected = checkboxes.length > 0 && checkboxes.every((checkbox) => checkbox.checked);
            selectPageButton.textContent = allVisibleSelected
                ? @json(__('tablar.qr_export.deselect_page'))
                : @json(__('tablar.qr_export.select_page'));
            selectPageButton.setAttribute('aria-pressed', String(allVisibleSelected));
            selectPageButton.disabled = checkboxes.length === 0;
        }

        checkboxes.forEach((checkbox) => checkbox.addEventListener('change', updateSelection));

        selectPageButton.addEventListener('click', function () {
            const selectPage = !checkboxes.every((checkbox) => checkbox.checked);
            checkboxes.forEach((checkbox) => { checkbox.checked = selectPage; });
            updateSelection();
        });

        clearButton.addEventListener('click', function () {
            checkboxes.forEach((checkbox) => { checkbox.checked = false; });
            hiddenContainer.replaceChildren();
            updateSelection();
        });

        printButton.addEventListener('click', function () {
            const selectedIds = selectedMaterialIds();

            if (selectedIds.length === 0) {
                return;
            }

            const form = document.createElement('form');
            form.method = 'POST';
            form.action = printButton.dataset.printUrl;
            form.hidden = true;

            const token = document.createElement('input');
            token.type = 'hidden';
            token.name = '_token';
            token.value = document.querySelector('meta[name="csrf-token"]').content;
            form.appendChild(token);

            selectedIds.forEach((id) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'selected[]';
                input.value = id;
                form.appendChild(input);
            });

            document.body.appendChild(form);
            form.submit();
        });

        updateSelection();
    });
</script>
@endpush
