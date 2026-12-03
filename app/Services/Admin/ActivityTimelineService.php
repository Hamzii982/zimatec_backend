<?php

namespace App\Services\Admin;

use App\Models\TimeLog;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class ActivityTimelineService
{
    private const USER_ACTIVITY_STATUSES = ['Rustzeit', 'Mit Aufsicht'];

    private const MACHINE_ACTIVITY_STATUSES = ['Mit Aufsicht', 'Ohne Aufsicht'];

    public function getActivityData(Carbon $startDate, Carbon $endDate): array
    {
        $start = $startDate->copy()->startOfDay();
        $end = $endDate->copy()->endOfDay();
        $logs = $this->getLogs($start, $end);

        return [
            'machineActivity' => $this->aggregateActivity($logs, 'machine', self::MACHINE_ACTIVITY_STATUSES, $start, $end),
            'userActivity' => $this->aggregateActivity($logs, 'user', self::USER_ACTIVITY_STATUSES, $start, $end),
            'detailedActivity' => $this->getDetailedActivity($logs),
            'startDate' => $start->format('Y-m-d'),
            'endDate' => $end->format('Y-m-d'),
        ];
    }

    public function getDashboardSummary(Carbon $startDate, Carbon $endDate): array
    {
        $start = $startDate->copy()->startOfDay();
        $end = $endDate->copy()->endOfDay();
        $logs = $this->getLogs($start, $end);

        return [
            'mostActiveMachine' => $this->getMostActiveOwner($logs, 'machine', self::MACHINE_ACTIVITY_STATUSES),
            'mostActiveUser' => $this->getMostActiveOwner($logs, 'user', self::USER_ACTIVITY_STATUSES),
            'activityHeatmap' => $this->getMachineActivityHeatmap($logs, $end),
        ];
    }

    public function getDailyWorkSummary(Carbon $date): array
    {
        $start = $date->copy()->startOfDay();
        $end = $date->copy()->endOfDay();
        $now = Carbon::now();
        $queryEnd = $now->lt($end) ? $now : $end;

        if ($queryEnd->lte($start)) {
            return ['totalHours' => 0, 'byUser' => [], 'byProject' => []];
        }

        $logs = TimeLog::query()
            ->with([
                'status:id,name',
                'record.user:id,name',
                'record.project:id,project_name,auftragsnummer_zt,auftragsnummer_zf',
            ])
            ->where('start_time', '<', $queryEnd)
            ->where(function ($query) use ($start) {
                $query->whereNull('end_time')
                    ->orWhere('end_time', '>', $start);
            })
            ->whereHas('status', fn ($query) => $query->whereIn('name', self::USER_ACTIVITY_STATUSES))
            ->get();

        $userTotals = [];
        $projectTotals = [];
        $totalSeconds = 0;

        foreach ($logs as $log) {
            $logStart = Carbon::parse($log->start_time);
            $logEnd = $log->end_time ? Carbon::parse($log->end_time) : $queryEnd->copy();
            $periodStart = $logStart->gt($start) ? $logStart : $start->copy();
            $periodEnd = $logEnd->lt($queryEnd) ? $logEnd : $queryEnd->copy();

            if ($periodEnd->lte($periodStart)) {
                continue;
            }

            $seconds = (int) $periodStart->diffInSeconds($periodEnd);
            $totalSeconds += $seconds;

            $user = $log->record?->user;
            if ($user) {
                $userTotals[$user->id] ??= ['name' => $user->name, 'seconds' => 0];
                $userTotals[$user->id]['seconds'] += $seconds;
            }

            $project = $log->record?->project;
            if ($project) {
                $projectTotals[$project->id] ??= [
                    'name' => $project->project_name,
                    'orderNumber' => collect([
                        $project->auftragsnummer_zt,
                        $project->auftragsnummer_zf,
                    ])->filter(fn ($number) => filled($number))->implode(' / '),
                    'seconds' => 0,
                ];
                $projectTotals[$project->id]['seconds'] += $seconds;
            }
        }

        uasort($userTotals, fn ($left, $right) => $right['seconds'] <=> $left['seconds']);
        uasort($projectTotals, fn ($left, $right) => $right['seconds'] <=> $left['seconds']);

        $formatTotals = fn (array $totals) => array_map(
            fn ($item) => [
                ...$item,
                'hours' => round($item['seconds'] / 3600, 2),
            ],
            array_slice(array_values($totals), 0, 5)
        );

        return [
            'totalHours' => round($totalSeconds / 3600, 2),
            'byUser' => $formatTotals($userTotals),
            'byProject' => $formatTotals($projectTotals),
        ];
    }

    private function getLogs(Carbon $start, Carbon $end): Collection
    {
        return TimeLog::query()
            ->with([
                'status:id,name',
                'record.user:id,name',
                'record.machine:id,name',
                'record.project:id,project_name,auftragsnummer_zt,auftragsnummer_zf',
                'record.position:id,name',
            ])
            ->whereNotNull('end_time')
            ->whereBetween('start_time', [$start, $end])
            ->whereHas('status', fn ($query) => $query->whereIn('name', [
                ...self::USER_ACTIVITY_STATUSES,
                ...self::MACHINE_ACTIVITY_STATUSES,
            ]))
            ->get();
    }

    private function aggregateActivity(
        Collection $logs,
        string $ownerType,
        array $includedStatuses,
        Carbon $startDate,
        Carbon $endDate
    ): array {
        $activity = [];
        $current = $startDate->copy();
        while ($current <= $endDate) {
            $activity[$current->format('Y-m-d')] = [];
            $current->addDay();
        }

        foreach ($logs as $log) {
            if (! in_array($log->status?->name, $includedStatuses, true)) {
                continue;
            }

            $record = $log->record;
            $ownerName = $ownerType === 'machine'
                ? $record?->machine?->name
                : $record?->user?->name;

            if (! $ownerName) {
                continue;
            }

            $date = Carbon::parse($log->start_time)->format('Y-m-d');
            $activity[$date][$ownerName] = ($activity[$date][$ownerName] ?? 0)
                + $this->durationHours($log->start_time, $log->end_time);
        }

        $chartData = [];
        foreach ($activity as $date => $owners) {
            foreach ($owners as $ownerName => $hours) {
                $chartData[] = [
                    'date' => $date,
                    $ownerType => $ownerName,
                    'hours' => round($hours, 2),
                ];
            }
        }

        return [
            'byDay' => $activity,
            'chartData' => $chartData,
        ];
    }

    private function getDetailedActivity(Collection $logs): array
    {
        return $logs
            ->groupBy('time_record_id')
            ->map(function (Collection $recordLogs) {
                $record = $recordLogs->first()->record;
                if (! $record) {
                    return null;
                }

                $userDuration = $recordLogs
                    ->filter(fn ($log) => in_array($log->status?->name, self::USER_ACTIVITY_STATUSES, true))
                    ->sum(fn ($log) => $this->durationHours($log->start_time, $log->end_time));
                $machineDuration = $recordLogs
                    ->filter(fn ($log) => in_array($log->status?->name, self::MACHINE_ACTIVITY_STATUSES, true))
                    ->sum(fn ($log) => $this->durationHours($log->start_time, $log->end_time));

                return [
                    'id' => $record->id,
                    'date' => Carbon::parse($recordLogs->min('start_time'))->format('Y-m-d'),
                    'user' => $record->user?->name ?? 'N/A',
                    'machine' => $record->machine?->name ?? 'N/A',
                    'project' => $record->project?->project_name ?? 'N/A',
                    'position' => $record->position?->name ?? 'N/A',
                    'userDuration' => round($userDuration, 2),
                    'machineDuration' => round($machineDuration, 2),
                ];
            })
            ->filter()
            ->sortByDesc('date')
            ->values()
            ->toArray();
    }

    private function getMostActiveOwner(Collection $logs, string $ownerType, array $includedStatuses): ?object
    {
        $totals = [];
        foreach ($logs as $log) {
            if (! in_array($log->status?->name, $includedStatuses, true)) {
                continue;
            }

            $record = $log->record;
            $owner = $ownerType === 'machine'
                ? $record?->machine
                : $record?->user;

            if (! $owner) {
                continue;
            }

            $ownerId = $owner->getKey();
            $totals[$ownerId] ??= ['owner' => $owner, 'seconds' => 0];
            $totals[$ownerId]['seconds'] += $this->durationSeconds($log->start_time, $log->end_time);
        }

        if ($totals === []) {
            return null;
        }

        uasort($totals, fn ($left, $right) => $right['seconds'] <=> $left['seconds']);
        $topOwner = reset($totals);

        return (object) [
            $ownerType => $topOwner['owner'],
            'hours' => $topOwner['seconds'] / 3600,
        ];
    }

    private function getMachineActivityHeatmap(Collection $logs, Carbon $rangeEnd): array
    {
        $matrix = [];
        $machineNames = [];

        foreach ($logs as $log) {
            if (! in_array($log->status?->name, self::MACHINE_ACTIVITY_STATUSES, true)) {
                continue;
            }

            $machine = $log->record?->machine;
            if (! $machine) {
                continue;
            }

            $start = Carbon::parse($log->start_time);
            $end = Carbon::parse($log->end_time);
            if ($end->lte($start)) {
                continue;
            }

            if ($end->gt($rangeEnd)) {
                $end = $rangeEnd->copy();
            }

            $machineNames[$machine->id] = $machine->name;
            $matrix[$machine->id] ??= array_fill(0, 24, 0);
            $this->distributeToHourBuckets($matrix, $machine->id, $start, $end);
        }

        if ($matrix === []) {
            return ['machines' => [], 'data' => [], 'maxHours' => 0];
        }

        uasort($matrix, fn ($left, $right) => array_sum($right) <=> array_sum($left));

        $machines = [];
        $data = [];
        $maxHours = 0;
        foreach ($matrix as $machineId => $hourBuckets) {
            $machines[] = $machineNames[$machineId];
            $row = array_map(fn ($seconds) => round($seconds / 3600, 2), $hourBuckets);
            $maxHours = max($maxHours, ...$row);
            $data[] = $row;
        }

        return ['machines' => $machines, 'data' => $data, 'maxHours' => $maxHours];
    }

    private function distributeToHourBuckets(array &$matrix, int $machineId, Carbon $start, Carbon $end): void
    {
        $cursor = $start->copy();
        while ($cursor->lt($end)) {
            $hour = (int) $cursor->format('G');
            $nextHourBoundary = $cursor->copy()->minute(0)->second(0)->addHour();
            $segmentEnd = $nextHourBoundary->lt($end) ? $nextHourBoundary : $end->copy();

            $matrix[$machineId][$hour] += $cursor->diffInSeconds($segmentEnd, true);
            $cursor = $segmentEnd;
        }
    }

    private function durationHours($startTime, $endTime): float
    {
        return $this->durationSeconds($startTime, $endTime) / 3600;
    }

    private function durationSeconds($startTime, $endTime): int
    {
        if (! $startTime || ! $endTime) {
            return 0;
        }

        return (int) abs(Carbon::parse($startTime)->diffInSeconds(Carbon::parse($endTime)));
    }
}
