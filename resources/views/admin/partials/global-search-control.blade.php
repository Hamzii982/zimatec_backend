<div
    class="global-search-root position-relative w-100"
    data-loading-text="{{ __('search.loading') }}"
    data-error-text="{{ __('search.suggestion_error') }}"
    data-empty-text="{{ __('search.no_results') }}"
    data-full-results-text="{{ __('search.full_results') }}"
    data-type-projects="{{ __('search.types.projects') }}"
    data-type-users="{{ __('search.types.users') }}"
    data-type-materials="{{ __('search.types.materials') }}"
    data-type-to-search="{{ __('search.type_to_search') }}"
    data-min-query="{{ __('search.min_query') }}"
>
    <div class="input-group">
        <input
            type="search"
            name="q"
            value="{{ request('q', request('keyword')) }}"
            class="form-control form-control-sm bg-light border-0 ps-3"
            placeholder="{{ __('search.placeholder') }}"
            aria-label="{{ __('search.text_search') }}"
            aria-autocomplete="list"
            aria-expanded="false"
            aria-controls="{{ $searchId }}-search-results"
            autocomplete="off"
            data-global-search-input
        >
        <input type="hidden" name="type" value="{{ request('type', request()->routeIs('admin.tablar.*') ? 'materials' : 'all') }}" data-global-search-type>
        <button class="btn btn-top-search px-3" type="submit" style="border: none;" aria-label="{{ __('search.search_button') }}">
            <i class="bi bi-search"></i>
        </button>
    </div>

    <div class="global-search-popover position-absolute top-100 start-0 bg-white rounded shadow p-3 mt-1 w-100 d-none" style="z-index: 1080;" data-global-search-popover>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-3" role="group" aria-label="{{ __('search.scope_label') }}">
            @foreach(['all', 'projects', 'users', 'materials'] as $scope)
                <button
                    type="button"
                    class="btn btn-sm btn-outline-secondary"
                    data-search-scope="{{ $scope }}"
                    aria-pressed="false"
                >{{ __('search.types.'.$scope) }}</button>
            @endforeach
        </div>
        <div
            id="{{ $searchId }}-search-results"
            class="list-group list-group-flush"
            role="listbox"
            aria-live="polite"
            data-global-search-results
        ></div>
        <a
            class="btn btn-sm btn-link px-0 mt-2"
            href="{{ route('admin.search', ['type' => request('type', request()->routeIs('admin.tablar.*') ? 'materials' : 'all')]) }}"
            data-global-search-full-results
        >{{ __('search.full_results') }}</a>
    </div>
</div>
