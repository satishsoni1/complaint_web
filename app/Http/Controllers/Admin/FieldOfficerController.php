<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\AnalyzeAttachmentPhoto;
use App\Models\AuditLog;
use App\Models\Complaint;
use App\Models\ComplaintAttachment;
use App\Models\ComplaintTimeline;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class FieldOfficerController extends Controller
{
    public function __construct(private NotificationService $notificationService) {}

    private function employee()
    {
        return auth()->user()->employee;
    }

    public function index(Request $request)
    {
        $employee = $this->employee();
        abort_if(! $employee, 403, 'You are not registered as a field employee.');

        $query = Complaint::with(['division', 'category', 'user'])
            ->where('assigned_to', $employee->id)->latest();

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $complaints = $query->paginate(20)->withQueryString();

        return view('admin.field-officer.index', compact('complaints', 'employee'));
    }

    public function show(int $id)
    {
        $employee = $this->employee();
        abort_if(! $employee, 403);

        $complaint = Complaint::with(['division', 'category', 'user', 'timelines.creator', 'attachments'])
            ->where('assigned_to', $employee->id)->findOrFail($id);

        return view('admin.field-officer.show', compact('complaint'));
    }

    public function uploadBefore(Request $request, int $id)
    {
        return $this->uploadStage($request, $id, 'before');
    }

    public function uploadAfter(Request $request, int $id)
    {
        return $this->uploadStage($request, $id, 'after');
    }

    private function uploadStage(Request $request, int $id, string $stage)
    {
        $employee = $this->employee();
        abort_if(! $employee, 403);

        $request->validate(['image' => 'required|file|mimes:jpeg,jpg,png|max:5120']);

        $complaint = Complaint::where('assigned_to', $employee->id)->findOrFail($id);

        $image = $request->file('image');
        $path = $image->store('complaints/'.date('Y/m'), 'public');

        $attachment = ComplaintAttachment::create([
            'complaint_id' => $complaint->id,
            'file_path' => $path,
            'file_name' => $image->getClientOriginalName(),
            'file_type' => $image->getClientMimeType(),
            'file_size' => $image->getSize(),
            'uploaded_by' => auth()->id(),
            'stage' => $stage,
            'captured_at' => now(),
        ]);

        AnalyzeAttachmentPhoto::dispatch($attachment)->onQueue('ai');

        ComplaintTimeline::create([
            'complaint_id' => $complaint->id,
            'created_by' => auth()->id(),
            'title' => $stage === 'before' ? 'Before Photo Uploaded' : 'After Photo Uploaded',
            'description' => ucfirst($stage).' work photo uploaded by field officer.',
            'status' => $complaint->status,
            'media_paths' => [$path],
            'actor_type' => 'field_officer',
        ]);

        AuditLog::record('attachment_uploaded', $complaint, [], ['stage' => $stage, 'file_path' => $path]);

        return back()->with('success', ucfirst($stage).' photo uploaded successfully');
    }

    public function progress(Request $request, int $id)
    {
        $employee = $this->employee();
        abort_if(! $employee, 403);

        $request->validate(['progress_percent' => 'required|integer|min:0|max:100']);

        $complaint = Complaint::where('assigned_to', $employee->id)->findOrFail($id);
        $old = ['progress_percent' => $complaint->progress_percent];

        $complaint->update(['progress_percent' => $request->progress_percent]);

        ComplaintTimeline::create([
            'complaint_id' => $complaint->id,
            'created_by' => auth()->id(),
            'title' => 'Progress Updated',
            'description' => "Work progress updated to {$request->progress_percent}%",
            'status' => $complaint->status,
            'actor_type' => 'field_officer',
        ]);

        AuditLog::record('complaint_progress_updated', $complaint, $old, ['progress_percent' => $request->progress_percent]);

        return back()->with('success', 'Progress updated successfully');
    }

    public function remark(Request $request, int $id)
    {
        $employee = $this->employee();
        abort_if(! $employee, 403);

        $request->validate(['remark' => 'required|string|max:1000']);

        $complaint = Complaint::where('assigned_to', $employee->id)->findOrFail($id);

        ComplaintTimeline::create([
            'complaint_id' => $complaint->id,
            'created_by' => auth()->id(),
            'title' => 'Field Remark',
            'description' => $request->remark,
            'status' => $complaint->status,
            'actor_type' => 'field_officer',
        ]);

        return back()->with('success', 'Remark added successfully');
    }

    public function complete(Request $request, int $id)
    {
        $employee = $this->employee();
        abort_if(! $employee, 403);

        $complaint = Complaint::where('assigned_to', $employee->id)->findOrFail($id);
        $old = ['status' => $complaint->status];

        $complaint->update([
            'status' => 'resolved',
            'resolved_at' => now(),
            'progress_percent' => 100,
        ]);

        ComplaintTimeline::create([
            'complaint_id' => $complaint->id,
            'created_by' => auth()->id(),
            'title' => 'Work Completed',
            'description' => $request->note ?: 'Field officer marked the complaint as resolved.',
            'status' => 'resolved',
            'actor_type' => 'field_officer',
        ]);

        $this->notificationService->sendStatusUpdate($complaint);
        AuditLog::record('complaint_resolved', $complaint, $old, ['status' => 'resolved']);

        return back()->with('success', 'Complaint marked as resolved');
    }

    public function requestMaterial(Request $request, int $id)
    {
        $employee = $this->employee();
        abort_if(! $employee, 403);

        $request->validate(['material' => 'required|string|max:500']);

        $complaint = Complaint::where('assigned_to', $employee->id)->with('division')->findOrFail($id);

        ComplaintTimeline::create([
            'complaint_id' => $complaint->id,
            'created_by' => auth()->id(),
            'title' => 'Material Request',
            'description' => "Field officer requested material/resources: {$request->material}",
            'status' => $complaint->status,
            'actor_type' => 'field_officer',
        ]);

        if ($complaint->division && $complaint->division->head_id) {
            $this->notificationService->broadcastAnnouncement(
                "Material Request — {$complaint->complaint_no}",
                "साहित्य विनंती — {$complaint->complaint_no}",
                "Field officer requested: {$request->material} for complaint {$complaint->complaint_no}.",
                'साहित्य विनंती करण्यात आली आहे.'
            );
        }

        AuditLog::record('material_requested', $complaint, [], ['material' => $request->material]);

        return back()->with('success', 'Material request sent successfully');
    }
}
