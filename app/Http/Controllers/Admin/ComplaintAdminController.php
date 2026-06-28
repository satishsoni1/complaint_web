<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\ComplaintTimeline;
use App\Models\Division;
use App\Models\Employee;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class ComplaintAdminController extends Controller
{
    public function __construct(private NotificationService $notificationService) {}

    public function index(Request $request)
    {
        $query = Complaint::with(['division', 'category', 'user', 'assignedEmployee.user'])->latest();

        if ($request->status) $query->where('status', $request->status);
        if ($request->division_id) $query->where('division_id', $request->division_id);
        if ($request->ward_no) $query->where('ward_no', $request->ward_no);
        if ($request->priority) $query->where('priority', $request->priority);
        if ($request->search) $query->search($request->search);
        if ($request->date_from) $query->whereDate('created_at', '>=', $request->date_from);
        if ($request->date_to) $query->whereDate('created_at', '<=', $request->date_to);

        $complaints = $query->paginate(20)->withQueryString();
        $divisions = Division::active()->get();
        $statuses = ['pending', 'assigned', 'in_progress', 'resolved', 'closed', 'rejected'];

        return view('admin.complaints.index', compact('complaints', 'divisions', 'statuses'));
    }

    public function show(int $id)
    {
        $complaint = Complaint::with([
            'division', 'category', 'user', 'timelines.creator',
            'assignedEmployee.user', 'assignedEmployee.division',
        ])->findOrFail($id);

        $employees = Employee::active()
            ->where('division_id', $complaint->division_id)
            ->with('user')
            ->get();

        return view('admin.complaints.show', compact('complaint', 'employees'));
    }

    public function updateStatus(Request $request, int $id)
    {
        $request->validate([
            'status' => 'required|in:assigned,in_progress,resolved,closed,rejected',
            'note' => 'sometimes|string|max:500',
        ]);

        $complaint = Complaint::findOrFail($id);
        $complaint->update(['status' => $request->status, 'admin_notes' => $request->note]);

        if ($request->status === 'resolved') $complaint->update(['resolved_at' => now()]);
        if ($request->status === 'closed') $complaint->update(['closed_at' => now()]);

        ComplaintTimeline::create([
            'complaint_id' => $complaint->id,
            'created_by' => auth()->id(),
            'title' => ucwords(str_replace('_', ' ', $request->status)),
            'description' => $request->note,
            'status' => $request->status,
            'actor_type' => 'admin',
        ]);

        $this->notificationService->sendStatusUpdate($complaint);

        return back()->with('success', 'Status updated successfully');
    }

    public function assign(Request $request, int $id)
    {
        $request->validate(['employee_id' => 'required|exists:employees,id']);

        $complaint = Complaint::findOrFail($id);
        $employee = Employee::with('user')->findOrFail($request->employee_id);

        $complaint->update([
            'assigned_to' => $employee->id,
            'status' => 'assigned',
            'assigned_at' => now(),
        ]);

        ComplaintTimeline::create([
            'complaint_id' => $complaint->id,
            'created_by' => auth()->id(),
            'title' => 'Complaint Assigned',
            'title_mr' => 'कर्मचाऱ्याकडे सोपवली',
            'description' => "Assigned to {$employee->designation}: {$employee->user->name}",
            'status' => 'assigned',
            'actor_type' => 'admin',
        ]);

        $this->notificationService->sendStatusUpdate($complaint);

        return back()->with('success', 'Complaint assigned successfully');
    }

    public function destroy(int $id)
    {
        Complaint::findOrFail($id)->delete();
        return redirect()->route('admin.complaints.index')->with('success', 'Complaint deleted');
    }
}
