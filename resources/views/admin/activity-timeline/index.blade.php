@extends('admin.layouts.index')

@section('content')
    <div class="zt-activity container-fluid py-4">
        <div class="card shadow-sm zt-card mb-4">
            <div class="card-header">
                <h5 class="mb-0">Aktivitäten</h5>
            </div>
            <div class="card-body">
                <form id="activityFilterForm" class="zt-filter-form row g-3">
                    <div class="col-md-5">
                        <label for="startDate" class="form-label zt-form-label">Von</label>
                        <input type="date" id="startDate" class="form-control zt-select"
                            value="{{ $startDate->format('Y-m-d') }}" required>
                    </div>
                    <div class="col-md-5">
                        <label for="endDate" class="form-label zt-form-label">Bis</label>
                        <input type="date" id="endDate" class="form-control zt-select"
                            value="{{ $endDate->format('Y-m-d') }}" required>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button class="zt-btn zt-btn--primary w-100" id="filterBtn" type="submit">
                            <i class="bi bi-funnel"></i> Anwenden
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div id="activityError" class="alert alert-danger d-none" role="alert"></div>

        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="card shadow-sm zt-card h-100">
                    <div class="card-header">
                        <h5 class="mb-0">Maschinenzeit</h5>
                    </div>
                    <div class="card-body zt-chart-body">
                        <canvas id="machineActivityChart"></canvas>
                    </div>
                    <div class="card-footer">Mit Aufsicht und Ohne Aufsicht</div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card shadow-sm zt-card h-100">
                    <div class="card-header">
                        <h5 class="mb-0">Benutzerzeit</h5>
                    </div>
                    <div class="card-body zt-chart-body">
                        <canvas id="userActivityChart"></canvas>
                    </div>
                    <div class="card-footer">Rüstzeit und Mit Aufsicht</div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm zt-card">
            <div class="card-header">
                <h5 class="mb-0">Aktivitätsdetails</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table zt-table zt-table--excel align-middle mb-0" id="activityTable">
                        <thead>
                            <tr>
                                <th>Datum</th>
                                <th>Benutzer</th>
                                <th>Maschine</th>
                                <th>Auftrag</th>
                                <th>Position</th>
                                <th>Benutzerzeit (Std.)</th>
                                <th>Maschinenzeit (Std.)</th>
                                <th>Aktion</th>
                            </tr>
                        </thead>
                        <tbody id="activityTableBody"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        let machineChart = null;
        let userChart = null;
        const chartColors = [
            'rgba(46, 90, 172, 0.75)',
            'rgba(30, 122, 70, 0.75)',
            'rgba(146, 101, 11, 0.75)',
            'rgba(102, 112, 133, 0.75)',
            'rgba(179, 38, 30, 0.75)',
        ];

        document.addEventListener('DOMContentLoaded', function () {
            document.getElementById('activityFilterForm').addEventListener('submit', function (event) {
                event.preventDefault();
                updateActivityChart();
            });

            loadActivityData(
                document.getElementById('startDate').value,
                document.getElementById('endDate').value
            );
        });

        function showActivityError(message) {
            const errorElement = document.getElementById('activityError');
            errorElement.textContent = message;
            errorElement.classList.remove('d-none');
        }

        function loadActivityData(startDate, endDate) {
            const url = new URL(@json(route('admin.time.activity-timeline.data')), window.location.origin);
            url.searchParams.set('start_date', startDate);
            url.searchParams.set('end_date', endDate);

            fetch(url, { headers: { Accept: 'application/json' } })
                .then(async response => {
                    const data = await response.json();
                    if (!response.ok) {
                        const validationMessage = data.errors
                            ? Object.values(data.errors).flat()[0]
                            : null;
                        const requestError = new Error('Die Aktivitätsdaten konnten nicht geladen werden.');
                        requestError.displayMessage = validationMessage || requestError.message;
                        throw requestError;
                    }

                    return data;
                })
                .then(data => {
                    document.getElementById('activityError').classList.add('d-none');
                    renderCharts(data);
                    renderActivityTable(data);
                })
                .catch(error => {
                    console.error('Fehler beim Laden der Aktivitätsdaten:', error);
                    showActivityError(error.displayMessage || 'Die Aktivitätsdaten konnten nicht geladen werden.');
                });
        }

        function updateActivityChart() {
            const startDate = document.getElementById('startDate').value;
            const endDate = document.getElementById('endDate').value;

            if (!startDate || !endDate) {
                showActivityError('Bitte wählen Sie ein Start- und Enddatum aus.');
                return;
            }

            if (startDate > endDate) {
                showActivityError('Das Startdatum muss vor oder am Enddatum liegen.');
                return;
            }

            loadActivityData(startDate, endDate);
        }

        function renderCharts(data) {
            renderMachineChart(prepareChartData(data.machineActivity.chartData, 'machine'));
            renderUserChart(prepareChartData(data.userActivity.chartData, 'user'));
        }

        function prepareChartData(chartData, ownerKey) {
            const groups = Object.create(null);
            chartData.forEach(item => {
                groups[item[ownerKey]] ??= [];
                groups[item[ownerKey]].push(item);
            });

            const dates = [...new Set(chartData.map(item => item.date))].sort();
            const datasets = Object.keys(groups).map((ownerName, index) => ({
                label: ownerName,
                data: dates.map(date => {
                    const item = groups[ownerName].find(entry => entry.date === date);
                    return item ? item.hours : 0;
                }),
                backgroundColor: chartColors[index % chartColors.length],
                borderColor: chartColors[index % chartColors.length].replace('0.75', '1'),
                borderWidth: 1,
            }));

            return {
                labels: dates.map(date => new Date(`${date}T00:00:00`).toLocaleDateString('de-DE', {
                    day: '2-digit',
                    month: 'short',
                })),
                datasets,
            };
        }

        function renderMachineChart(chartData) {
            if (machineChart) {
                machineChart.destroy();
            }

            machineChart = createActivityChart('machineActivityChart', chartData);
        }

        function renderUserChart(chartData) {
            if (userChart) {
                userChart.destroy();
            }

            userChart = createActivityChart('userActivityChart', chartData);
        }

        function createActivityChart(canvasId, chartData) {
            return new Chart(document.getElementById(canvasId).getContext('2d'), {
                type: 'bar',
                data: {
                    labels: chartData.labels,
                    datasets: chartData.datasets,
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: 'y',
                    scales: {
                        x: {
                            title: {
                                display: true,
                                text: 'Stunden',
                            },
                        },
                    },
                    plugins: {
                        legend: {
                            position: 'top',
                        },
                        tooltip: {
                            callbacks: {
                                label(context) {
                                    return `${context.dataset.label}: ${context.parsed.x.toFixed(2)} Stunden`;
                                },
                            },
                        },
                    },
                },
            });
        }

        function renderActivityTable(data) {
            const tbody = document.getElementById('activityTableBody');
            tbody.innerHTML = '';

            if (!data.detailedActivity || data.detailedActivity.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" class="zt-empty text-center py-4">Keine Aktivitäten für den ausgewählten Zeitraum gefunden.</td></tr>';
                return;
            }

            data.detailedActivity.forEach(activity => {
                const row = document.createElement('tr');
                const dateStr = new Date(`${activity.date}T00:00:00`).toLocaleDateString('de-DE');
                const project = String(activity.project ?? '—');
                const position = String(activity.position ?? '—');
                const detailsUrl = @json(route('admin.time.show', ['id' => '__ACTIVITY_ID__']));

                row.innerHTML = `
                    <td><small>${dateStr}</small></td>
                    <td>${escapeHtml(activity.user)}</td>
                    <td>${escapeHtml(activity.machine)}</td>
                    <td>
                        <span class="zt-tag" title="${escapeHtml(project)}">
                            ${escapeHtml(project.length > 20 ? project.substring(0, 20) + '...' : project)}
                        </span>
                    </td>
                    <td>
                        <span class="zt-tag" title="${escapeHtml(position)}">
                            ${escapeHtml(position.length > 15 ? position.substring(0, 15) + '...' : position)}
                        </span>
                    </td>
                    <td><strong>${Number(activity.userDuration).toFixed(2)}</strong></td>
                    <td><strong>${Number(activity.machineDuration).toFixed(2)}</strong></td>
                    <td>
                        <a href="${detailsUrl.replace('__ACTIVITY_ID__', encodeURIComponent(activity.id))}" class="zt-icon-btn zt-icon-btn--view" title="Details anzeigen" aria-label="Details anzeigen">
                            <i class="bi bi-eye"></i>
                        </a>
                    </td>
                `;

                tbody.appendChild(row);
            });
        }

        function escapeHtml(value) {
            const element = document.createElement('span');
            element.textContent = String(value ?? '—');
            return element.innerHTML;
        }
    </script>
