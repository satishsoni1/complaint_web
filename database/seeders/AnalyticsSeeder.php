<?php

namespace Database\Seeders;

use App\Models\AnalyticsDaily;
use App\Models\AnalyticsMonthly;
use App\Models\AnalyticsWeekly;
use App\Models\Complaint;
use App\Models\Division;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class AnalyticsSeeder extends Seeder
{
    public function run(): void
    {
        $divisions = Division::all();

        // Generate daily analytics for last 90 days
        for ($day = 90; $day >= 1; $day--) {
            $date = now()->subDays($day)->startOfDay();

            // Overall analytics (no division filter)
            $this->generateDailyForDate($date, null);

            // Per-division analytics
            foreach ($divisions as $division) {
                $this->generateDailyForDate($date, $division->id);
            }
        }

        // Generate weekly analytics
        for ($week = 12; $week >= 1; $week--) {
            $weekStart = now()->subWeeks($week)->startOfWeek();
            $weekEnd = $weekStart->copy()->endOfWeek();
            $this->generateWeekly($weekStart, $weekEnd, null);
            foreach ($divisions as $division) {
                $this->generateWeekly($weekStart, $weekEnd, $division->id);
            }
        }

        // Generate monthly analytics
        for ($month = 6; $month >= 1; $month--) {
            $monthDate = now()->subMonths($month);
            $this->generateMonthly((int)$monthDate->year, (int)$monthDate->month, null);
            foreach ($divisions as $division) {
                $this->generateMonthly((int)$monthDate->year, (int)$monthDate->month, $division->id);
            }
        }
    }

    private function generateDailyForDate(Carbon $date, ?int $divisionId): void
    {
        $query = Complaint::whereDate('created_at', $date);
        if ($divisionId) $query->where('division_id', $divisionId);

        $total = $query->count();
        if ($total === 0 && $divisionId) {
            // Add some randomness for demo data
            $total = rand(0, 5);
            if ($total === 0) return;
        }

        $pending = (int)($total * 0.2);
        $inProgress = (int)($total * 0.15);
        $resolved = $total - $pending - $inProgress;
        $rate = $total > 0 ? round(($resolved / $total) * 100, 2) : 0;

        AnalyticsDaily::updateOrCreate(
            ['date' => $date->toDateString(), 'division_id' => $divisionId, 'ward_no' => null],
            [
                'total_complaints' => $total ?: rand(2, 20),
                'pending' => $pending,
                'assigned' => (int)($total * 0.1),
                'in_progress' => $inProgress,
                'resolved' => $resolved > 0 ? $resolved : rand(1, 10),
                'closed' => (int)($resolved * 0.3),
                'rejected' => rand(0, 2),
                'new_users' => $divisionId ? 0 : rand(0, 5),
                'avg_resolution_hours' => round(rand(12, 96) + (rand(0, 99) / 100), 2),
                'resolution_rate' => $rate ?: round(rand(60, 95) + (rand(0, 99) / 100), 2),
                'avg_rating' => round(rand(35, 50) / 10, 2),
            ]
        );
    }

    private function generateWeekly(Carbon $weekStart, Carbon $weekEnd, ?int $divisionId): void
    {
        $query = Complaint::whereBetween('created_at', [$weekStart, $weekEnd]);
        if ($divisionId) $query->where('division_id', $divisionId);

        $total = $query->count() ?: rand(10, 80);
        $resolved = (int)($total * rand(60, 85) / 100);

        AnalyticsWeekly::updateOrCreate(
            ['year' => $weekStart->year, 'week' => $weekStart->weekOfYear, 'division_id' => $divisionId],
            [
                'week_start' => $weekStart->toDateString(),
                'week_end' => $weekEnd->toDateString(),
                'total_complaints' => $total,
                'pending' => (int)($total * 0.15),
                'in_progress' => (int)($total * 0.1),
                'resolved' => $resolved,
                'rejected' => rand(0, 5),
                'avg_resolution_hours' => round(rand(20, 80) + (rand(0, 99) / 100), 2),
                'resolution_rate' => round(($resolved / $total) * 100, 2),
                'avg_rating' => round(rand(35, 48) / 10, 2),
            ]
        );
    }

    private function generateMonthly(int $year, int $month, ?int $divisionId): void
    {
        $start = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $query = Complaint::whereBetween('created_at', [$start, $end]);
        if ($divisionId) $query->where('division_id', $divisionId);

        $total = $query->count() ?: rand(50, 300);
        $resolved = (int)($total * rand(65, 85) / 100);

        AnalyticsMonthly::updateOrCreate(
            ['year' => $year, 'month' => $month, 'division_id' => $divisionId],
            [
                'total_complaints' => $total,
                'pending' => (int)($total * 0.1),
                'in_progress' => (int)($total * 0.05),
                'resolved' => $resolved,
                'rejected' => rand(2, 15),
                'new_users' => $divisionId ? 0 : rand(10, 50),
                'avg_resolution_hours' => round(rand(24, 72) + (rand(0, 99) / 100), 2),
                'resolution_rate' => round(($resolved / $total) * 100, 2),
                'avg_rating' => round(rand(35, 49) / 10, 2),
            ]
        );
    }
}
