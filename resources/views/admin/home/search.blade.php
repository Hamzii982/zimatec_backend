@extends('admin.layouts.index')

@section('title', __('search.title'))

@section('content')
@php
    $types = ['all', 'projects', 'users', 'materials'];
    $tabQuery = request()->except('page');
    $tabQuery['q'] = $keyword;
@endphp

<div class="container-fluid py-3 zt-search">
    <div class="card shadow-sm zt-card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h1 class="h5 mb-0">{{ __('search.title') }}</h1>
                {{-- <p class="small mb-0 opacity-75">{{ __('search.search_everywhere') }}</p> --}}
            </div>
            <span class="small">{{ __('search.count', ['count' => $counts['all']]) }}</span>
        </div>

        <div class="card-body">
            <ul class="nav nav-tabs zt-tabs" role="tablist" aria-label="{{ __('search.scope_label') }}">
                @foreach($types as $type)
                    @if($type === 'all' || in_array($type, $availableTypes, true))
                        @php
                            $tabQuery['type'] = $type;
                            if ($type === 'all') {
                                unset($tabQuery['project_status_id'], $tabQuery['assignee_id'], $tabQuery['has_positions'], $tabQuery['has_bauteile'],
                                    $tabQuery['user_type'], $tabQuery['role_id'], $tabQuery['company'], $tabQuery['department'],
                                    $tabQuery['material_status'], $tabQuery['lager_id'], $tabQuery['material_type_id'],
                                    $tabQuery['quantity_min'], $tabQuery['quantity_max'], $tabQuery['supplier_id'], $tabQuery['is_active']);
                            }
                        @endphp
                        <li class="nav-item" role="presentation">
                            <a
                                class="nav-link zt-tab-btn {{ $activeType === $type ? 'active' : '' }}"
                                href="{{ route('admin.search', $tabQuery) }}"
                                @if($activeType === $type) aria-current="page" @endif
                            >
                                {{ __('search.types.'.$type) }}
                                <span class="zt-tab-count">{{ $counts[$type] ?? 0 }}</span>
                            </a>
                        </li>
                    @endif
                @endforeach
            </ul>

            <div class="row g-4 align-items-start">
                <aside class="col-12 col-xl-3" aria-label="{{ __('search.filters_title') }}">
                    <div class="zt-filter-panel">
                        <h2 class="h6 mb-3">{{ __('search.filters_title') }}</h2>
                        <form method="GET" action="{{ route('admin.search') }}" class="zt-filter-form row g-3">
                <input type="hidden" name="type" value="{{ $activeType }}">
                <div class="col-12">
                    <label class="form-label fw-semibold" for="search-query">{{ __('search.text_search') }}</label>
                    <input
                        id="search-query"
                        type="search"
                        name="q"
                        value="{{ $keyword }}"
                        class="form-control zt-select"
                        placeholder="{{ __('search.placeholder') }}"
                        autocomplete="off"
                    >
                </div>

                @if($activeType !== 'all')
                    <div class="col-12">
                        <h3 class="small fw-semibold text-muted mb-0">{{ __('search.types.'.$activeType) }}</h3>
                    </div>

                    @if($activeType === 'projects')
                        <div class="col-12">
                            <label class="form-label" for="project-status">{{ __('search.filters.project_status') }}</label>
                            <select class="form-select zt-select" id="project-status" name="project_status_id">
                                <option value="">{{ __('search.all_options') }}</option>
                                @foreach($filterOptions['projects']['statuses'] ?? [] as $status)
                                    <option value="{{ $status->id }}" @selected(($filters['project_status_id'] ?? '') == $status->id)>
                                        {{ $status->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="assignee-id">{{ __('search.filters.assignee') }}</label>
                            <select class="form-select zt-select" id="assignee-id" name="assignee_id">
                                <option value="">{{ __('search.all_options') }}</option>
                                @foreach($filterOptions['projects']['assignees'] ?? [] as $assignee)
                                    <option value="{{ $assignee->id }}" @selected(($filters['assignee_id'] ?? '') == $assignee->id)>
                                        {{ $assignee->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="has-positions">{{ __('search.filters.has_positions') }}</label>
                            <select class="form-select zt-select" id="has-positions" name="has_positions">
                                <option value="">{{ __('search.all_options') }}</option>
                                <option value="yes" @selected(($filters['has_positions'] ?? '') === 'yes')>{{ __('search.yes') }}</option>
                                <option value="no" @selected(($filters['has_positions'] ?? '') === 'no')>{{ __('search.no') }}</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="has-bauteile">{{ __('search.filters.has_bauteile') }}</label>
                            <select class="form-select zt-select" id="has-bauteile" name="has_bauteile">
                                <option value="">{{ __('search.all_options') }}</option>
                                <option value="yes" @selected(($filters['has_bauteile'] ?? '') === 'yes')>{{ __('search.yes') }}</option>
                                <option value="no" @selected(($filters['has_bauteile'] ?? '') === 'no')>{{ __('search.no') }}</option>
                            </select>
                        </div>
                    @elseif($activeType === 'users')
                        <div class="col-12">
                            <label class="form-label" for="user-type">{{ __('search.filters.user_type') }}</label>
                            <select class="form-select zt-select" id="user-type" name="user_type">
                                <option value="">{{ __('search.all_options') }}</option>
                                <option value="admin" @selected(($filters['user_type'] ?? '') === 'admin')>{{ __('search.types_admin.admin') }}</option>
                                <option value="user" @selected(($filters['user_type'] ?? '') === 'user')>{{ __('search.types_admin.user') }}</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="role-id">{{ __('search.filters.role') }}</label>
                            <select class="form-select zt-select" id="role-id" name="role_id">
                                <option value="">{{ __('search.all_options') }}</option>
                                @foreach($filterOptions['users']['roles'] ?? [] as $role)
                                    <option value="{{ $role->id }}" @selected(($filters['role_id'] ?? '') == $role->id)>
                                        {{ $role->label ?: $role->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="company">{{ __('search.filters.company') }}</label>
                            <select class="form-select zt-select" id="company" name="company">
                                <option value="">{{ __('search.all_options') }}</option>
                                @foreach($filterOptions['users']['companies'] ?? [] as $company)
                                    <option value="{{ $company }}" @selected(($filters['company'] ?? '') === $company)>{{ $company }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="department">{{ __('search.filters.department') }}</label>
                            <select class="form-select zt-select" id="department" name="department">
                                <option value="">{{ __('search.all_options') }}</option>
                                @foreach($filterOptions['users']['departments'] ?? [] as $department)
                                    <option value="{{ $department }}" @selected(($filters['department'] ?? '') === $department)>{{ $department }}</option>
                                @endforeach
                            </select>
                        </div>
                    @elseif($activeType === 'materials')
                        <div class="col-12">
                            <label class="form-label" for="lager-id">{{ __('search.filters.lager') }}</label>
                            <select class="form-select zt-select" id="lager-id" name="lager_id">
                                <option value="">{{ __('search.all_options') }}</option>
                                @foreach($filterOptions['materials']['lagers'] ?? [] as $lager)
                                    <option value="{{ $lager->id }}" @selected(($filters['lager_id'] ?? '') == $lager->id)>
                                        {{ $lager->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="material-type-id">{{ __('search.filters.material_type') }}</label>
                            <select class="form-select zt-select" id="material-type-id" name="material_type_id">
                                <option value="">{{ __('search.all_options') }}</option>
                                @foreach($filterOptions['materials']['materialTypes'] ?? [] as $materialType)
                                    <option value="{{ $materialType->id }}" @selected(($filters['material_type_id'] ?? '') == $materialType->id)>
                                        {{ $materialType->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="material-status">{{ __('search.filters.material_status') }}</label>
                            <select class="form-select zt-select" id="material-status" name="material_status">
                                <option value="">{{ __('search.all_options') }}</option>
                                @foreach($filterOptions['materials']['statuses'] ?? [] as $status)
                                    <option value="{{ $status }}" @selected(($filters['material_status'] ?? '') === $status)>
                                        {{ __('tablar.status.'.$status) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="quantity-min">{{ __('search.filters.quantity_min') }}</label>
                            <input class="form-control zt-select" id="quantity-min" type="number" min="0" name="quantity_min" value="{{ $filters['quantity_min'] ?? '' }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="quantity-max">{{ __('search.filters.quantity_max') }}</label>
                            <input class="form-control zt-select" id="quantity-max" type="number" min="0" name="quantity_max" value="{{ $filters['quantity_max'] ?? '' }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="supplier-id">{{ __('search.filters.supplier') }}</label>
                            <select class="form-select zt-select" id="supplier-id" name="supplier_id">
                                <option value="">{{ __('search.all_options') }}</option>
                                @foreach($filterOptions['materials']['suppliers'] ?? [] as $supplier)
                                    <option value="{{ $supplier->id }}" @selected(($filters['supplier_id'] ?? '') == $supplier->id)>
                                        {{ $supplier->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="material-active">{{ __('search.filters.active_state') }}</label>
                            <select class="form-select zt-select" id="material-active" name="is_active">
                                <option value="">{{ __('search.all_options') }}</option>
                                <option value="1" @selected(($filters['is_active'] ?? '') === '1')>{{ __('search.active') }}</option>
                                <option value="0" @selected(($filters['is_active'] ?? '') === '0')>{{ __('search.inactive') }}</option>
                            </select>
                        </div>
                    @endif

                    <div class="col-12">
                        <label class="form-label" for="date-from">{{ __('search.filters.date_from') }}</label>
                        <input class="form-control zt-select" id="date-from" type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="date-to">{{ __('search.filters.date_to') }}</label>
                        <input class="form-control zt-select" id="date-to" type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
                    </div>
                @endif

                <div class="col-12">
                    <label class="form-label" for="search-sort">{{ __('search.sort') }}</label>
                    <select class="form-select zt-select" id="search-sort" name="sort">
                        <option value="relevance" @selected($sort === 'relevance')>{{ __('search.sort_relevance') }}</option>
                        <option value="newest" @selected($sort === 'newest')>{{ __('search.sort_newest') }}</option>
                    </select>
                </div>
                <div class="col-12 d-flex flex-wrap gap-2">
                    <button class="zt-btn zt-btn--primary" type="submit">{{ __('search.apply_filters') }}</button>
                    <a class="zt-btn zt-btn--ghost" href="{{ route('admin.search', ['type' => $activeType]) }}">
                        {{ __('search.reset_filters') }}
                    </a>
                </div>
            </form>
                    </div>
                </aside>

                <main class="col-12 col-xl-9">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h2 class="h5 mb-0">
                            {{ $activeType === 'all' ? __('search.search_everywhere') : __('search.types.'.$activeType) }}
                        </h2>
                        <span class="small text-muted">{{ __('search.count', ['count' => $activeType === 'all' ? $counts['all'] : ($counts[$activeType] ?? 0)]) }}</span>
                    </div>
    @if(! $hasResults)
        <div class="card zt-search-empty">
            <div class="card-body text-center py-5">
                <h2 class="h5">{{ $keyword !== '' ? __('search.no_results_for', ['query' => $query]) : __('search.empty_browse') }}</h2>
                @if($keyword !== '')
                    <p class="text-muted">{{ __('search.no_results_hint') }}</p>
                    @if(count($spellingHints))
                        <div class="mb-3">
                            <span class="fw-semibold">{{ __('search.did_you_mean') }}</span>
                            @foreach($spellingHints as $hint)
                                <a class="zt-btn zt-btn--ghost btn-sm ms-1" href="{{ route('admin.search', ['q' => $hint, 'type' => $activeType]) }}">
                                    {{ $hint }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                    @if($activeType !== 'all')
                        <a class="zt-btn zt-btn--primary" href="{{ route('admin.search', ['q' => $query, 'type' => 'all']) }}">
                            {{ __('search.search_all_types') }}
                        </a>
                    @endif
                @endif
            </div>
        </div>
    @elseif($activeType === 'all')
        <div class="row g-4">
            @foreach(['projects', 'users', 'materials'] as $type)
                @if(in_array($type, $availableTypes, true))
                    <section class="col-12" aria-labelledby="results-{{ $type }}">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="h5 mb-0" id="results-{{ $type }}">{{ __('search.types.'.$type) }}</h2>
                            @if(($counts[$type] ?? 0) > 5)
                                @php $tabQuery['type'] = $type; @endphp
                                <a href="{{ route('admin.search', $tabQuery) }}" class="zt-btn zt-btn--ghost btn-sm">
                                    {{ __('search.see_all', ['type' => __('search.types.'.$type)]) }}
                                </a>
                            @endif
                        </div>
                        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
                            @forelse($results[$type] as $result)
                                <div class="col">
                                    @include('admin.home.partials.search-result-card', ['result' => $result])
                                </div>
                            @empty
                                <div class="col-12">
                                    <p class="text-muted mb-0">{{ __('search.no_results') }}</p>
                                </div>
                            @endforelse
                        </div>
                    </section>
                @endif
            @endforeach
        </div>
    @else
        <section aria-labelledby="results-{{ $activeType }}">
            <h2 class="visually-hidden" id="results-{{ $activeType }}">{{ __('search.types.'.$activeType) }}</h2>
            <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
                @foreach($results[$activeType] as $result)
                    <div class="col">
                        @include('admin.home.partials.search-result-card', ['result' => $result])
                    </div>
                @endforeach
            </div>

            @if($paginator)
                <div class="mt-4">{{ $paginator->links() }}</div>
            @endif
        </section>
    @endif
                </main>
            </div>
        </div>
    </div>
</div>

<style>
    .zt-search {
        --zt-bg: #F5F6F8;
        --zt-ink: #1B1F24;
        --zt-muted: #667085;
        --zt-line: #DFE3E8;
        color: var(--zt-ink);
    }

    .zt-search .zt-card {
        border: 1px solid var(--zt-line);
        border-radius: 10px;
        overflow: hidden;
    }

    .zt-search .zt-card > .card-header {
        background: var(--zt-ink);
        color: #fff;
        border-bottom: 0;
    }

    .zt-search .zt-card > .card-body {
        background: var(--zt-bg);
    }

    .zt-search .zt-tabs {
        border-bottom: 0;
        gap: .5rem;
        margin-bottom: 1.25rem;
    }

    .zt-search .zt-tab-btn.nav-link {
        border: 1px solid var(--zt-line);
        border-radius: 8px;
        background: #fff;
        color: var(--zt-muted);
        font-size: .84rem;
        font-weight: 500;
        padding: .5rem .9rem;
    }

    .zt-search .zt-tab-btn.nav-link:hover {
        border-color: var(--zt-ink);
        color: var(--zt-ink);
    }

    .zt-search .zt-tab-btn.nav-link.active {
        background: var(--zt-ink);
        border-color: var(--zt-ink);
        color: #fff;
    }

    .zt-search .zt-tab-count {
        margin-left: .35rem;
        font-size: .75rem;
        opacity: .8;
    }

    .zt-search .zt-filter-panel {
        padding: 1rem;
        border: 1px solid var(--zt-line);
        border-radius: 8px;
        background: #FAFBFC;
    }

    .zt-search .zt-select {
        border: 1px solid var(--zt-line);
        border-radius: 8px;
        background-color: #fff;
        color: var(--zt-ink);
        font-size: .84rem;
    }

    .zt-search .zt-select:focus {
        border-color: var(--zt-ink);
        box-shadow: none;
    }

    .zt-search .zt-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid var(--zt-line);
        border-radius: 8px;
        padding: .4rem .9rem;
        font-size: .84rem;
        font-weight: 500;
        text-decoration: none;
    }

    .zt-search .zt-btn--primary {
        background: var(--zt-ink);
        border-color: var(--zt-ink);
        color: #fff;
    }

    .zt-search .zt-btn--primary:hover {
        background: #000;
        color: #fff;
    }

    .zt-search .zt-btn--ghost {
        background: #fff;
        color: var(--zt-muted);
    }

    .zt-search .zt-btn--ghost:hover {
        border-color: var(--zt-ink);
        color: var(--zt-ink);
    }

    .zt-search .zt-search-result {
        border: 1px solid var(--zt-line);
        border-radius: 8px;
        background: #fff;
        color: var(--zt-ink);
        transition: border-color .15s ease;
    }

    a.zt-search-result:hover,
    a.zt-search-result:focus-visible {
        border-color: var(--zt-ink);
        color: var(--zt-ink);
        outline: 2px solid var(--zt-ink);
        outline-offset: 2px;
    }

    .zt-search .zt-search-type {
        flex: none;
        padding: .2rem .55rem;
        border: 1px solid var(--zt-line);
        border-radius: 6px;
        background: var(--zt-bg);
        color: var(--zt-muted);
        font-size: .72rem;
        font-weight: 600;
    }

    .zt-search .zt-search-empty {
        border: 1px solid var(--zt-line);
        border-radius: 8px;
        background: #fff;
        color: var(--zt-muted);
    }

    .zt-search .pagination {
        margin-bottom: 0;
    }

    .zt-search .pagination .page-link {
        border-color: var(--zt-line);
        border-radius: 6px;
        color: var(--zt-ink);
        margin: 0 .15rem;
    }

    .zt-search .pagination .page-item.active .page-link {
        background: var(--zt-ink);
        border-color: var(--zt-ink);
    }

    @media (max-width: 1199.98px) {
        .zt-search .zt-filter-panel {
            margin-bottom: .25rem;
        }
    }
</style>
@endsection
