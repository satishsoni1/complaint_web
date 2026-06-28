<?php

namespace App\Services;

use App\Models\AnalyticsDaily;
use App\Models\AnalyticsMonthly;
use App\Models\AnalyticsWeekly;
use App\Models\Complaint;
use App\Models\Division;
use App\Models\User;
use Illuminate\Support\Carbon;

class AnalyticsService
{
    public function processDaily(?Carbon $date = null): void
    {
        $date = $date ?? now()->subDay()->startOfDay();
        $divisions = Division::all();

        // Overall
        $this->processForDate($date, null);

        // Per division
        foreach ($divisions as $division) {
            $this->processForDate($date, $division->id);
        }
    }

    public function processWeekly(?Carbon $weekStart = null): void
    {
        $weekStart = $weekStart ?? now()->subWeek()->startOfWeek();
        $weekEnd = $weekStart->copy()->endOfWeek();
        $divisions = Division::all();

        $this->processWeekForRange($weekStart, $weekEnd, null);
        foreach ($divisions as $division) {
            $this->processWeekForRange($weekStart, $weekEnd, $division->id);
        }
    }

    public function processMonthly(?int $year = null, ?int $month = null): void
    {
        $date = $year && $month ? Carbon::createFromDate($year, $month, 1) : now()->subMonth();
        $divisions = Division::all();

        $this->processMonthForDate($date, null);
        foreach ($divisions as $division) {
            $this->processMonthForDate($date, $division->id);
        }
    }

    private function processForDate(Carbon $date, ?int $divisionId): void
    {
        $complaints = Complaint::whereDate('created_at', $date)
            ->when($divisionId, fn($q) => $q->where('division_id', $divisionId));

        $total = $complaints->count();
        $resolved = (clone $complaints)->where('status', 'resolved')->count();

        $avgResolutionHours = Complaint::whereDate('created_at', $date)
            ->whereNotNull('resolved_at')
            ->when($divisionId, fn($q) => $q->where('division_id', $divisionId))
            ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, created_at, resolved_at)) as avg_hours')
            ->value('avg_hours') ?? 0;

        $avgRating = (clone $complaints)->whereNotNull('rating')->avg('rating') ?? 0;

        $newUsers = $divisionId ? 0 : User::whereDate('created_at', $date)->count();

        AnalyticsDaily::updateOrCreate(
            ['date' => $date->toDateString(), 'division_id' => $divisionId, 'ward_no' => null],
            [
                'total_complaints' => $total,
                'pending' => (clone $complaints)->where('status', 'pending')->count(),
                'assigned' => (clone $complaints)->where('status', 'assigned')->count(),
                'in_progress' => (clone $complaints)->where('status', 'in_progress')->count(),
                'resolved' => $resolved,
                'closed' => (clone $complaints)->where('status', 'closed')->count(),
                'rejected' => (clone $complaints)->where('status', 'rejected')->count(),
                'new_users' => $newUsers,
                'avg_resolution_hours' => round($avgResolutionHours, 2),
                'resolution_rate' => $total > 0 ? round(($resolved / $total) * 100, 2) : 0,
                'avg_rating' => round($avgRating, 2),
            ]
        );
    }

    private function processWeekForRange(Carbon $weekStart, Carbon $weekEnd, ?int $divisionId): void
    {
        $complaints = Complaint::whereBetween('created_at', [$weekStart, $weekEnd])
            ->when($divisionId, fn($q) => $q->where('division_id', $divisionId));

        $total = $complaints->count();
        $resolved = (clone $complaints)->where('status', 'resolved')->count();

        AnalyticsWeekly::updateOrCreate(
            ['year' => $weekStart->year, 'week' => $weekStart->weekOfYear, 'division_id' => $divisionId],
            [
                'week_start' => $weekStart->toDateString(),
                'week_end' => $weekEnd->toDateString(),
                'total_complaints' => $total,
                'pending' => (clone $complaints)->where('status', 'pending')->count(),
                'in_progress' => (clone $complaints)->whereIn('status', ['assigned', 'in_progress'])->count(),
                'resolved' => $resolved,
                'rejected' => (clone $complaints)->where('status', 'rejected')->count(),
                'avg_resolution_hours' => round(
                    Complaint::whereBetween('created_at', [$weekStart, $weekEnd])
                        ->whereNotNull('resolved_at')
                        ->when($divisionId, fn($q) => $q->where('division_id', $divisionId))
                        ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, created_at, resolved_at)) as avg_hours')
                        ->value('avg_hours') ?? 0, 2
                ),
                'resolution_rate' => $total > 0 ? round(($resolved / $total) * 100, 2) : 0,
                'avg_rating' => round((clone $complaints)->whereNotNull('rating')->avg('rating') ?? 0, 2),
            ]
        );
    }

    private function processMonthForDate(Carbon $date, ?int $divisionId): void
    {
        $start = $date->copy()->startOfMonth();
        $end = $date->copy()->endOfMonth();

        $complaints = Complaint::whereBetween('created_at', [$start, $end])
            ->when($divisionId, fn($q) => $q->where('division_id', $divisionId));

        $total = $complaints->count();
        $resolved = (clone $complaints)->where('status', 'resolved')->count();

        // Daily breakdown for sparkline
        $dailyBreakdown = [];
        for ($day = 1; $day <= $end->day; $day++) {
            $dayDate = $date->copy()->setDay($day);
            $dailyBreakdown[$day] = Complaint::whereDate('created_at', $dayDate)
                ->when($divisionId, fn($q) => $q->where('division_id', $divisionId))
                ->count();
        }

        AnalyticsMonthly::updateOrCreate(
            ['year' => $date->year, 'month' => $date->month, 'division_id' => $divisionId],
            [
                'total_complaints' => $total,
                'pending' => (clone $complaints)->where('status', 'pending')->count(),
                'in_progress' => (clone $complaints)->whereIn('status', ['assigned', 'in_progress'])->count(),
                'resolved' => $resolved,
                'rejected' => (clone $complaints)->where('status', 'rejected')->count(),
                'new_users' => $divisionId ? 0 : User::whereBetween('created_at', [$start, $end])->count(),
                'avg_resolution_hours' => round(
                    Complaint::whereBetween('created_at', [$start, $end])
                        ->whereNotNull('resolved_at')
                        ->when($divisionId, fn($q) => $q->where('division_id', $divisionId))
                        ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, created_at, resolved_at)) as avg_hours')
                        ->value('avg_hours') ?? 0, 2
                ),
                'resolution_rate' => $total > 0 ? round(($resolved / $total) * 100, 2) : 0,
                'avg_rating' => round((clone $complaints)->whereNotNull('rating')->avg('rating') ?? 0, 2),
                'daily_breakdown' => $dailyBreakdown,
            ]
        );
    }
}
