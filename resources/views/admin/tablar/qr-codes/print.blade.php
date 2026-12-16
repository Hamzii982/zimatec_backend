@extends('admin.layouts.index')

@section('title', __('tablar.qr_export.print_title'))

@push('styles')
<style>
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

    .zt-export-btn {
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        border: 1px solid rgba(255, 255, 255, .25);
        border-radius: 8px;
        background: transparent;
        color: #fff;
        font-size: .8rem;
        font-weight: 500;
        padding: .4rem .75rem;
        text-decoration: none;
        transition: background .15s;
    }

    .zt-export-btn:hover {
        background: rgba(255, 255, 255, .1);
        color: #fff;
    }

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

        .zt-compare,
        .zt-card,
        .zt-card > .card-body {
            position: static !important;
            width: auto !important;
            max-width: none !important;
            overflow: visible !important;
            margin: 0 !important;
            padding: 0 !important;
            border: 0 !important;
            box-shadow: none !important;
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
<div class="zt-compare container">
    <div class="card shadow-sm zt-card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="mb-0">{{ __('tablar.qr_export.print_title') }}</h5>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="zt-export-btn" onclick="window.print()">
                    <i class="bi bi-printer me-1" aria-hidden="true"></i>{{ __('tablar.qr_export.print_now') }}
                </button>
                <a href="{{ route('admin.lager.materials.qr-codes.index', ['selected' => $selectedIds]) }}" class="zt-export-btn">
                    {{ __('tablar.qr_export.back_to_selection') }}
                </a>
            </div>
        </div>

        <div class="card-body">
            <div class="qr-print-document">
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
        </div>
    </div>
</div>
@endsection
