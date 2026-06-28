<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessAnalytics;
use App\Models\AnalyticsDaily;
use App\Models\AnalyticsMonthly;
use App\Models\Complaint;
use App\Models\Division;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class AnalyticsAdminController extends Controller
{
    public function index(Request $request)
    {
        $divisionId = $request->division_id;

        $overview = Cache::remember("admin_analytics_{$divisionId}", 600, function () use ($divisionId) {
            $q = Complaint::when($divisionId, fn($q) => $q->where('division_id', $divisionId));
            return [
                'total' => $q->count(),
                'pending' => (clone $q)->where('status', 'pending')->count(),
                'in_progress' => (clone $q)->whereIn('status', ['assigned', 'in_progress'])->count(),
                'resolved' => (clone $q)->where('status', 'resolved')->count(),
                'this_month' => (clone $q)->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count(),
                'avg_resolution' => round(
                    Complaint::whereNotNull('resolved_at')
                        ->when($divisionId, fn($q) => $q->where('division_id', $divisionId))
                        ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, created_at, resolved_at)) as avg_hours')
                        ->value('avg_hours') ?? 0, 1
                ),
            ];
        });

        $dailyData = AnalyticsDaily::forDivision($divisionId)
            ->forDateRange(now()->subDays(30)->toDateString(), now()->toDateString())
            ->orderBy('date')
            ->get(['date', 'total_complaints', 'resolved', 'pending', 'resolution_rate']);

        $monthlyData = AnalyticsMonthly::when($divisionId, fn($q) => $q->where('division_id', $divisionId))
            ->orderBy('year')->orderBy('month')
            ->take(12)
            ->get(['year', 'month', 'total_complaints', 'resolved', 'resolution_rate', 'avg_rating']);

        $divisions = Division::active()->get();

        $monthlyLabels = $monthlyData->map(
            fn($m) => date('M Y', mktime(0, 0, 0, $m->month, 1, $m->year))
        );

        return view('admin.analytics.index', compact('overview', 'dailyData', 'monthlyData', 'monthlyLabels', 'divisions', 'divisionId'));
    }

    public function processNow(Request $request)
    {
        ProcessAnalytics::dispatch('daily');
        ProcessAnalytics::dispatch('weekly');
        ProcessAnalytics::dispatch('monthly');
        return back()->with('success', 'Analytics processing jobs dispatched');
    }
}
