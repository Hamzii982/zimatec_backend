<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminSearchRequest;
use App\Models\Lager;
use App\Models\Material;
use App\Models\Notification;
use App\Models\Project;
use App\Models\ProjectStatus;
use App\Models\TimeChangeRequest;
use App\Models\User;
use App\Services\Admin\ActivityTimelineService;
use App\Services\Admin\GlobalSearchService;
use Carbon\Carbon;

class HomeController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(ActivityTimelineService $activityTimelineService)
    {
        // --- Summary counts ---
        $projectsCount = Project::count();
        $usersCount = User::count();

        $hour = Carbon::now()->hour;
        switch (time()) {
            case time() >= strtotime('05:00') && time() < strtotime('12:00'):
                $greeting = 'Guten Morgen';
                break;
            case time() >= strtotime('12:00') && time() < strtotime('18:00'):
                $greeting = 'Guten Tag';
                break;
            case time() >= strtotime('18:00') && time() < strtotime('22:00'):
                $greeting = 'Guten Abend';
                break;
            default:
                $greeting = 'Willkommen zurück';
        }

        // --- Recent Projects (last 5) ---
        $recentProjects = Project::with('status')
            ->orderBy('start_time', 'desc')
            ->take(5)
            ->get();

        // --- Activity Summary (last 10 days) ---
        $endDate = Carbon::today();
        $startDate = $endDate->copy()->subDays(9);

        $activitySummary = $activityTimelineService->getDashboardSummary($startDate, $endDate);
        $mostActiveMachine = $activitySummary['mostActiveMachine'];
        $mostActiveUser = $activitySummary['mostActiveUser'];
        $activityHeatmap = $activitySummary['activityHeatmap'];
        $dailyWorkSummary = $activityTimelineService->getDailyWorkSummary(Carbon::today());

        // --- Lagers / Materials summary ---
        $lagersCount = Lager::count();
        $materialsCount = Material::where('is_werkzeug', false)->count();
        $werkzeugeCount = Material::where('is_werkzeug', true)->count();

        $lowStockMaterials = Material::lowStock()
            ->orderByRaw('(quantity + COALESCE(on_hold_quantity, 0) + COALESCE(order_quantity, 0))')
            ->take(2)
            ->get();

        $lowStockCount = Material::lowStock()->count();

        // --- Pending Time Change Requests ---
        $pendingTimeChangeRequestsCount = TimeChangeRequest::whereNull('status')->count();
        $pendingTimeChangeRequests = TimeChangeRequest::with('requestedBy')
            ->whereNull('status')
            ->latest()
            ->take(5)
            ->get();

        // --- Project Status Distribution ---
        $projectStatusDistribution = ProjectStatus::withCount('projects')->get();

        // --- Overdue / At-Risk Projects ---
        $now = Carbon::now();
        $atRiskProjectsQuery = Project::query()
            ->whereNotNull('end_time')
            ->whereHas('status', fn ($q) => $q->where('name', '!=', 'Abgeschlossen'))
            ->where('end_time', '<=', $now->copy()->addDays(7));
        $atRiskProjectCount = (clone $atRiskProjectsQuery)->count();
        $overdueAndAtRiskProjects = (clone $atRiskProjectsQuery)
            ->with('status')
            ->orderBy('end_time', 'asc')
            ->take(8)
            ->get();

        // --- Upcoming Deadlines (8 to 30 days, excluding at-risk projects) ---
        $upcomingDeadlines = Project::with('status')
            ->whereNotNull('end_time')
            ->whereHas('status', fn ($q) => $q->where('name', '!=', 'Abgeschlossen'))
            ->where('end_time', '>', $now->copy()->addDays(7))
            ->where('end_time', '<=', $now->copy()->addDays(30))
            ->orderBy('end_time', 'asc')
            ->take(8)
            ->get();

        return view('admin.home.index', compact(
            'projectsCount', 'usersCount', 'recentProjects', 'greeting',
            'mostActiveMachine', 'mostActiveUser', 'lagersCount', 'materialsCount', 'werkzeugeCount',
            'lowStockMaterials', 'lowStockCount',
            'activityHeatmap', 'dailyWorkSummary', 'pendingTimeChangeRequestsCount', 'pendingTimeChangeRequests',
            'projectStatusDistribution', 'overdueAndAtRiskProjects', 'atRiskProjectCount', 'upcomingDeadlines'
        ));
    }

    public function markRead($id)
    {
        $notification = Notification::findOrFail($id);
        $notification->is_read = true;
        $notification->save();

        return response()->json(['success' => true]);
    }

    public function deleteNotification($id)
    {
        $notification = Notification::findOrFail($id);
        $notification->delete();

        return response()->json([
            'success' => true,
        ]);
    }

    public function search(AdminSearchRequest $request, GlobalSearchService $searchService)
    {
        return view('admin.home.search', $searchService->search($request->validated(), $request->user()));
    }

    public function suggestions(AdminSearchRequest $request, GlobalSearchService $searchService)
    {
        $results = $searchService->search($request->validated(), $request->user(), true);

        return response()->json([
            'query' => $results['query'],
            'scope' => $results['activeType'],
            'counts' => $results['counts'],
            'results' => $results['results'],
        ]);
    }
}
