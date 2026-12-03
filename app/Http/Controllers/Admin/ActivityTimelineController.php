<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\ActivityTimelineService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class ActivityTimelineController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('role:admin');
    }

    /**
     * Display the activity timeline page
     */
    public function index()
    {
        $endDate = Carbon::today();
        $startDate = $endDate->copy()->subDays(9);

        return view('admin.activity-timeline.index', compact(
            'startDate',
            'endDate'
        ));
    }

    /**
     * Get activity data for machines and users (AJAX endpoint)
     */
    public function getActivityData(Request $request, ActivityTimelineService $activityTimelineService)
    {
        $validated = $request->validate([
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
        ], [
            'start_date.required' => 'Bitte wählen Sie ein Startdatum aus.',
            'start_date.date_format' => 'Das Startdatum muss im Format JJJJ-MM-TT angegeben werden.',
            'end_date.required' => 'Bitte wählen Sie ein Enddatum aus.',
            'end_date.date_format' => 'Das Enddatum muss im Format JJJJ-MM-TT angegeben werden.',
            'end_date.after_or_equal' => 'Das Enddatum darf nicht vor dem Startdatum liegen.',
        ]);

        $startDate = Carbon::createFromFormat('Y-m-d', $validated['start_date']);
        $endDate = Carbon::createFromFormat('Y-m-d', $validated['end_date']);

        return response()->json($activityTimelineService->getActivityData($startDate, $endDate));
    }
}