@endpush

@push('styles')
    <style>
        .zt-activity {
            --zt-bg: #F5F6F8;
            --zt-ink: #1B1F24;
            --zt-muted: #667085;
            --zt-line: #DFE3E8;
            color: var(--zt-ink);
            font-variant-numeric: tabular-nums;
        }

        .zt-activity .zt-card {
            border: 1px solid var(--zt-line);
            border-radius: 10px;
            overflow: hidden;
        }

        .zt-activity .zt-card > .card-header {
            background: var(--zt-ink);
            color: #fff;
            border-bottom: none;
        }

        .zt-activity .zt-card > .card-body {
            background: var(--zt-bg);
        }

        .zt-activity .zt-chart-body {
            height: 300px;
        }

        .zt-activity .card-footer {
            background: #FAFBFC;
            color: var(--zt-muted);
            font-size: .78rem;
        }

        .zt-activity .zt-filter-form {
            background: #fff;
            border: 1px solid var(--zt-line);
            border-radius: 8px;
            padding: 1rem;
        }

        .zt-activity .zt-form-label {
            color: var(--zt-muted);
            font-size: .75rem;
            font-weight: 600;
        }

        .zt-activity .zt-select {
            border: 1px solid var(--zt-line);
            border-radius: 8px;
            color: var(--zt-ink);
            font-size: .84rem;
        }

        .zt-activity .zt-select:focus {
            border-color: var(--zt-ink);
            box-shadow: none;
        }

        .zt-activity .zt-btn {
            align-items: center;
            border: 1px solid var(--zt-line);
            border-radius: 8px;
            display: inline-flex;
            font-size: .84rem;
            font-weight: 500;
            justify-content: center;
            padding: .4rem .9rem;
        }

        .zt-activity .zt-btn--primary {
            background: var(--zt-ink);
            border-color: var(--zt-ink);
            color: #fff;
        }

        .zt-activity .zt-btn--primary:hover {
            background: #000;
            color: #fff;
        }

        .zt-activity .zt-table--excel {
            background: #fff;
            border: 1px solid var(--zt-line);
            border-radius: 8px;
            overflow: hidden;
        }

        .zt-activity .zt-table--excel thead th {
            background: #FAFBFC;
            border-bottom: 1px solid var(--zt-line);
            color: var(--zt-muted);
            font-size: .72rem;
            font-weight: 600;
            padding: .6rem .7rem;
            white-space: nowrap;
        }

        .zt-activity .zt-table--excel tbody td {
            border-bottom: 1px solid var(--zt-line);
            font-size: .84rem;
            padding: .55rem .7rem;
        }

        .zt-activity .zt-table--excel tbody tr:hover {
            background: #FAFBFC;
        }

        .zt-activity .zt-tag {
            background: #FAFBFC;
            border: 1px solid var(--zt-line);
            border-radius: 5px;
            color: var(--zt-muted);
            display: inline-block;
            font-size: .68rem;
            font-weight: 500;
            max-width: 180px;
            overflow: hidden;
            padding: .05rem .4rem;
            text-overflow: ellipsis;
            vertical-align: middle;
            white-space: nowrap;
        }

        .zt-activity .zt-icon-btn {
            align-items: center;
            background: #fff;
            border: 1px solid var(--zt-line);
            border-radius: 8px;
            color: var(--zt-muted);
            display: inline-flex;
            height: 34px;
            justify-content: center;
            text-decoration: none;
            width: 34px;
        }

        .zt-activity .zt-icon-btn--view:hover {
            border-color: #2E5AAC;
            color: #2E5AAC;
        }

        .zt-activity .zt-empty {
            color: var(--zt-muted);
            font-size: .85rem;
        }

        .zt-activity canvas {
            max-height: 300px;
        }

        @media (max-width: 767.98px) {
            .zt-activity .zt-chart-body {
                height: 360px;
            }
        }
    </style>
@endpush
