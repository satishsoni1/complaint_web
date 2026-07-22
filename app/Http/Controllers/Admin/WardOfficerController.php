<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Complaint;
use App\Models\ComplaintTimeline;
use App\Models\Division;
use Illuminate\Http\Request;

class WardOfficerController extends Controller
{
    private function wardNo(): ?string
    {
        return auth()->user()->ward_no;
    }

    public function index(Request $request)
    {
        $wardNo = $this->wardNo();
        abort_if(! $wardNo, 403, 'You are not assigned to any ward.');

        $query = Complaint::with(['division', 'category', 'user', 'assignedEmployee.user'])
            ->where('ward_no', $wardNo)->latest();

        if ($request->status) {
            $query->where('status', $request->status);
        }
        if ($request->division_id) {
            $query->where('division_id', $request->division_id);
        }

        $complaints = $query->paginate(20)->withQueryString();
        $divisions = Division::active()->get();

        return view('admin.ward-officer.index', compact('complaints', 'divisions', 'wardNo'));
    }

    public function stats()
    {
        $wardNo = $this->wardNo();
        abort_if(! $wardNo, 403);

        $q = Complaint::where('ward_no', $wardNo);
        $overview = [
            'total' => (clone $q)->count(),
            'pending' => (clone $q)->where('status', 'pending')->count(),
            'in_progress' => (clone $q)->whereIn('status', ['assigned', 'in_progress'])->count(),
            'resolved' => (clone $q)->where('status', 'resolved')->count(),
            'overdue' => (clone $q)->whereNotNull('due_at')->where('due_at', '<', now())->whereNotIn('status', ['resolved', 'closed', 'rejected'])->count(),
        ];

        return view('admin.ward-officer.stats', compact('overview', 'wardNo'));
    }

    public function assignToDepartment(Request $request, int $id)
    {
        $wardNo = $this->wardNo();
        abort_if(! $wardNo, 403);

        $request->validate(['division_id' => 'required|exists:divisions,id']);

        $complaint = Complaint::where('ward_no', $wardNo)->findOrFail($id);
        $old = ['division_id' => $complaint->division_id, 'status' => $complaint->status];

        $complaint->update([
            'division_id' => $request->division_id,
            'status' => 'assigned',
            'assigned_at' => now(),
        ]);

        ComplaintTimeline::create([
            'complaint_id' => $complaint->id,
            'created_by' => auth()->id(),
            'title' => 'Assigned to Department',
            'description' => 'Ward officer assigned the complaint to a department for action.',
            'status' => 'assigned',
            'actor_type' => 'ward_officer',
        ]);

        AuditLog::record('complaint_assigned_to_department', $complaint, $old, ['division_id' => $request->division_id]);

        return back()->with('success', 'Complaint assigned to department successfully');
    }

    public function report()
    {
        $wardNo = $this->wardNo();
        abort_if(! $wardNo, 403);

        $q = Complaint::where('ward_no', $wardNo);
        $byDivision = (clone $q)->with('division')->get()->groupBy('division.name')->map->count();
        $byStatus = (clone $q)->selectRaw('status, COUNT(*) as count')->groupBy('status')->pluck('count', 'status');

        return view('admin.ward-officer.report', compact('wardNo', 'byDivision', 'byStatus'));
    }
}
