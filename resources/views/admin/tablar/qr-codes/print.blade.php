@extends('admin.layouts.index')

@section('title', __('tablar.qr_export.print_title'))

@push('styles')
<style>
    .qr-print-page {
        width: min(100%, 202mm);
        min-height: 289mm;
        margin: 0 auto 1.5rem;
        padding: 3mm;
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        grid-template-rows: repeat(10, minmax(0, 1fr));
        gap: 1mm;
        background: #fff;
    }

    .qr-print-label {
        min-width: 0;
        min-height: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 1mm;
        border: 1px dashed #adb5bd;
        text-align: center;
        break-inside: avoid;
        page-break-inside: avoid;
    }

    .qr-print-label img {
        display: block;
        width: 13mm;
        height: 13mm;
        max-width: 100%;
        object-fit: contain;
    }

    .qr-print-label__code {
        max-width: 100%;
        margin-top: .5mm;
        font-size: 4.5pt;
        line-height: 1.05;
        overflow-wrap: anywhere;
        word-break: break-word;
    }

    .qr-print-label__code--article {
        color: #002752;
    }

    .qr-print-label__code--name {
        color: #1b1f24;
    }

    @media print {
        @page {
            size: A4 portrait;
            margin: 4mm;
        }

        body * {
            visibility: hidden !important;
        }

        .qr-print-document,
        .qr-print-document * {
            visibility: visible !important;
        }

        .qr-print-document {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            margin: 0;
            padding: 0;
        }

        .qr-print-page {
            width: 202mm;
            height: 289mm;
            min-height: 0;
            margin: 0;
            padding: 0;
            gap: 1mm;
            box-shadow: none !important;
            page-break-after: always;
            break-after: page;
        }

        .qr-print-page:last-child {
            page-break-after: auto;
            break-after: auto;
        }

        .qr-print-label {
            border: 0.2mm solid #ced4da;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid py-3 qr-print-document">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 d-print-none">
        <div>
            <h1 class="h3 mb-1">{{ __('tablar.qr_export.print_title') }}</h1>
            {{-- <p class="text-muted mb-0">{{ __('tablar.qr_export.print_help') }}</p> --}}
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary" onclick="window.print()">
                <i class="bi bi-printer me-1" aria-hidden="true"></i>{{ __('tablar.qr_export.print_now') }}
            </button>
            <a href="{{ route('admin.materials.qr-codes.index', ['selected' => $selectedIds]) }}" class="btn btn-outline-secondary">
                {{ __('tablar.qr_export.back_to_selection') }}
            </a>
        </div>
    </div>

    @foreach($pages as $page)
        <section class="qr-print-page shadow-sm" aria-label="{{ __('tablar.qr_export.print_page') }}">
            @foreach($page as $label)
                <article class="qr-print-label">
                    <img
                        src="data:image/svg+xml;base64,{{ base64_encode($label['qrSvg']) }}"
                        alt="{{ __('tablar.qr_export.qr_alt', ['name' => $label['material']->name]) }}"
                    >
                    <span class="qr-print-label__code {{ filled($label['material']->code) ? 'qr-print-label__code--article' : 'qr-print-label__code--name' }}">
                        {{ filled($label['material']->code) ? $label['material']->code : $label['material']->name }}
                    </span>
                </article>
            @endforeach
        </section>
    @endforeach
</div>
@endsection
