<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\Division;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = Cache::remember('admin_dashboard_stats', 300, function () {
            return [
                'total_complaints' => Complaint::count(),
                'pending' => Complaint::where('status', 'pending')->count(),
                'in_progress' => Complaint::whereIn('status', ['assigned', 'in_progress'])->count(),
                'resolved' => Complaint::where('status', 'resolved')->count(),
                'today' => Complaint::whereDate('created_at', today())->count(),
                'total_users' => User::byRole('citizen')->count(),
                'total_employees' => User::byRole('employee')->count(),
            ];
        });

        $recentComplaints = Complaint::with(['division', 'category', 'user'])
            ->latest()
            ->take(10)
            ->get();

        $divisionStats = Division::active()
            ->withCount([
                'complaints',
                'complaints as pending_count' => fn($q) => $q->where('status', 'pending'),
                'complaints as resolved_count' => fn($q) => $q->where('status', 'resolved'),
            ])
            ->get();

        $trendData = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $trendData[] = [
                'date' => $date->format('D'),
                'total' => Complaint::whereDate('created_at', $date)->count(),
                'resolved' => Complaint::whereDate('created_at', $date)->where('status', 'resolved')->count(),
            ];
        }

        return view('admin.dashboard', compact('stats', 'recentComplaints', 'divisionStats', 'trendData'));
    }
}
