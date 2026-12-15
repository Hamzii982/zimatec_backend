@extends('admin.layouts.index')

@section('content')
    <div class="container mt-4">
        <div class="card">
            <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Aufzeichnung Nachtragen</h5>
                <a href="{{ route('admin.time.records') }}" class="btn btn-success btn-sm">
                    <i class="bi bi-plus-circle me-1"></i> Alle Aufzeichnung
                </a>
            </div>
            <div class="card-body">

                <form action="{{ route('admin.time.store-changed-logs', $record->id) }}" method="POST">
                    @csrf
    
                    <div class="d-flex flex-wrap align-items-center gap-4 mb-3 text-secondary">
        
                        <div>
                            <i class="bi bi-person-fill me-1 text-dark"></i>
                            <strong>Bediener:</strong> {{ $record->user->name }}
                        </div>
                    
                        <div>
                            <i class="bi bi-folder-fill me-1 text-primary"></i>
                            <strong>Auftrag:</strong> {{ $record->project->project_name }}
                        </div>
                    
                        <div>
                            <i class="bi bi-cpu-fill me-1 text-success"></i>
                            <strong>Maschine:</strong> {{ $record->machine->name }}
                        </div>
                        <!-- New Start & End time inputs -->
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="bi bi-clock-fill me-1 text-danger"></i>
                            <strong>Anfang:</strong>
                            <input type="datetime-local" name="record_start_time" id="mainStartTime" step="1"
                                value="{{ \Carbon\Carbon::parse($record->start_time)->format('Y-m-d\TH:i:s') }}"
                                class="form-control form-control-sm">
                        </div>

                        <div class="d-flex align-items-center gap-2 mb-2">
                            <i class="bi bi-clock-fill me-1 text-warning"></i>
                            <strong>Beendet:</strong>
                            <input type="datetime-local" name="record_end_time" id="mainEndTime" step="1"
                                value="{{ $record->end_time ? \Carbon\Carbon::parse($record->end_time)->format('Y-m-d\TH:i:s') : '' }}"
                                class="form-control form-control-sm">
                        </div>
                    </div>
                    <hr>

                    <h5 class="fw-semibold">Aktuelle Logs Bearbeiten</h5>
                    <table class="table table-striped mt-4">
                        <thead>
                            <tr>
                                <th>Status</th>
                                <th>Start Time</th>
                                <th>End Time</th>
                                <th>Still Running</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="logTableBody">
                            @foreach ($record->logs as $index => $log)
                                <tr>
                                    <td>
                                        <input type="hidden" name="logs[{{ $index }}][id]" value="{{ $log->id }}">
                                        <input type="hidden" name="logs[{{ $index }}][status_id]" value="{{ $log->status->id }}">
                                        <input type="hidden" name="logs[{{ $index }}][delete]" value="false">
                                        {{ $log->status->name }}
                                    </td>
                                    <td>
                                        <input type="datetime-local" name="logs[{{ $index }}][start_time]" step="1"
                                            value="{{ \Carbon\Carbon::parse($log->start_time)->format('Y-m-d\TH:i:s') }}"
                                            class="form-control start-time-field w-auto">
                                    </td>
                                    <td>
                                        <input type="datetime-local" name="logs[{{ $index }}][end_time]" step="1"
                                            value="{{ $log->end_time ? \Carbon\Carbon::parse($log->end_time)->format('Y-m-d\TH:i:s') : '' }}"
                                            class="form-control end-time-field w-auto"
                                            {{ $log->end_time ? '' : 'readonly' }}>
                                    </td>
                                    <td class="text-center">
                                        <input type="checkbox" class="still-running" 
                                            {{ is_null($log->end_time) ? 'checked' : '' }}>
                                    </td>
                                    <td><button type="button" class="btn btn-danger btn-sm removeRowBtn">×</button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <button type="button" id="addRowBtn" class="btn btn-outline-primary mb-3">+ Add New Log</button>

                    <h5 class="fw-semibold">Manuelle Prozesse bearbeiten</h5>
                    <table class="table table-striped mt-4">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Start Time</th>
                                <th>End Time</th>
                                <th>Still Running</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="processTableBody">
                            @forelse ($record->processes as $pIndex => $process)
                                <tr>
                                    <td>
                                        <input type="hidden" name="processes[{{ $pIndex }}][id]" value="{{ $process->id }}">
                                        <input type="hidden" name="processes[{{ $pIndex }}][delete]" value="false">
                                        <input type="text" name="processes[{{ $pIndex }}][name]"
                                            value="{{ $process->name }}" class="form-control" required>
                                    </td>
                                    <td>
                                        <input type="datetime-local" name="processes[{{ $pIndex }}][start_time]" step="1"
                                            value="{{ \Carbon\Carbon::parse($process->start_time)->format('Y-m-d\TH:i:s') }}"
                                            class="form-control w-auto" required>
                                    </td>
                                    <td>
                                        <input type="datetime-local" name="processes[{{ $pIndex }}][end_time]" step="1"
                                            value="{{ $process->end_time ? \Carbon\Carbon::parse($process->end_time)->format('Y-m-d\TH:i:s') : '' }}"
                                            class="form-control process-end-time-field w-auto"
                                            {{ $process->end_time ? '' : 'disabled' }}>
                                    </td>
                                    <td class="text-center">
                                        <input type="checkbox" class="process-still-running"
                                            {{ is_null($process->end_time) ? 'checked' : '' }}>
                                    </td>
                                    <td><button type="button" class="btn btn-danger btn-sm removeProcessRowBtn">×</button></td>
                                </tr>
                            @empty
                                <tr id="noProcessRow">
                                    <td colspan="5" class="text-muted">Keine manuellen Prozesse für diesen Datensatz.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>

                    <button type="button" id="addProcessRowBtn" class="btn btn-outline-primary mb-3">+ Add New Process</button>

                    <div class="mb-3">
                        <label for="reason" class="form-label"><strong>Reason for Change:</strong></label>
                        <textarea name="reason" id="reason" rows="4" class="form-control" required></textarea>
                    </div>

                    <button type="submit" class="btn btn-success">Submit Change Request</button>
                </form>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const mainStartTime = document.getElementById('mainStartTime');
        const mainEndTime = document.getElementById('mainEndTime');
        const logTbody = document.getElementById('logTableBody');
        const processTbody = document.getElementById('processTableBody');
        let logIndex = {{ $record->logs->count() }};
        let processIndex = {{ $record->processes->count() }};

        function getVisibleLogRows() {
            return Array.from(logTbody.querySelectorAll('tr')).filter(row => row.style.display !== 'none');
        }

        function syncMainTimes() {
            const rows = getVisibleLogRows();
            let earliestStart = '';
            let latestEnd = '';

            rows.forEach(row => {
                const startTime = row.querySelector('.start-time-field')?.value;
                const endTime = row.querySelector('.end-time-field')?.value;

                if (startTime && (!earliestStart || startTime < earliestStart)) {
                    earliestStart = startTime;
                }

                if (endTime && (!latestEnd || endTime > latestEnd)) {
                    latestEnd = endTime;
                }
            });

            mainStartTime.value = earliestStart;
            mainEndTime.value = latestEnd;
        }

        function removeAutomaticProcessForLog(logIndexValue) {
            const processRow = processTbody.querySelector(`tr[data-auto-log-index="${logIndexValue}"]`);
            if (!processRow) return;

            processRow.remove();
            if (!processTbody.querySelector('tr:not(#noProcessRow)')) {
                const noProcessRow = document.createElement('tr');
                noProcessRow.id = 'noProcessRow';
                noProcessRow.innerHTML = '<td colspan="5" class="text-muted">Keine manuellen Prozesse für diesen Datensatz.</td>';
                processTbody.appendChild(noProcessRow);
            }
        }

        function syncAutomaticProcessForLog(logRow) {
            const statusSelect = logRow?.querySelector('select[name^="logs["][name$="[status_id]"]');
            if (!statusSelect) return;

            const logIndexMatch = statusSelect.name.match(/^logs\[(\d+)\]/);
            if (!logIndexMatch) return;

            const logIndexValue = logIndexMatch[1];
            const selectedStatus = statusSelect.selectedOptions[0]?.dataset.statusName;
            let processRow = processTbody.querySelector(`tr[data-auto-log-index="${logIndexValue}"]`);

            if (selectedStatus !== 'Ohne Aufsicht') {
                removeAutomaticProcessForLog(logIndexValue);
                return;
            }

            if (!processRow) {
                const noProcessRow = document.getElementById('noProcessRow');
                if (noProcessRow) noProcessRow.remove();

                processRow = document.createElement('tr');
                processRow.dataset.autoLogIndex = logIndexValue;
                processRow.innerHTML = `
                    <td><input type="text" name="processes[${processIndex}][name]" value="Ohne Aufsicht (automatisch)" class="form-control" required></td>
                    <td><input type="datetime-local" name="processes[${processIndex}][start_time]" step="1" class="form-control w-auto" required readonly></td>
                    <td><input type="datetime-local" name="processes[${processIndex}][end_time]" step="1" class="form-control process-end-time-field w-auto" readonly></td>
                    <td class="text-center"><input type="checkbox" class="process-still-running" disabled></td>
                    <td></td>
                `;
                processTbody.appendChild(processRow);
                processIndex++;
            }

            const logStartTime = logRow.querySelector('.start-time-field');
            const logEndTime = logRow.querySelector('.end-time-field');
            const processStartTime = processRow.querySelector('input[name$="[start_time]"]');
            const processEndTime = processRow.querySelector('.process-end-time-field');
            const processStillRunning = processRow.querySelector('.process-still-running');

            processStartTime.value = logStartTime.value;
            processEndTime.value = logEndTime.value;
            processEndTime.readOnly = true;
            processStillRunning.checked = logEndTime.readOnly;
        }

        function isLogTimeField(target) {
            return target.classList.contains('start-time-field')
                || target.classList.contains('end-time-field');
        }

        document.addEventListener('input', function (e) {
            if (isLogTimeField(e.target)) {
                syncMainTimes();
                syncAutomaticProcessForLog(e.target.closest('tr'));
            }
        });

        document.addEventListener('change', function (e) {
            if (isLogTimeField(e.target)) {
                syncMainTimes();
                syncAutomaticProcessForLog(e.target.closest('tr'));
            }
            if (e.target.classList.contains('still-running')) {
                const row = e.target.closest('tr');
                const endTimeField = row.querySelector('.end-time-field');
                endTimeField.readOnly = e.target.checked;
                if (e.target.checked) endTimeField.value = '';
                syncMainTimes();
                syncAutomaticProcessForLog(row);
            }
            if (e.target.matches('select[name^="logs["][name$="[status_id]"]')) {
                syncAutomaticProcessForLog(e.target.closest('tr'));
            }
            if (e.target.classList.contains('process-still-running')) {
                const row = e.target.closest('tr');
                const endTimeField = row.querySelector('.process-end-time-field');
                endTimeField.disabled = e.target.checked;
                if (e.target.checked) endTimeField.value = '';
            }
        });

        document.getElementById('addRowBtn').addEventListener('click', function () {
            const newRow = document.createElement('tr');
            newRow.innerHTML = `
                <td>
                    <select name="logs[${logIndex}][status_id]" class="form-select" required>
                        @foreach (\App\Models\MachineStatus::where('active', true)->get() as $status)
                            <option value="{{ $status->id }}" data-status-name="{{ $status->name }}">{{ $status->name }}</option>
                        @endforeach
                    </select>
                </td>
                <td><input type="datetime-local" name="logs[${logIndex}][start_time]" step="1" class="form-control start-time-field w-auto" required></td>
                <td><input type="datetime-local" name="logs[${logIndex}][end_time]" step="1" class="form-control end-time-field w-auto" readonly></td>
                <td class="text-center"><input type="checkbox" class="still-running" checked></td>
                <td><button type="button" class="btn btn-danger btn-sm removeRowBtn">×</button></td>
            `;
            logTbody.appendChild(newRow);
            logIndex++;
            syncMainTimes();
        });

        document.getElementById('addProcessRowBtn').addEventListener('click', function () {
            const noProcessRow = document.getElementById('noProcessRow');
            if (noProcessRow) noProcessRow.remove();

            const newRow = document.createElement('tr');
            newRow.innerHTML = `
                <td><input type="text" name="processes[${processIndex}][name]" class="form-control" placeholder="Prozess Name" required></td>
                <td><input type="datetime-local" name="processes[${processIndex}][start_time]" step="1" class="form-control w-auto" required></td>
                <td><input type="datetime-local" name="processes[${processIndex}][end_time]" step="1" class="form-control process-end-time-field w-auto" disabled></td>
                <td class="text-center"><input type="checkbox" class="process-still-running" checked></td>
                <td><button type="button" class="btn btn-danger btn-sm removeProcessRowBtn">×</button></td>
            `;
            processTbody.appendChild(newRow);
            processIndex++;
        });

        document.addEventListener('click', function (e) {
            if (e.target.classList.contains('removeRowBtn')) {
                const row = e.target.closest('tr');
                const idField = row.querySelector('input[name*="[id]"]');
                const deleteField = row.querySelector('input[name*="[delete]"]');

                if (idField) {
                    if (deleteField) deleteField.value = 'true';
                    row.style.display = 'none';
                } else {
                    row.remove();
                }

                const statusSelect = row.querySelector('select[name^="logs["][name$="[status_id]"]');
                const logIndexMatch = statusSelect?.name.match(/^logs\[(\d+)\]/);
                if (logIndexMatch) removeAutomaticProcessForLog(logIndexMatch[1]);
                syncMainTimes();
            }

            if (e.target.classList.contains('removeProcessRowBtn')) {
                const row = e.target.closest('tr');
                const idField = row.querySelector('input[name*="[id]"]');
                const deleteField = row.querySelector('input[name*="[delete]"]');

                if (idField) {
                    if (deleteField) deleteField.value = 'true';
                    row.style.display = 'none';
                } else {
                    row.remove();
                }
            }
        });

        syncMainTimes();
    });
    </script>
@endsection