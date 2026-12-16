@extends('admin.layouts.index')

@section('title', 'Admin Dashboard')

@php
    $currentDate = \Carbon\Carbon::now()->locale('de')->translatedFormat('l, d M Y');
@endphp

@section('content')
<style>
    :root {
        --brand-blue: #002752;
        --brand-blue-hover: #001a3d;
        --brand-blue-light: #e8edf3;
    }

    /* --- Entrance animation --- */
    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(16px); }
        to   { opacity: 1; transform: translateY(0); }
    }

    .fade-in-up {
        opacity: 0;
        animation: fadeInUp .5s ease forwards;
    }

    .delay-1 { animation-delay: .05s; }
    .delay-2 { animation-delay: .12s; }
    .delay-3 { animation-delay: .19s; }
    .delay-4 { animation-delay: .26s; }
    .delay-5 { animation-delay: .33s; }
    .delay-6 { animation-delay: .40s; }

    /* --- Stat cards --- */
    .stat-card {
        border: 0;
        border-radius: .9rem;
        overflow: hidden;
        transition: transform .2s ease, box-shadow .2s ease;
    }

    .stat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 .75rem 1.5rem rgba(0, 39, 82, .12) !important;
    }

    .stat-icon {
        width: 52px;
        height: 52px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        flex-shrink: 0;
    }

    .stat-icon.bg-blue-soft   { background: var(--brand-blue-light); color: var(--brand-blue); }
    .stat-icon.bg-success-soft{ background: #e6f7ee; color: #1e7e4d; }
    .stat-icon.bg-warning-soft{ background: #fff6e0; color: #a17400; }
    .stat-icon.bg-info-soft   { background: #e5f6fb; color: #0d7490; }
    .stat-icon.bg-danger-soft { background: #fdeaea; color: #b3261e; }

    .stat-value {
        font-size: 1.6rem;
        font-weight: 700;
        color: #1c1c1c;
    }

    .stat-label {
        font-size: .82rem;
        color: #6c757d;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: .03em;
    }

    /* --- Low stock list --- */
    .low-stock-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: .6rem .25rem;
        border-bottom: 1px solid #f1f3f5;
    }

    .low-stock-item:last-child { border-bottom: none; }

    .low-stock-pill {
        font-size: .72rem;
        font-weight: 700;
        padding: .25rem .6rem;
        border-radius: 20px;
        background: #fdeaea;
        color: #b3261e;
    }

    .low-stock-pill.critical {
        background: #b3261e;
        color: #fff;
    }

    .card-header-clean {
        background: #fff;
        border-bottom: 1px solid #f1f3f5;
    }

    /* --- Chart card headers --- */
    .chart-card .card-header,
    .card-header-blue {
        background: linear-gradient(135deg, var(--brand-blue), var(--brand-blue-hover));
        color: #fff;
        border-bottom: 0;
    }

    /* --- Heatmap --- */
    .heatmap-cell {
        width: 24px;
        height: 24px;
        border-radius: 3px;
        padding: 0;
    }

    .zt-tag {
        display: inline-block; font-size: .68rem; font-weight: 500; color: var(--zt-muted);
        border: 1px solid var(--zt-line); border-radius: 5px; padding: .05rem .4rem; margin-right: .3rem;
        background: #FAFBFC;
    }
</style>

<div class="container-fluid py-4">

    {{-- Dashboard Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4 fade-in-up">
        <div>
            <h4 class="fw-semibold mb-0">{{ $greeting }}, {{ Auth::user()->name }}</h4>
            {{-- <span class="text-muted small">Hier ist dein Überblick für heute</span> --}}
        </div>
        <span class="text-muted">{{ $currentDate }}</span>
    </div>

    {{-- Summary Cards --}}
    <div class="row g-4 mb-4">
        <div class="col-md-4 col-lg-2">
            <div class="card stat-card shadow-sm fade-in-up delay-1">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-blue-soft"><i class="bi bi-kanban-fill"></i></div>
                    <div>
                        <div class="stat-label">Aufträge</div>
                        <a class="text-decoration-none" href="{{ route('admin.projects') }}">
                            <div class="stat-value counter" data-target="{{ $projectsCount ?? 0 }}">0</div>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4 col-lg-2">
            <div class="card stat-card shadow-sm fade-in-up delay-2">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-success-soft"><i class="bi bi-people-fill"></i></div>
                    <div>
                        <div class="stat-label">Benutzer</div>
                        <a class="text-decoration-none" href="{{ route('admin.users') }}">
                            <div class="stat-value counter" data-target="{{ $usersCount ?? 0 }}">0</div>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4 col-lg-2">
            <div class="card stat-card shadow-sm fade-in-up delay-3">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-warning-soft"><i class="bi bi-list-task"></i></div>
                    <div>
                        <div class="stat-label">Werkzeuge</div>
                        <a class="text-decoration-none" href="{{ route('admin.lager.index') }}">
                            <div class="stat-value counter" data-target="{{ $werkzeugeCount ?? 0 }}">0</div>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4 col-lg-2">
            <div class="card stat-card shadow-sm fade-in-up delay-4">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-info-soft"><i class="bi bi-boxes"></i></div>
                    <div>
                        <div class="stat-label">Materialien</div>
                        <a class="text-decoration-none" href="{{ route('admin.lager.index') }}">
                            <div class="stat-value counter" data-target="{{ $materialsCount ?? 0 }}">0</div>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4 col-lg-2">
            <div class="card stat-card shadow-sm fade-in-up delay-5">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-blue-soft"><i class="bi bi-diagram-3-fill"></i></div>
                    <div>
                        <div class="stat-label">Lager</div>
                        <a class="text-decoration-none" href="{{ route('admin.lager.index') }}">
                            <div class="stat-value counter" data-target="{{ $lagersCount ?? 0 }}">0</div>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4 col-lg-2">
            <div class="card stat-card shadow-sm fade-in-up delay-6">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="stat-icon bg-danger-soft"><i class="bi bi-exclamation-triangle-fill"></i></div>
                    <div>
                        <div class="stat-label">Niedriger Bestand</div>
                        <a class="text-decoration-none" href="{{ route('admin.lager.index') }}">
                            <div class="stat-value counter" data-target="{{ $lowStockCount ?? 0 }}">0</div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Activity Summary Cards (Last 10 Days) + Low Stock --}}
    <div class="row g-4 mb-4">
        {{-- Most Active Machine --}}
        <div class="col-md-4">
            <div class="card stat-card shadow-sm h-100 fade-in-up delay-1">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h6 class="fw-semibold mb-2">
                                <i class="bi bi-speedometer2 text-info me-1"></i> Aktivste Maschine
                            </h6>
                            @if($mostActiveMachine)
                                <h5 class="fw-bold mb-1">{{ $mostActiveMachine->machine->name ?? 'N/A' }}</h5>
                                <span class="badge bg-light text-dark border">
                                    {{ number_format($mostActiveMachine->hours, 2) }} Std. Maschinenzeit (10 Tage)
                                </span>
                            @else
                                <p class="text-muted mb-0 small">Keine Aktivität</p>
                            @endif
                        </div>
                        <a href="{{ route('admin.time.activity-timeline') }}" class="btn btn-sm btn-outline-info">
                            <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- Most Active User --}}
        <div class="col-md-4">
            <div class="card stat-card shadow-sm h-100 fade-in-up delay-2">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h6 class="fw-semibold mb-2">
                                <i class="bi bi-person-check text-success me-1"></i> Aktivster Nutzer
                            </h6>
                            @if($mostActiveUser)
                                <h5 class="fw-bold mb-1">{{ $mostActiveUser->user->name ?? 'N/A' }}</h5>
                                <span class="badge bg-light text-dark border">
                                    {{ number_format($mostActiveUser->hours, 2) }} Std. Benutzerzeit (10 Tage)
                                </span>
                            @else
                                <p class="text-muted mb-0 small">Keine Aktivität</p>
                            @endif
                        </div>
                        <a href="{{ route('admin.time.activity-timeline') }}" class="btn btn-sm btn-outline-success">
                            <i class="bi bi-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        {{-- Low Stock Materials --}}
        <div class="col-md-4">
            <div class="card stat-card shadow-sm h-100 fade-in-up delay-3">
                <div class="card-body">
                    <h6 class="fw-semibold mb-2">
                        <i class="bi bi-exclamation-triangle text-danger me-1"></i> Niedriger Materialbestand
                    </h6>

                    @if(($lowStockMaterials ?? collect())->isNotEmpty())
                        @foreach($lowStockMaterials as $material)
                            <div class="low-stock-item">
                                <span class="small">
                                    <a href="{{ route('admin.tablar.show', [$material->lager_id, $material->id]) }}" class="text-decoration-none text-dark">
                                        {{ Str::limit($material->name, 22) }}
                                    </a>
                                </span>
                                <span class="low-stock-pill {{ $material->available_total <= 0 ? 'critical' : '' }}"
                                    title="Bestand inklusive reservierter und bestellter Mengen">
                                    {{ $material->available_total }} / {{ $material->threshold }} {{ $material->unit }}
                                </span>
                            </div>
                        @endforeach
                    @else
                        <p class="text-muted mb-0 small">Alle Bestände im grünen Bereich ✅</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Daily working hours and actionable exceptions --}}
    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="card shadow-sm border-0 rounded-3 h-100 fade-in-up delay-1">
                <div class="card-header card-header-blue d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>Gebuchte Stunden heute</h5>
                    <span class="badge bg-light text-dark border fs-6">
                        {{ number_format($dailyWorkSummary['totalHours'], 2, ',', '.') }} Std.
                    </span>
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        <div class="col-md-6">
                            <h6 class="fw-semibold">Nach Mitarbeitenden · Top 5</h6>
                            @forelse($dailyWorkSummary['byUser'] as $entry)
                                <div class="low-stock-item">
                                    <span class="small">{{ $entry['name'] }}</span>
                                    <span class="badge bg-light text-dark border">{{ number_format($entry['hours'], 2, ',', '.') }} Std.</span>
                                </div>
                            @empty
                                <p class="text-muted mb-0 small">Heute noch keine Benutzerzeit gebucht.</p>
                            @endforelse
                        </div>
                        <div class="col-md-6">
                            <h6 class="fw-semibold">Nach Aufträgen · Top 5</h6>
                            @forelse($dailyWorkSummary['byProject'] as $entry)
                                <div class="low-stock-item">
                                    <span class="small">
                                        <span class="d-block fw-semibold">{{ $entry['orderNumber'] ?: $entry['name'] }}</span>
                                        @if($entry['orderNumber'])
                                            <span class="text-muted">{{ Str::limit($entry['name'], 28) }}</span>
                                        @endif
                                    </span>
                                    <span class="badge bg-light text-dark border">{{ number_format($entry['hours'], 2, ',', '.') }} Std.</span>
                                </div>
                            @empty
                                <p class="text-muted mb-0 small">Heute noch keine Projektzeit gebucht.</p>
                            @endforelse
                        </div>
                    </div>
                    <a href="{{ route('admin.time.activity-timeline') }}" class="btn btn-sm btn-outline-secondary mt-3">
                        Zeitübersicht öffnen <i class="bi bi-arrow-right ms-1"></i>
                    </a>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card shadow-sm border-0 rounded-3 h-100 fade-in-up delay-2">
                <div class="card-header card-header-blue">
                    <h5 class="mb-0"><i class="bi bi-exclamation-circle me-2"></i>Offene Handlungsbedarfe</h5>
                </div>
                <div class="card-body">
                    <a href="{{ route('admin.projects') }}" class="low-stock-item text-decoration-none text-dark">
                        <span class="small"><i class="bi bi-calendar-x text-danger me-1"></i>Überfällige oder bald fällige Aufträge</span>
                        <span class="badge {{ $atRiskProjectCount ? 'bg-danger' : 'bg-success' }}">{{ $atRiskProjectCount }}</span>
                    </a>
                    <a href="{{ route('admin.lager.index') }}" class="low-stock-item text-decoration-none text-dark">
                        <span class="small"><i class="bi bi-box-seam text-warning me-1"></i>Material am oder unter Meldebestand</span>
                        <span class="badge {{ $lowStockCount ? 'bg-warning text-dark' : 'bg-success' }}">{{ $lowStockCount }}</span>
                    </a>
                    <a href="{{ route('admin.time.change') }}" class="low-stock-item text-decoration-none text-dark">
                        <span class="small"><i class="bi bi-pencil-square text-info me-1"></i>Offene Zeitänderungen</span>
                        <span class="badge {{ $pendingTimeChangeRequestsCount ? 'bg-warning text-dark' : 'bg-success' }}">{{ $pendingTimeChangeRequestsCount }}</span>
                    </a>
                    @if(!$atRiskProjectCount && !$lowStockCount && !$pendingTimeChangeRequestsCount)
                        <p class="text-muted small mb-0 mt-3">Keine offenen Handlungsbedarfe aus diesen Bereichen.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Machine Activity Heatmap --}}
    <div class="row g-4 mb-4">
        <div class="col-12">
            <div class="card shadow-sm border-0 rounded-3 fade-in-up delay-4">
                <div class="card-header card-header-clean">
                    <h5 class="mb-0"><i class="bi bi-grid-3x3-gap-fill me-2"></i>Maschinenaktivität nach Tagesstunde (letzte 10 Tage)</h5>
                </div>
                <div class="card-body table-responsive-wrapper">
                    @if(empty($activityHeatmap['machines']))
                        <p class="text-muted mb-0 small">Keine Aktivität im Zeitraum</p>
                    @else
                        @php $heatmapMax = $activityHeatmap['maxHours'] ?: 1; @endphp
                        <table class="table table-sm mb-0 heatmap-table">
                            <thead>
                                <tr>
                                    <th>Maschine</th>
                                    @for($h = 0; $h < 24; $h++)
                                        <th class="text-center small text-muted" title="{{ sprintf('%02d:00–%02d:00', $h, ($h + 1) % 24) }}">
                                            {{ sprintf('%02d', $h) }}
                                        </th>
                                    @endfor
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($activityHeatmap['machines'] as $i => $name)
                                    <tr>
                                        <td class="fw-semibold small">{{ Str::limit($name, 18) }}</td>
                                        @foreach($activityHeatmap['data'][$i] as $hours)
                                            @php $intensity = $hours > 0 ? min(1, $hours / $heatmapMax) : 0; @endphp
                                            <td class="heatmap-cell" style="background: rgba(0,39,82,{{ $intensity * 0.85 }});"
                                                title="{{ number_format($hours, 2, ',', '.') }} kumulierte Std.">
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <div class="d-flex align-items-center gap-2 mt-3 small text-muted">
                            <span>0 Std.</span>
                            <span aria-hidden="true" style="width: 120px; height: 10px; border-radius: 5px; background: linear-gradient(90deg, rgba(0,39,82,0), rgba(0,39,82,.85));"></span>
                            <span>{{ number_format($heatmapMax, 2, ',', '.') }} Std.</span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Pending Time Change Requests + Upcoming Deadlines --}}
    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="card stat-card shadow-sm h-100 fade-in-up delay-5">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-semibold mb-0"><i class="bi bi-clock-history text-warning me-1"></i> Offene Zeitänderungen</h6>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-warning text-dark">{{ $pendingTimeChangeRequestsCount }}</span>
                            <a href="{{ route('admin.time.change') }}" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                    @forelse($pendingTimeChangeRequests as $req)
                        <div class="low-stock-item">
                            <span class="small">{{ $req->requestedBy->name ?? 'Unbekannt' }}</span>
                            <span class="text-muted small">{{ $req->created_at->diffForHumans() }}</span>
                        </div>
                    @empty
                        <p class="text-muted mb-0 small">Keine offenen Anfragen ✅</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card stat-card shadow-sm h-100 fade-in-up delay-6">
                <div class="card-body">
                    <h6 class="fw-semibold mb-2"><i class="bi bi-calendar-event text-info me-1"></i> Anstehende Fristen (8–30 Tage)</h6>
                    @forelse($upcomingDeadlines as $project)
                        <div class="low-stock-item">
                            <span class="small">{{ Str::limit($project->project_name, 22) }}</span>
                            <span class="badge bg-light text-dark border">{{ $project->end_time->format('d.m.') }}</span>
                        </div>
                    @empty
                        <p class="text-muted mb-0 small">Keine Fristen im Zeitraum von 8 bis 30 Tagen</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Auftrag status chart + overdue/at-risk orders --}}
    <div class="row g-4 mb-4">
        <div class="col-lg-4">
            <div class="card chart-card shadow-sm border-0 h-100 fade-in-up delay-1">
                <div class="card-header"><h5 class="mb-0"><i class="bi bi-pie-chart-fill me-2"></i>Auftragsstatus</h5></div>
                <div class="card-body"><canvas id="statusChart" height="220"></canvas></div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card shadow-sm border-0 rounded-3 h-100 fade-in-up delay-2">
                <div class="card-header card-header-blue"><h5 class="mb-0">Überfällige oder innerhalb von 7 Tagen fällige Aufträge</h5></div>
                <div class="card-body table-responsive-wrapper">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th>Auftrag</th><th>Ende</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse($overdueAndAtRiskProjects as $project)
                                <tr>
                                    <td>
                                        <a href="{{ route('admin.projects.show', $project->id) }}" class="text-decoration-none text-dark">
                                            {{ Str::limit($project->project_name, 28) }}
                                        </a>
                                        <div class="mt-1">
                                            @if($project->auftragsnummer_zt)
                                                <a href="{{ route('admin.projects.show', $project) }}" class="zt-tag" title="Auftrag anzeigen">ZT: {{ $project->auftragsnummer_zt }}</a>
                                            @endif
                                            @if($project->auftragsnummer_zf)
                                                <a href="{{ route('admin.projects.show', $project) }}" class="zt-tag" title="Auftrag anzeigen">ZF: {{ $project->auftragsnummer_zf }}</a>
                                            @endif
                                        </div>
                                    </td>
                                    <td>{{ $project->end_time->format('d.m.Y') }}</td>
                                    <td>
                                        @if($project->end_time->isPast())
                                            <span class="badge bg-danger">Überfällig · {{ $project->end_time->diffForHumans(null, true) }}</span>
                                        @else
                                            <span class="badge bg-warning text-dark">Fällig in {{ now()->diffInDays($project->end_time) }} Tg.</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-muted small">Keine überfälligen oder gefährdeten Aufträge ✅</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Recent Projects Table --}}
    <div class="row mt-4">
        <div class="col-12">
            <div class="card shadow-sm border-0 rounded-3 fade-in-up delay-3">
                <div class="card-header card-header-blue">
                    <h5 class="mb-0">Aktuelle Aufträge</h5>
                </div>
                <div class="card-body table-responsive-wrapper">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Auftragsbezeichnung</th>
                                <th>Start</th>
                                <th>Ende</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentProjects as $project)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>
                                    <a href="{{ route('admin.projects.show', $project->id) }}" class="text-decoration-none text-dark">
                                        {{ Str::limit($project->project_name, 30) }}
                                    </a>
                                    <div class="mt-1">
                                        @if($project->auftragsnummer_zt)
                                            <a href="{{ route('admin.projects.show', $project->id) }}" class="zt-tag" title="Auftrag anzeigen">ZT: {{ $project->auftragsnummer_zt }}</a>
                                        @endif
                                        @if($project->auftragsnummer_zf)
                                            <a href="{{ route('admin.projects.show', $project->id) }}" class="zt-tag" title="Auftrag anzeigen">ZF: {{ $project->auftragsnummer_zf }}</a>
                                        @endif
                                    </div>
                                </td>
                                <td>{{ $project->start_time?->format('d.m.Y') ?? '-' }}</td>
                                <td>{{ $project->end_time?->format('d.m.Y') ?? '-' }}</td>
                                <td>
                                    @if($project->status)
                                        <span class="badge" style="background-color: {{ $project->status->color ?: '#667085' }}; color: #fff;">
                                            {{ $project->status->name }}
                                        </span>
                                    @else
                                        <span class="badge bg-secondary">Unbekannt</span>
                                    @endif
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-center text-muted">Keine Aufträge vorhanden.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

</div>

{{-- Chart.js --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // --- Animated number counters ---
    document.querySelectorAll('.counter').forEach((el) => {
        const target = parseInt(el.dataset.target, 10) || 0;
        const duration = 900;
        const start = performance.now();

        function step(now) {
            const progress = Math.min((now - start) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3); // ease-out cubic
            el.textContent = Math.floor(eased * target).toLocaleString('de-DE');
            if (progress < 1) {
                requestAnimationFrame(step);
            } else {
                el.textContent = target.toLocaleString('de-DE');
            }
        }
        requestAnimationFrame(step);
    });

    const statusCtx = document.getElementById('statusChart').getContext('2d');
    new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: @json($projectStatusDistribution->pluck('name')),
            datasets: [{
                data: @json($projectStatusDistribution->pluck('projects_count')),
                backgroundColor: @json($projectStatusDistribution->pluck('color')),
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });
</script>
@endsection