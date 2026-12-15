<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TimeLog;
use App\Services\Time\MachineLogService;
use App\Services\Time\TimeChangeRequestService;
use App\Services\Time\TimeRecordService;
use App\Services\Time\WeeklyComparisonService;
use App\Services\Time\WeeklyOverviewService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TimeController extends Controller
{
    public function __construct(
        private readonly TimeRecordService $timeRecordService,
        private readonly TimeChangeRequestService $timeChangeRequestService,
        private readonly MachineLogService $machineLogService,
        private readonly WeeklyComparisonService $weeklyComparisonService,
        private readonly WeeklyOverviewService $weeklyOverviewService,
    ) {}

    public function records(Request $request)
    {
        return view('admin.time.list', $this->timeRecordService->getRecordsPageData($request));
    }

    public function dailyRecords(Request $request)
    {
        $request->validate([
            'auftragsnummer' => ['required', 'string'],
            'user_company' => ['required', 'in:ZF,ZT'],
        ]);

        return response()->json(['dailyRecords' => $this->timeRecordService->getDailyRecords($request)]);
    }

    public function dayDetails(Request $request)
    {
        $request->validate([
            'auftragsnummer' => ['required', 'string'],
            'user_company' => ['required', 'in:ZF,ZT'],
        ]);

        return response()->json(['entries' => $this->timeRecordService->getDayDetails($request)]);
    }

    public function editRecord(Request $request, $id)
    {
        return view('admin.time.record-edit', $this->timeRecordService->getEditRecordData($id));
    }

    public function updateRecord(Request $request, $id)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'project_id' => 'required|exists:projects,id',
            'position_id' => 'required|exists:positions,id',
            'machine_id' => 'required|exists:machines,id',
            'start_time' => 'required|date',
            'end_time' => 'nullable|date|after_or_equal:start_time',
        ]);

        $this->timeRecordService->updateRecord($id, $validated);

        return redirect()
            ->route('admin.time.records')
            ->with('success', 'Zeitprotokoll erfolgreich aktualisiert.');
    }

    public function thisProjectPositions(Request $request)
    {
        $positions = $this->timeRecordService->getPositionsForProject($request->input('projectId'));

        return response()->json(['positions' => $positions]);
    }

    public function deleteRecord($id)
    {
        $this->timeRecordService->deleteRecord($id);

        return back()->with('success', 'Machine status erfolgreich gelöscht.');
    }

    public function changeTimeLogs($id)
    {
        $record = $this->timeRecordService->getRecordWithLogs($id);

        return view('admin.time.change-logs', compact('record'));
    }

    public function storeAndApproveLogs(Request $request, $id)
    {
        $validated = $request->validate([
            'logs' => 'required|array',
            'logs.*.id' => ['nullable', 'integer', Rule::exists('time_logs', 'id')->where('time_record_id', $id)],
            'logs.*.status_id' => 'required|exists:machine_statuses,id',
            'logs.*.start_time' => 'required|date',
            'logs.*.end_time' => 'nullable|date',
            'logs.*.delete' => 'nullable|in:true,false',
            'processes' => 'nullable|array',
            'processes.*.id' => ['nullable', 'integer', Rule::exists('processes', 'id')->where('time_record_id', $id)],
            'processes.*.name' => 'required_with:processes|string|max:255',
            'processes.*.start_time' => 'required_with:processes|date',
            'processes.*.end_time' => 'nullable|date',
            'processes.*.delete' => 'nullable|in:true,false',
            'reason' => 'nullable|string|max:1000',
            'record_start_time' => 'nullable|date',
            'record_end_time' => 'nullable|date|after_or_equal:record_start_time',
        ]);

        $this->timeChangeRequestService->storeAndApply(
            $id,
            auth()->id(),
            $validated['logs'],
            $validated['reason'] ?? null,
            $validated['record_start_time'] ?? null,
            $validated['record_end_time'] ?? null,
            $validated['processes'] ?? [],
        );

        return redirect()->back()->with('success', 'Änderungen erfolgreich angewendet und protokolliert.');
    }

    public function show($id)
    {
        return view('admin.time.show', $this->timeRecordService->getShowData($id));
    }

    public function end($id)
    {
        $this->timeRecordService->endRecord($id);

        return redirect()->route('admin.time.records')->with('success', 'Session erfolgreich beendet.');
    }

    public function switch(Request $request, TimeLog $log)
    {
        $request->validate([
            'status_id' => 'required|exists:machine_statuses,id',
        ]);

        $timeRecordId = $this->timeRecordService->switchStatus($log, $request->status_id);

        // Redirect back to the same record page
        return redirect()->route('admin.time.show', $timeRecordId)
            ->with('success', 'Status erfolgreich gewechselt.');
    }

    public function compare(Request $request)
    {
        return view('admin.time.compare', $this->weeklyComparisonService->build($request));
    }

    public function machineLogs(Request $request)
    {
        return view('admin.time.logs', $this->machineLogService->getWeeklyLogs($request));
    }

    public function machineLogsOld(Request $request)
    {
        return view('admin.time.logs_old', $this->machineLogService->getLegacyLogs($request));
    }

    public function parseLog()
    {
        return response()->json($this->machineLogService->parseLog());
    }

    public function change(Request $request)
    {
        return view('admin.time.change', $this->timeChangeRequestService->getChangeRequestsData());
    }

    public function acceptChange($id)
    {
        $this->timeChangeRequestService->accept($id, auth()->id());

        return redirect()->back()->with('success', 'Änderungsantrag erfolgreich übernommen.');
    }

    public function rejectChange($id)
    {
        $this->timeChangeRequestService->reject($id, auth()->id());

        return redirect()->back()->with('error', 'Änderungsantrag abgelehnt.');
    }

    public function weeklyOverview(Request $request)
    {
        return view('admin.time.weekly-overview', $this->weeklyOverviewService->build($request));
    }
}
