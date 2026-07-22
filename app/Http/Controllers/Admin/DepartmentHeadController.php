<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Complaint;
use App\Models\ComplaintTimeline;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DepartmentHeadController extends Controller
{
    private function division()
    {
        return auth()->user()->headedDivision;
    }

    public function index(Request $request)
    {
        $division = $this->division();
        abort_if(! $division, 403, 'You are not assigned to head any department.');

        $query = Complaint::with(['category', 'user', 'assignedEmployee.user'])
            ->where('division_id', $division->id)->latest();

        if ($request->status) {
            $query->where('status', $request->status);
        }
        if ($request->priority) {
            $query->where('priority', $request->priority);
        }
        if ($request->search) {
            $query->search($request->search);
        }

        $complaints = $query->paginate(20)->withQueryString();
        $employees = Employee::active()->where('division_id', $division->id)->with('user')->get();

        return view('admin.department-head.index', compact('complaints', 'division', 'employees'));
    }

    public function assign(Request $request, int $id)
    {
        $division = $this->division();
        abort_if(! $division, 403);

        $request->validate(['employee_id' => 'required|exists:employees,id']);

        $complaint = Complaint::where('division_id', $division->id)->findOrFail($id);
        $employee = Employee::where('division_id', $division->id)->with('user')->findOrFail($request->employee_id);

        $old = ['assigned_to' => $complaint->assigned_to, 'status' => $complaint->status];

        $complaint->update([
            'assigned_to' => $employee->id,
            'status' => 'assigned',
            'assigned_at' => now(),
        ]);

        ComplaintTimeline::create([
            'complaint_id' => $complaint->id,
            'created_by' => auth()->id(),
            'title' => 'Assigned by Department Head',
            'description' => "Assigned to {$employee->designation}: {$employee->user->name}",
            'status' => 'assigned',
            'actor_type' => 'department_head',
        ]);

        AuditLog::record('complaint_assigned', $complaint, $old, ['assigned_to' => $employee->id]);

        return back()->with('success', 'Complaint assigned successfully');
    }

    public function priority(Request $request, int $id)
    {
        $division = $this->division();
        abort_if(! $division, 403);

        $request->validate(['priority' => 'required|in:low,medium,high,critical']);

        $complaint = Complaint::where('division_id', $division->id)->findOrFail($id);
        $old = ['priority' => $complaint->priority];
        $complaint->update(['priority' => $request->priority]);

        ComplaintTimeline::create([
            'complaint_id' => $complaint->id,
            'created_by' => auth()->id(),
            'title' => 'Priority Updated',
            'description' => 'Priority changed to '.ucfirst($request->priority),
            'status' => $complaint->status,
            'actor_type' => 'department_head',
        ]);

        AuditLog::record('complaint_priority_changed', $complaint, $old, ['priority' => $request->priority]);

        return back()->with('success', 'Priority updated successfully');
    }

    public function deadline(Request $request, int $id)
    {
        $division = $this->division();
        abort_if(! $division, 403);

        $request->validate(['due_at' => 'required|date']);

        $complaint = Complaint::where('division_id', $division->id)->findOrFail($id);
        $old = ['due_at' => $complaint->due_at];
        $complaint->update(['due_at' => $request->due_at]);

        ComplaintTimeline::create([
            'complaint_id' => $complaint->id,
            'created_by' => auth()->id(),
            'title' => 'Deadline Updated',
            'description' => 'Deadline set to '.Carbon::parse($request->due_at)->format('d M Y H:i'),
            'status' => $complaint->status,
            'actor_type' => 'department_head',
        ]);

        AuditLog::record('complaint_deadline_set', $complaint, $old, ['due_at' => $request->due_at]);

        return back()->with('success', 'Deadline updated successfully');
    }

    public function monitorStaff()
    {
        $division = $this->division();
        abort_if(! $division, 403);

        $employees = Employee::with('user')->where('division_id', $division->id)->get();

        return view('admin.department-head.monitor-staff', compact('employees', 'division'));
    }

    public function approveCompletion(Request $request, int $id)
    {
        $division = $this->division();
        abort_if(! $division, 403);

        $complaint = Complaint::where('division_id', $division->id)->findOrFail($id);

        if ($complaint->status !== 'resolved') {
            return back()->with('error', 'Only resolved complaints can be approved for closure');
        }

        $old = ['status' => $complaint->status];
        $complaint->update(['status' => 'closed', 'closed_at' => now()]);

        ComplaintTimeline::create([
            'complaint_id' => $complaint->id,
            'created_by' => auth()->id(),
            'title' => 'Completion Approved',
            'description' => 'Completion approved by the Department Head.',
            'status' => 'closed',
            'actor_type' => 'department_head',
        ]);

        AuditLog::record('complaint_completion_approved', $complaint, $old, ['status' => 'closed']);

        return back()->with('success', 'Completion approved and complaint closed');
    }

    public function report()
    {
        $division = $this->division();
        abort_if(! $division, 403);

        $q = Complaint::where('division_id', $division->id);
        $overview = [
            'total' => (clone $q)->count(),
            'pending' => (clone $q)->where('status', 'pending')->count(),
            'in_progress' => (clone $q)->whereIn('status', ['assigned', 'in_progress'])->count(),
            'resolved' => (clone $q)->where('status', 'resolved')->count(),
            'avg_resolution' => round(
                (clone $q)->whereNotNull('resolved_at')
                    ->selectRaw('AVG(TIMESTAMPDIFF(HOUR, created_at, resolved_at)) as avg_hours')
                    ->value('avg_hours') ?? 0, 1
            ),
        ];

        return view('admin.department-head.report', compact('division', 'overview'));
    }
}
