@extends('admin.layouts.index')

@section('title', __('tablar.qr_export.print_title'))

@push('styles')
<style>
    .qr-print-document {
        width: min(100%, 202mm);
        margin: 0 auto;
    }

    .qr-print-table {
        width: 100%;
        table-layout: fixed;
        border-collapse: separate;
        border-spacing: 0 .5mm;
    }

    .qr-print-label {
        min-width: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 1mm;
        text-align: center;
        overflow-wrap: anywhere;
    }

    .qr-print-table td {
        width: 20%;
        height: 25mm;
        padding: 1mm;
        border: 1px dashed #adb5bd;
        vertical-align: middle;
    }

    .qr-print-table tr {
        break-inside: avoid;
        page-break-inside: avoid;
    }

    .qr-print-table__empty {
        border-color: transparent !important;
    }

    .qr-print-label img {
        display: block;
        width: 13mm;
        height: 13mm;
        max-width: 100%;
        object-fit: contain;
    }

    .qr-print-label__article,
    .qr-print-label__name {
        max-width: 100%;
        margin-top: .5mm;
        font-size: 5pt;
        line-height: 1.05;
        overflow-wrap: anywhere;
        hyphens: auto;
    }

    .qr-print-label__article {
        color: #002752;
        font-weight: 700;
    }

    .qr-print-label__name {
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

        .qr-print-document {
            width: 202mm;
            margin: 0;
            padding: 0;
            box-shadow: none !important;
        }

        .qr-print-table {
            width: 202mm;
            border-spacing: 0 .5mm;
        }

        .qr-print-table td {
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

    <table class="qr-print-table" aria-label="{{ __('tablar.qr_export.print_page') }}">
        <tbody>
            @foreach($rows as $row)
                <tr>
                    @foreach($row as $label)
                        <td>
                            <article class="qr-print-label">
                                <img
                                    src="data:image/svg+xml;base64,{{ base64_encode($label['qrSvg']) }}"
                                    alt="{{ __('tablar.qr_export.qr_alt', ['name' => $label['material']->name]) }}"
                                >
                                @if(filled($label['material']->code))
                                    <span class="qr-print-label__article">{{ $label['material']->code }}</span>
                                @endif
                                <span class="qr-print-label__name">{{ $label['material']->name }}</span>
                            </article>
                        </td>
                    @endforeach
                    @for($emptyCell = $row->count(); $emptyCell < 5; $emptyCell++)
                        <td class="qr-print-table__empty" aria-hidden="true"></td>
                    @endfor
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
