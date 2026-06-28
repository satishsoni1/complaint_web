<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AnalyticsDaily;
use App\Models\AnalyticsMonthly;
use App\Models\AnalyticsWeekly;
use App\Models\Complaint;
use App\Models\Division;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $isCitizen = $user->role?->name === 'citizen' || !$user->role;

        // Citizens see only their own complaint stats — no caching needed (personal)
        if ($isCitizen) {
            return $this->citizenDashboard($user);
        }

        $divisionId = $request->division_id;
        $cacheKey = "analytics_dashboard_{$divisionId}_" . date('Y-m-d-H');

        $data = Cache::remember($cacheKey, 3600, function () use ($divisionId) {
            $query = Complaint::query();
            if ($divisionId) $query->where('division_id', $divisionId);

            $today = Complaint::whereDate('created_at', today());
            if ($divisionId) $today->where('division_id', $divisionId);

            $total = $query->count();
            $pending = (clone $query)->where('status', 'pending')->count();
            $inProgress = (clone $query)->whereIn('status', ['assigned', 'in_progress'])->count();
            $resolved = (clone $query)->where('status', 'resolved')->count();

            $thisMonth = Complaint::whereMonth('created_at', now()->month)->whereYear('created_at', now()->year);
            if ($divisionId) $thisMonth->where('division_id', $divisionId);

            $lastMonth = Complaint::whereMonth('created_at', now()->subMonth()->month)->whereYear('created_at', now()->subMonth()->year);
            if ($divisionId) $lastMonth->where('division_id', $divisionId);

            $thisMonthTotal = $thisMonth->count();
            $lastMonthTotal = $lastMonth->count();
            $growth = $lastMonthTotal > 0 ? round((($thisMonthTotal - $lastMonthTotal) / $lastMonthTotal) * 100, 1) : 0;

            // Avg resolution time
            $avgResolution = Complaint::whereNotNull('resolved_at')
                ->when($divisionId, fn($q) => $q->where('division_id', $divisionId))
                ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, created_at, resolved_at)) as avg_hours')
                ->value('avg_hours');

            return [
                'overview' => [
                    'total' => $total,
                    'pending' => $pending,
                    'in_progress' => $inProgress,
                    'resolved' => $resolved,
                    'resolution_rate' => $total > 0 ? round(($resolved / $total) * 100, 1) : 0,
                    'avg_resolution_hours' => round($avgResolution ?? 0, 1),
                    'this_month' => $thisMonthTotal,
                    'last_month' => $lastMonthTotal,
                    'growth_percent' => $growth,
                    'today' => $today->count(),
                ],
                'by_division' => $this->getByDivision(),
                'by_status' => $this->getByStatus($divisionId),
                'trend_7_days' => $this->getTrend7Days($divisionId),
                'top_categories' => $this->getTopCategories($divisionId),
                'by_ward' => $this->getByWard($divisionId),
            ];
        });

        return response()->json(['success' => true, 'data' => $data]);
    }

    private function citizenDashboard($user): JsonResponse
    {
        $q = Complaint::where('user_id', $user->id);
        $total    = $q->count();
        $pending  = (clone $q)->where('status', 'pending')->count();
        $inProg   = (clone $q)->whereIn('status', ['assigned', 'in_progress'])->count();
        $resolved = (clone $q)->where('status', 'resolved')->count();
        $today    = (clone $q)->whereDate('created_at', today())->count();
        $thisMonth = (clone $q)->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count();
        $lastMonth = (clone $q)->whereMonth('created_at', now()->subMonth()->month)->whereYear('created_at', now()->subMonth()->year)->count();
        $growth = $lastMonth > 0 ? round((($thisMonth - $lastMonth) / $lastMonth) * 100, 1) : 0;

        $trend = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $trend[] = [
                'date'     => $date->format('Y-m-d'),
                'day'      => $date->format('D'),
                'total'    => (clone $q)->whereDate('created_at', $date)->count(),
                'resolved' => (clone $q)->whereDate('created_at', $date)->where('status', 'resolved')->count(),
            ];
        }

        $byStatus = (clone $q)->selectRaw('status, COUNT(*) as count')->groupBy('status')
            ->pluck('count', 'status')->toArray();

        return response()->json(['success' => true, 'data' => [
            'overview' => [
                'total' => $total, 'pending' => $pending, 'in_progress' => $inProg,
                'resolved' => $resolved, 'rejected' => $byStatus['rejected'] ?? 0,
                'resolution_rate' => $total > 0 ? round(($resolved / $total) * 100, 1) : 0,
                'avg_resolution_hours' => 0, 'this_month' => $thisMonth,
                'last_month' => $lastMonth, 'growth_percent' => $growth, 'today' => $today,
            ],
            'by_division'    => [],
            'by_status'      => empty($byStatus) ? (object)[] : $byStatus,
            'trend_7_days'   => $trend,
            'top_categories' => [],
            'by_ward'        => (object)[],
        ]]);
    }

    public function daily(Request $request): JsonResponse
    {
        $request->validate([
            'date_from' => 'sometimes|date',
            'date_to'   => 'sometimes|date|after_or_equal:date_from',
            'division_id' => 'sometimes|exists:divisions,id',
        ]);

        $user = $request->user();
        $isCitizen = $user->role?->name === 'citizen' || !$user->role;

        $from = $request->date_from ?? now()->subDays(30)->toDateString();
        $to   = $request->date_to   ?? now()->toDateString();

        if ($isCitizen) {
            $start = now()->parse($from);
            $end   = now()->parse($to);
            $days  = (int) $start->diffInDays($end) + 1;
            $data  = collect();
            for ($i = 0; $i < $days; $i++) {
                $d = $start->copy()->addDays($i)->format('Y-m-d');
                $q = Complaint::where('user_id', $user->id)->whereDate('created_at', $d);
                $total    = $q->count();
                $resolved = (clone $q)->where('status', 'resolved')->count();
                $data->push([
                    'date'     => $d,
                    'total'    => $total,
                    'pending'  => (clone $q)->where('status', 'pending')->count(),
                    'in_progress' => (clone $q)->whereIn('status', ['assigned', 'in_progress'])->count(),
                    'resolved' => $resolved,
                    'resolution_rate'      => $total > 0 ? round($resolved / $total * 100, 1) : 0,
                    'avg_resolution_hours' => 0,
                    'avg_rating'           => null,
                ]);
            }
            return response()->json(['success' => true, 'data' => $data->values()]);
        }

        $data = AnalyticsDaily::forDateRange($from, $to)
            ->forDivision($request->division_id)
            ->orderBy('date')
            ->get()->map(fn($a) => [
                'date'     => $a->date->format('Y-m-d'),
                'total'    => $a->total_complaints,
                'pending'  => $a->pending,
                'in_progress' => $a->in_progress,
                'resolved' => $a->resolved,
                'resolution_rate'      => $a->resolution_rate,
                'avg_resolution_hours' => $a->avg_resolution_hours,
                'avg_rating'           => $a->avg_rating,
            ]);

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function weekly(Request $request): JsonResponse
    {
        $weeks = AnalyticsWeekly::when($request->division_id, fn($q) => $q->where('division_id', $request->division_id))
            ->orderBy('year', 'desc')
            ->orderBy('week', 'desc')
            ->take($request->get('weeks', 12))
            ->get()
            ->map(fn($w) => [
                'week' => $w->week,
                'year' => $w->year,
                'week_start' => $w->week_start->format('Y-m-d'),
                'week_end' => $w->week_end->format('Y-m-d'),
                'total' => $w->total_complaints,
                'resolved' => $w->resolved,
                'resolution_rate' => $w->resolution_rate,
                'avg_resolution_hours' => $w->avg_resolution_hours,
            ])->reverse()->values();

        return response()->json(['success' => true, 'data' => $weeks]);
    }

    public function monthly(Request $request): JsonResponse
    {
        $user = $request->user();
        $isCitizen = $user->role?->name === 'citizen' || !$user->role;
        $count = (int) $request->get('months', 12);

        if ($isCitizen) {
            $data = collect();
            for ($i = $count - 1; $i >= 0; $i--) {
                $d = now()->subMonths($i);
                $q = Complaint::where('user_id', $user->id)
                    ->whereYear('created_at', $d->year)
                    ->whereMonth('created_at', $d->month);
                $total    = $q->count();
                $resolved = (clone $q)->where('status', 'resolved')->count();
                $data->push([
                    'year'       => (int) $d->year,
                    'month'      => (int) $d->month,
                    'month_name' => $d->format('F'),
                    'total'      => $total,
                    'resolved'   => $resolved,
                    'new_users'  => 0,
                    'resolution_rate'      => $total > 0 ? round($resolved / $total * 100, 1) : 0,
                    'avg_resolution_hours' => 0,
                    'avg_rating'           => null,
                    'daily_breakdown'      => null,
                ]);
            }
            return response()->json(['success' => true, 'data' => $data->values()]);
        }

        $months = AnalyticsMonthly::when($request->division_id, fn($q) => $q->where('division_id', $request->division_id))
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc')
            ->take($count)
            ->get()
            ->map(fn($m) => [
                'year'       => $m->year,
                'month'      => $m->month,
                'month_name' => date('F', mktime(0, 0, 0, $m->month, 1)),
                'total'      => $m->total_complaints,
                'resolved'   => $m->resolved,
                'new_users'  => $m->new_users,
                'resolution_rate'      => $m->resolution_rate,
                'avg_resolution_hours' => $m->avg_resolution_hours,
                'avg_rating'           => $m->avg_rating,
                'daily_breakdown'      => $m->daily_breakdown,
            ])->reverse()->values();

        return response()->json(['success' => true, 'data' => $months]);
    }

    private function getByDivision(): array
    {
        return Division::active()
            ->withCount([
                'complaints',
                'complaints as pending_count' => fn($q) => $q->where('status', 'pending'),
                'complaints as resolved_count' => fn($q) => $q->where('status', 'resolved'),
            ])
            ->get()
            ->map(fn($d) => [
                'id' => $d->id,
                'name' => $d->name,
                'name_mr' => $d->name_mr,
                'color' => $d->color,
                'total' => $d->complaints_count,
                'pending' => $d->pending_count,
                'resolved' => $d->resolved_count,
            ])->toArray();
    }

    private function getByStatus(?int $divisionId): array
    {
        $query = Complaint::selectRaw('status, COUNT(*) as count')
            ->when($divisionId, fn($q) => $q->where('division_id', $divisionId))
            ->groupBy('status');

        return $query->pluck('count', 'status')->toArray();
    }

    private function getTrend7Days(?int $divisionId): array
    {
        $data = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $query = Complaint::whereDate('created_at', $date);
            if ($divisionId) $query->where('division_id', $divisionId);

            $data[] = [
                'date' => $date->format('Y-m-d'),
                'day' => $date->format('D'),
                'total' => $query->count(),
                'resolved' => (clone $query)->where('status', 'resolved')->count(),
            ];
        }
        return $data;
    }

    private function getTopCategories(?int $divisionId): array
    {
        return Complaint::select('category_id', DB::raw('COUNT(*) as count'))
            ->with('category:id,name,name_mr')
            ->when($divisionId, fn($q) => $q->where('division_id', $divisionId))
            ->groupBy('category_id')
            ->orderByDesc('count')
            ->take(5)
            ->get()
            ->map(fn($c) => [
                'category_id' => $c->category_id,
                'name' => $c->category?->name,
                'name_mr' => $c->category?->name_mr,
                'count' => $c->count,
            ])->toArray();
    }

    private function getByWard(?int $divisionId): array
    {
        return Complaint::select('ward_no', DB::raw('COUNT(*) as count'))
            ->when($divisionId, fn($q) => $q->where('division_id', $divisionId))
            ->whereNotNull('ward_no')
            ->groupBy('ward_no')
            ->orderByDesc('count')
            ->take(10)
            ->pluck('count', 'ward_no')
            ->toArray();
    }
}
