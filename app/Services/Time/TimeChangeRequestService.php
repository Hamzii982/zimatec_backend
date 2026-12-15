<?php

namespace App\Services\Time;

use App\Models\Process;
use App\Models\TimeChangeRequest;
use App\Models\TimeLog;
use App\Models\TimeRecord;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TimeChangeRequestService
{
    public function getChangeRequestsData(): array
    {
        $pendingRequests = TimeChangeRequest::with([
            'timeRecord.project',
            'timeRecord.machine',
            'timeRecord.position',
            'timeRecord.logs.status',
            'timeRecord.processes',
            'requestedBy',
        ])->whereNull('status')->latest()->get();

        $processedRequests = TimeChangeRequest::with([
            'timeRecord.project',
            'timeRecord.machine',
            'timeRecord.position',
            'timeRecord.logs.status',
            'timeRecord.processes',
            'requestedBy',
            'approvedBy',
        ])->whereNotNull('status')->latest()->get();

        return compact('pendingRequests', 'processedRequests');
    }

    /**
     * Creates a change request that is immediately marked "accepted" and
     * applies its log payload straight away — the admin "direct edit"
     * flow, as opposed to the request/approve flow below.
     */
    public function storeAndApply(
        int $timeRecordId,
        int $adminId,
        array $logs,
        ?string $reason,
        ?string $recordStartTime,
        ?string $recordEndTime,
        array $processes = [],
    ): void {
        DB::transaction(function () use (
            $timeRecordId,
            $adminId,
            $logs,
            $reason,
            $recordStartTime,
            $recordEndTime,
            $processes,
        ): void {
            $record = TimeRecord::findOrFail($timeRecordId);

            TimeChangeRequest::create([
                'time_record_id' => $timeRecordId,
                'requested_by' => $adminId,
                'reason' => $reason ?? 'Direct admin change',
                'payload' => json_encode([
                    'logs' => $logs,
                    'processes' => $processes,
                ]),
                'status' => 'accepted',
                'approved_by' => $adminId,
                'approved_at' => now(),
                'record_start_time' => $recordStartTime,
                'record_end_time' => $recordEndTime,
            ]);

            $this->applyLogs($timeRecordId, $logs);
            $this->applyProcesses($record, $processes);

            if ($recordStartTime !== null || $recordEndTime !== null) {
                $record->update([
                    'start_time' => $recordStartTime ?? $record->start_time,
                    'end_time' => $recordEndTime,
                ]);
            }
        });
    }

    public function accept(int $id, int $adminId): void
    {
        $changeRequest = TimeChangeRequest::findOrFail($id);
        $payload = json_decode($changeRequest->payload, true) ?? [];

        // Backward compatibility: requests created before "processes" existed
        // stored payload as a flat array of logs, with no 'logs'/'processes' keys.
        $isLegacyFormat = ! \array_key_exists('logs', $payload) && ! \array_key_exists('processes', $payload);
        $logsData = $isLegacyFormat ? $payload : ($payload['logs'] ?? []);
        $processesData = $isLegacyFormat ? [] : ($payload['processes'] ?? []);

        $this->applyLogs($changeRequest->time_record_id, $logsData);

        $timeRecord = $changeRequest->timeRecord;
        if ($timeRecord) {
            $this->applyProcesses($timeRecord, $processesData);
        }

        if (! empty($changeRequest->record_start_time) || ! empty($changeRequest->record_end_time)) {
            $record = TimeRecord::find($changeRequest->time_record_id);
            if ($record) {
                $record->update([
                    'start_time' => $changeRequest->record_start_time ?: $record->start_time,
                    'end_time' => $changeRequest->record_end_time ?: $record->end_time,
                ]);
            }
        }

        $changeRequest->update([
            'status' => 'accepted',
            'approved_by' => $adminId,
            'approved_at' => now(),
        ]);
    }

    private function applyLogs(int $timeRecordId, array $logsData): void
    {
        foreach ($logsData as $logData) {
            if (! empty($logData['id'])) {
                $log = TimeLog::where('time_record_id', $timeRecordId)->find($logData['id']);
                if (! $log) {
                    continue;
                }

                if (! empty($logData['delete']) && $logData['delete'] === 'true') {
                    $log->delete();

                    continue;
                }

                $log->update([
                    'start_time' => $logData['start_time'] ?? $log->start_time,
                    'end_time' => \array_key_exists('end_time', $logData) ? $logData['end_time'] : $log->end_time,
                    'machine_status_id' => $logData['status_id'] ?? $log->machine_status_id,
                ]);

                continue;
            }

            TimeLog::create([
                'time_record_id' => $timeRecordId,
                'start_time' => $logData['start_time'] ?? null,
                'end_time' => $logData['end_time'] ?? null,
                'machine_status_id' => $logData['status_id'] ?? null,
            ]);
        }
    }

    private function applyProcesses(TimeRecord $timeRecord, array $processesData): void
    {
        foreach ($processesData as $processData) {
            if (! empty($processData['id'])) {
                $process = Process::where('time_record_id', $timeRecord->id)->find($processData['id']);
                if (! $process) {
                    continue;
                }

                if (! empty($processData['delete']) && $processData['delete'] === 'true') {
                    $process->delete();

                    continue;
                }

                $startTime = $processData['start_time'] ?? $process->start_time;
                $endTime = $processData['end_time'] ?? null;
                $seconds = $endTime
                    ? Carbon::parse($startTime)->diffInSeconds(Carbon::parse($endTime))
                    : $process->total_seconds;

                $process->update([
                    'name' => $processData['name'] ?? $process->name,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'total_seconds' => $seconds,
                ]);

                continue;
            }

            $startTime = $processData['start_time'] ?? null;
            $endTime = $processData['end_time'] ?? null;
            $seconds = ($startTime && $endTime)
                ? Carbon::parse($startTime)->diffInSeconds(Carbon::parse($endTime))
                : 0;

            Process::create([
                'project_id' => $timeRecord->project_id,
                'position_id' => $timeRecord->position_id,
                'procedure_id' => null,
                'bauteil_id' => null,
                'machine_id' => $timeRecord->machine_id,
                'time_record_id' => $timeRecord->id,
                'name' => $processData['name'] ?? null,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'total_seconds' => $seconds,
                'source_file' => null,
            ]);
        }
    }

    public function reject(int $id, int $adminId): void
    {
        $changeRequest = TimeChangeRequest::findOrFail($id);
        $changeRequest->update([
            'status' => 'rejected',
            'approved_by' => $adminId,
            'approved_at' => now(),
        ]);
    }
}
