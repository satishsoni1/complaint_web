<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateReport;
use App\Models\AuditLog;
use App\Models\Complaint;
use App\Models\ComplaintTimeline;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Report;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChiefOfficerController extends Controller
{
    public function dashboard()
    {
        $total = Complaint::count();
        $pending = Complaint::where('status', 'pending')->count();
        $overdue = Complaint::whereNotNull('due_at')->where('due_at', '<', now())->whereNotIn('status', ['resolved', 'closed', 'rejected'])->count();
        $resolvedToday = Complaint::where('status', 'resolved')->whereDate('resolved_at', today())->count();

        $divisions = Division::active()->withCount('complaints')->get();
        $divisionBreakdown = $divisions->map(fn ($d) => [
            'name' => $d->name,
            'total' => $d->complaints_count,
            'resolved' => $d->complaints()->where('status', 'resolved')->count(),
        ]);

        return view('admin.chief-officer.dashboard', compact('total', 'pending', 'overdue', 'resolvedToday', 'divisionBreakdown'));
    }

    public function pending(Request $request)
    {
        $query = Complaint::with(['division', 'category', 'user', 'assignedEmployee.user'])
            ->where('status', 'pending')->latest();

        if ($request->division_id) {
            $query->where('division_id', $request->division_id);
        }
        if ($request->ward_no) {
            $query->where('ward_no', $request->ward_no);
        }
        if ($request->search) {
            $query->search($request->search);
        }

        $complaints = $query->paginate(20)->withQueryString();
        $divisions = Division::active()->get();

        return view('admin.chief-officer.pending', compact('complaints', 'divisions'));
    }

    public function overdue(Request $request)
    {
        $query = Complaint::with(['division', 'category', 'user', 'assignedEmployee.user'])
            ->whereNotNull('due_at')->where('due_at', '<', now())
            ->whereNotIn('status', ['resolved', 'closed', 'rejected'])
            ->latest();

        if ($request->division_id) {
            $query->where('division_id', $request->division_id);
        }
        if ($request->ward_no) {
            $query->where('ward_no', $request->ward_no);
        }
        if ($request->search) {
            $query->search($request->search);
        }

        $complaints = $query->paginate(20)->withQueryString();
        $divisions = Division::active()->get();

        return view('admin.chief-officer.overdue', compact('complaints', 'divisions'));
    }

    public function escalate(Request $request, int $id)
    {
        $request->validate([
            'division_id' => 'sometimes|nullable|exists:divisions,id',
            'assigned_to' => 'sometimes|nullable|exists:employees,id',
            'priority' => 'sometimes|nullable|in:low,medium,high,critical',
            'note' => 'sometimes|nullable|string|max:500',
        ]);

        $complaint = Complaint::findOrFail($id);
        $old = $complaint->only(['division_id', 'assigned_to', 'priority']);

        $updateData = array_filter([
            'division_id' => $request->division_id,
            'assigned_to' => $request->assigned_to,
            'priority' => $request->priority,
        ], fn ($v) => $v !== null);

        if (! empty($updateData)) {
            $complaint->update($updateData);
        }

        ComplaintTimeline::create([
            'complaint_id' => $complaint->id,
            'created_by' => auth()->id(),
            'title' => 'Escalated by Chief Officer',
            'description' => $request->note ?: 'Complaint escalated by the Chief Officer for priority handling.',
            'status' => $complaint->status,
            'actor_type' => 'chief_officer',
        ]);

        AuditLog::record('complaint_escalated', $complaint, $old, $updateData);

        return back()->with('success', 'Complaint escalated successfully');
    }

    public function transfer(Request $request, int $id)
    {
        $request->validate([
            'division_id' => 'sometimes|nullable|exists:divisions,id',
            'assigned_to' => 'sometimes|nullable|exists:employees,id',
            'note' => 'sometimes|nullable|string|max:500',
        ]);

        $complaint = Complaint::findOrFail($id);
        $old = $complaint->only(['division_id', 'assigned_to']);

        $complaint->update([
            'division_id' => $request->division_id ?: $complaint->division_id,
            'assigned_to' => $request->assigned_to,
            'status' => $request->assigned_to ? 'assigned' : $complaint->status,
            'assigned_at' => $request->assigned_to ? now() : $complaint->assigned_at,
        ]);

        ComplaintTimeline::create([
            'complaint_id' => $complaint->id,
            'created_by' => auth()->id(),
            'title' => 'Transferred by Chief Officer',
            'description' => $request->note ?: 'Complaint transferred to a different division/officer.',
            'status' => $complaint->status,
            'actor_type' => 'chief_officer',
        ]);

        AuditLog::record('complaint_transferred', $complaint, $old, $complaint->only(['division_id', 'assigned_to']));

        return back()->with('success', 'Complaint transferred successfully');
    }

    public function officerPerformance()
    {
        $employees = Employee::with(['user', 'division'])
            ->withCount([
                'assignedComplaints as assigned_count',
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
            });

        return view('admin.chief-officer.officer-performance', compact('employees'));
    }

    public function citizenFeedback(Request $request)
    {
        $query = Complaint::with(['user', 'division'])
            ->whereNotNull('rating')->whereNotNull('feedback')
            ->latest();

        $complaints = $query->paginate(20)->withQueryString();

        return view('admin.chief-officer.citizen-feedback', compact('complaints'));
    }

    public function heatmap()
    {
        return view('admin.chief-officer.heatmap');
    }

    public function heatmapData(): JsonResponse
    {
        $complaints = Complaint::whereNotNull('latitude')->whereNotNull('longitude')
            ->select('id', 'latitude', 'longitude', 'status', 'priority')
            ->get();

        return response()->json(['success' => true, 'data' => $complaints]);
    }

    public function monthlyReports()
    {
        $reports = Report::with('generatedBy')->where('type', 'monthly')->latest()->paginate(20);

        return view('admin.chief-officer.monthly-reports', compact('reports'));
    }

    public function approveClosure(Request $request, int $id)
    {
        $complaint = Complaint::findOrFail($id);

        if ($complaint->status !== 'resolved') {
            return back()->with('error', 'Only resolved complaints can be approved for closure');
        }

        $old = ['status' => $complaint->status];
        $complaint->update(['status' => 'closed', 'closed_at' => now()]);

        ComplaintTimeline::create([
            'complaint_id' => $complaint->id,
            'created_by' => auth()->id(),
            'title' => 'Closure Approved',
            'description' => 'Complaint closure approved by the Chief Officer.',
            'status' => 'closed',
            'actor_type' => 'chief_officer',
        ]);

        AuditLog::record('complaint_closure_approved', $complaint, $old, ['status' => 'closed']);

        return back()->with('success', 'Complaint closure approved');
    }

    public function export(Request $request)
    {
        $request->validate([
            'type' => 'required|in:daily,weekly,monthly,custom,complaints',
            'format' => 'required|in:pdf,csv',
            'date_from' => 'sometimes|date',
            'date_to' => 'sometimes|date',
        ]);

        $report = Report::create([
            'title' => ucfirst($request->type).' Report - '.now()->format('d M Y'),
            'type' => $request->type,
            'format' => $request->format,
            'filters' => $request->only(['date_from', 'date_to', 'division_id', 'status']),
            'generated_by' => auth()->id(),
            'status' => 'pending',
            'expires_at' => now()->addDays(7),
        ]);

        GenerateReport::dispatch($report)->onQueue('reports');

        AuditLog::record('report_export_triggered', $report, [], ['type' => $request->type, 'format' => $request->format]);

        return back()->with('success', 'Report generation started. Refresh to check status.');
    }
}
