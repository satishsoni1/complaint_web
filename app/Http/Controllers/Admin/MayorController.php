<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Report;

class MayorController extends Controller
{
    public function dashboard()
    {
        $overview = [
            'total' => Complaint::count(),
            'pending' => Complaint::where('status', 'pending')->count(),
            'in_progress' => Complaint::whereIn('status', ['assigned', 'in_progress'])->count(),
            'resolved' => Complaint::where('status', 'resolved')->count(),
            'closed' => Complaint::where('status', 'closed')->count(),
            'avg_rating' => round(Complaint::whereNotNull('rating')->avg('rating') ?? 0, 2),
        ];

        $divisions = Division::active()->withCount('complaints')->get();

        return view('admin.mayor.dashboard', compact('overview', 'divisions'));
    }

    public function departmentPerformance()
    {
        $divisions = Division::active()->get()->map(function ($d) {
            $q = Complaint::where('division_id', $d->id);

            return [
                'name' => $d->name,
                'total' => (clone $q)->count(),
                'resolved' => (clone $q)->where('status', 'resolved')->count(),
                'avg_resolution' => round(
                    (clone $q)->whereNotNull('resolved_at')
                        ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, created_at, resolved_at)) as avg_hours')
                        ->value('avg_hours') ?? 0, 1
                ),
            ];
        });

        return view('admin.mayor.department-performance', compact('divisions'));
    }

    public function wardComparison()
    {
        $wards = Complaint::selectRaw('ward_no, COUNT(*) as total, SUM(status = "resolved") as resolved')
            ->whereNotNull('ward_no')
            ->groupBy('ward_no')
            ->orderBy('ward_no')
            ->get()
            ->map(function ($w) {
                $w->resolution_rate = $w->total > 0 ? round(($w->resolved / $w->total) * 100, 1) : 0;

                return $w;
            });

        return view('admin.mayor.ward-comparison', compact('wards'));
    }

    public function monthlyReports()
    {
        $reports = Report::with('generatedBy')->where('type', 'monthly')->latest()->paginate(20);

        return view('admin.mayor.monthly-reports', compact('reports'));
    }

    public function citizenSatisfaction()
    {
        $avgRating = round(Complaint::whereNotNull('rating')->avg('rating') ?? 0, 2);

        $trend = Complaint::whereNotNull('rating')
            ->selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month, AVG(rating) as avg_rating, COUNT(*) as total')
            ->groupBy('month')
            ->orderBy('month')
            ->take(12)
            ->get();

        $distribution = Complaint::whereNotNull('rating')
            ->selectRaw('rating, COUNT(*) as count')
            ->groupBy('rating')
            ->orderBy('rating')
            ->pluck('count', 'rating');

        return view('admin.mayor.citizen-satisfaction', compact('avgRating', 'trend', 'distribution'));
    }

    public function topOfficers()
    {
        $officers = Employee::with(['user', 'division'])
            ->withCount([
                'assignedComplaints as resolved_count' => fn ($q) => $q->where('status', 'resolved'),
            ])
            ->get()
            ->map(function ($e) {
                $avgHours = $e->assignedComplaints()
                    ->whereNotNull('resolved_at')
                    ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, created_at, resolved_at)) as avg_hours')
                    ->value('avg_hours');
                $e->avg_resolution_hours = $avgHours ? round($avgHours, 1) : null;

                return $e;
            })
            ->sortByDesc('resolved_count')
            ->take(10)
            ->values();

        return view('admin.mayor.top-officers', compact('officers'));
    }
}
