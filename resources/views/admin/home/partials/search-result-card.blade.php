@php
    $resultUrl = $result['type'] === 'users'
        ? ($result['edit_url'] ?: $result['open_url'])
        : $result['open_url'];
@endphp

@if($resultUrl)
    <a class="card h-100 zt-search-result text-decoration-none" href="{{ $resultUrl }}">
@else
    <article class="card h-100 zt-search-result">
@endif
    <div class="card-body">
        <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
            <h3 class="h6 card-title fw-semibold mb-0">{{ $result['title'] }}</h3>
            <span class="zt-search-type">{{ $result['type_label'] }}</span>
        </div>

        @if($result['subtitle'])
            <p class="card-subtitle text-muted small mb-2">{{ $result['subtitle'] }}</p>
        @endif

        @if($result['snippet'])
            <p class="card-text small text-body-secondary mb-0">
                <span class="fw-semibold">{{ __('search.matched_text') }}:</span>
                {{ $result['snippet'] }}
            </p>
        @endif
    </div>
@if($resultUrl)
    </a>
@else
    </article>
@endif
