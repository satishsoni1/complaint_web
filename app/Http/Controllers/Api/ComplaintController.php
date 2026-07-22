<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\AnalyzeAttachmentPhoto;
use App\Models\AuditLog;
use App\Models\Complaint;
use App\Models\ComplaintAttachment;
use App\Models\ComplaintCategory;
use App\Models\ComplaintTimeline;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Setting;
use App\Services\ComplaintService;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ComplaintController extends Controller
{
    public function __construct(
        private ComplaintService $complaintService,
        private NotificationService $notificationService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = min($request->get('per_page', 15), 50);

        $query = Complaint::with(['division', 'category', 'timelines'])
            ->latest();

        // Citizens only see their own complaints
        if ($user->isCitizen()) {
            $query->where('user_id', $user->id);
        } elseif ($user->isEmployee()) {
            $employee = $user->employee;
            if ($employee) {
                $query->where(function ($q) use ($employee) {
                    $q->where('assigned_to', $employee->id)
                        ->orWhere('division_id', $employee->division_id);
                });
            }
        } elseif ($user->isWardOfficer()) {
            $query->where('ward_no', $user->ward_no);
        } elseif ($user->isDepartmentHead()) {
            $divisionId = $user->headedDivision?->id;
            $query->where('division_id', $divisionId);
        } elseif ($user->isChiefOfficer() || $user->isMayor()) {
            // no filter — full visibility
        }

        // Filters
        if ($request->status) {
            $query->where('status', $request->status);
        }
        if ($request->division_id) {
            $query->where('division_id', $request->division_id);
        }
        if ($request->ward_no) {
            $query->where('ward_no', $request->ward_no);
        }
        if ($request->priority) {
            $query->where('priority', $request->priority);
        }
        if ($request->search) {
            $query->search($request->search);
        }
        if ($request->date_from) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->date_to) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortDir = $request->get('sort_dir', 'desc');
        if (in_array($sortBy, ['created_at', 'updated_at', 'status', 'priority'])) {
            $query->orderBy($sortBy, $sortDir);
        }

        $complaints = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $complaints->map(fn ($c) => $this->complaintResponse($c)),
            'meta' => [
                'current_page' => $complaints->currentPage(),
                'last_page' => $complaints->lastPage(),
                'per_page' => $complaints->perPage(),
                'total' => $complaints->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'division_id' => 'required|exists:divisions,id',
            'category_id' => 'required|exists:complaint_categories,id',
            'description' => 'required|string|min:20|max:2000',
            'location' => 'required|string|max:255',
            'ward_no' => 'sometimes|string|max:10',
            'latitude' => 'sometimes|numeric|between:-90,90',
            'longitude' => 'sometimes|numeric|between:-180,180',
            'priority' => 'sometimes|in:low,medium,high',
            'images' => 'sometimes|array|max:5',
            'images.*' => 'file|mimes:jpeg,jpg,png|max:5120',
            'is_anonymous' => 'sometimes|boolean',
            'captured_at' => 'sometimes|date',
        ]);

        if (Setting::get('geofence_enabled', false) && $request->filled('latitude') && $request->filled('longitude')) {
            $centerLat = (float) Setting::get('geofence_center_lat', 0);
            $centerLng = (float) Setting::get('geofence_center_lng', 0);
            $radiusKm = (float) Setting::get('geofence_radius_km', 0);

            $distanceKm = $this->haversineDistanceKm($centerLat, $centerLng, (float) $request->latitude, (float) $request->longitude);

            if ($distanceKm > $radiusKm) {
                return response()->json([
                    'success' => false,
                    'message' => 'Complaints can only be submitted from within Akola city limits.',
                ], 422);
            }
        }

        $mediaPaths = [];
        $uploadedImages = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $path = $image->store('complaints/'.date('Y/m'), 'public');
                $mediaPaths[] = $path;
                $uploadedImages[] = [
                    'path' => $path,
                    'name' => $image->getClientOriginalName(),
                    'type' => $image->getClientMimeType(),
                    'size' => $image->getSize(),
                ];
            }
        }

        $category = ComplaintCategory::findOrFail($request->category_id);

        $complaint = DB::transaction(function () use ($request, $mediaPaths, $category) {
            $complaint = Complaint::create([
                'user_id' => $request->user()->id,
                'division_id' => $request->division_id,
                'category_id' => $request->category_id,
                'description' => $request->description,
                'location' => $request->location,
                'ward_no' => $request->ward_no ?? $request->user()->ward_no,
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'status' => 'pending',
                'priority' => $request->priority ?? $category->priority_label,
                'media_paths' => $mediaPaths ?: null,
                'is_anonymous' => $request->is_anonymous ?? false,
                'due_at' => now()->addHours($category->sla_hours),
            ]);

            ComplaintTimeline::create([
                'complaint_id' => $complaint->id,
                'created_by' => $request->user()->id,
                'title' => 'Complaint Registered',
                'title_mr' => 'तक्रार नोंदवली',
                'description' => 'Your complaint has been successfully registered.',
                'description_mr' => 'आपली तक्रार यशस्वीरित्या नोंदवली गेली आहे.',
                'status' => 'pending',
                'actor_type' => 'citizen',
            ]);

            return $complaint;
        });

        foreach ($uploadedImages as $img) {
            $attachment = ComplaintAttachment::create([
                'complaint_id' => $complaint->id,
                'file_path' => $img['path'],
                'file_name' => $img['name'],
                'file_type' => $img['type'],
                'file_size' => $img['size'],
                'uploaded_by' => $request->user()->id,
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'captured_at' => $request->captured_at ?? now(),
                'stage' => 'general',
            ]);

            AnalyzeAttachmentPhoto::dispatch($attachment)->onQueue('ai');
        }

        // Auto-assign if possible
        $this->complaintService->autoAssign($complaint);

        // Send notification
        $this->notificationService->sendComplaintRegistered($complaint);

        AuditLog::record('complaint_created', $complaint, [], $request->only(['division_id', 'category_id', 'description']));

        return response()->json([
            'success' => true,
            'message' => 'Complaint registered successfully',
            'data' => $this->complaintResponse($complaint->fresh(['division', 'category', 'timelines'])),
        ], 201);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        $complaint = Complaint::with(['division', 'category', 'timelines.creator', 'assignedEmployee.user', 'user', 'attachments'])
            ->findOrFail($id);

        if ($user->isCitizen() && $complaint->user_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $this->complaintResponse($complaint, true),
        ]);
    }

    public function track(Request $request): JsonResponse
    {
        $request->validate([
            'complaint_no' => 'required|string',
        ]);

        $complaint = Complaint::with(['division', 'category', 'timelines', 'attachments'])
            ->where('complaint_no', $request->complaint_no)
            ->first();

        if (! $complaint) {
            return response()->json(['success' => false, 'message' => 'Complaint not found'], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $this->complaintResponse($complaint, true),
        ]);
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'status' => 'required|in:assigned,in_progress,resolved,closed,rejected',
            'note' => 'sometimes|string|max:500',
            'images' => 'sometimes|array|max:3',
            'images.*' => 'file|mimes:jpeg,jpg,png|max:5120',
            'rejection_reason' => 'required_if:status,rejected|string|max:500',
        ]);

        $user = $request->user();
        $complaint = Complaint::findOrFail($id);

        if (! $user->isAdmin() && ! $user->isEmployee()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $mediaPaths = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $path = $image->store('timelines/'.date('Y/m'), 'public');
                $mediaPaths[] = $path;
            }
        }

        $old = ['status' => $complaint->status];
        $updateData = [
            'status' => $request->status,
            'admin_notes' => $request->note,
        ];

        if ($request->status === 'assigned') {
            $updateData['assigned_at'] = now();
        } elseif ($request->status === 'resolved') {
            $updateData['resolved_at'] = now();
        } elseif ($request->status === 'closed') {
            $updateData['closed_at'] = now();
        } elseif ($request->status === 'rejected') {
            $updateData['rejection_reason'] = $request->rejection_reason;
        }

        $complaint->update($updateData);

        ComplaintTimeline::create([
            'complaint_id' => $complaint->id,
            'created_by' => $user->id,
            'title' => $this->getStatusTitle($request->status),
            'title_mr' => $this->getStatusTitleMr($request->status),
            'description' => $request->note,
            'status' => $request->status,
            'media_paths' => $mediaPaths ?: null,
            'actor_type' => $user->isAdmin() ? 'admin' : 'employee',
        ]);

        $this->notificationService->sendStatusUpdate($complaint);
        AuditLog::record('complaint_status_updated', $complaint, $old, ['status' => $request->status]);

        return response()->json([
            'success' => true,
            'message' => 'Status updated successfully',
            'data' => $this->complaintResponse($complaint->fresh(['division', 'category', 'timelines'])),
        ]);
    }

    public function assignEmployee(Request $request, int $id): JsonResponse
    {
        $request->validate(['employee_id' => 'required|exists:employees,id']);

        if (! $request->user()->isAdmin()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $complaint = Complaint::findOrFail($id);
        $employee = Employee::with('user')->findOrFail($request->employee_id);

        $complaint->update([
            'assigned_to' => $employee->id,
            'status' => 'assigned',
            'assigned_at' => now(),
        ]);

        ComplaintTimeline::create([
            'complaint_id' => $complaint->id,
            'created_by' => $request->user()->id,
            'title' => 'Complaint Assigned',
            'title_mr' => 'कर्मचाऱ्याकडे सोपवली',
            'description' => "Assigned to {$employee->designation}: {$employee->user->name}",
            'status' => 'assigned',
            'actor_type' => 'admin',
        ]);

        $this->notificationService->sendStatusUpdate($complaint);

        return response()->json([
            'success' => true,
            'message' => 'Employee assigned successfully',
            'data' => $this->complaintResponse($complaint->fresh(['division', 'category', 'timelines'])),
        ]);
    }

    public function rate(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'rating' => 'required|integer|between:1,5',
            'feedback' => 'sometimes|string|max:500',
        ]);

        $complaint = Complaint::findOrFail($id);

        if ($complaint->user_id !== $request->user()->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        if (! in_array($complaint->status, ['resolved', 'closed'])) {
            return response()->json(['success' => false, 'message' => 'Can only rate resolved complaints'], 422);
        }

        $complaint->update([
            'rating' => $request->rating,
            'feedback' => $request->feedback,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Thank you for your feedback!',
        ]);
    }

    public function getDivisions(): JsonResponse
    {
        $divisions = Division::active()
            ->withCount(['complaints', 'complaints as pending_count' => fn ($q) => $q->where('status', 'pending')])
            ->get();

        return response()->json([
            'success' => true,
            'data' => $divisions->map(fn ($d) => [
                'id' => $d->id,
                'name' => $d->name,
                'name_mr' => $d->name_mr,
                'code' => $d->code,
                'color' => $d->color,
                'icon' => $d->icon,
                'complaints_count' => $d->complaints_count,
                'pending_count' => $d->pending_count,
            ]),
        ]);
    }

    public function getCategories(Request $request): JsonResponse
    {
        $query = ComplaintCategory::active()->with('division');

        if ($request->division_id) {
            $query->where('division_id', $request->division_id);
        }

        $categories = $query->get();

        return response()->json([
            'success' => true,
            'data' => $categories->map(fn ($c) => [
                'id' => $c->id,
                'division_id' => $c->division_id,
                'division_name' => $c->division?->name,
                'name' => $c->name,
                'name_mr' => $c->name_mr,
                'slug' => $c->slug,
                'default_priority' => $c->priority_label,
                'sla_hours' => $c->sla_hours,
            ]),
        ]);
    }

    private function complaintResponse(Complaint $complaint, bool $detailed = false): array
    {
        $data = [
            'id' => $complaint->id,
            'complaint_no' => $complaint->complaint_no,
            'description' => $complaint->description,
            'location' => $complaint->location,
            'ward_no' => $complaint->ward_no,
            'status' => $complaint->status,
            'status_color' => $complaint->status_color,
            'priority' => $complaint->priority,
            'rating' => $complaint->rating,
            'feedback' => $complaint->feedback,
            'is_overdue' => $complaint->is_overdue,
            'media_urls' => $complaint->media_urls,
            'division' => $complaint->division ? [
                'id' => $complaint->division->id,
                'name' => $complaint->division->name,
                'name_mr' => $complaint->division->name_mr,
                'color' => $complaint->division->color,
                'icon' => $complaint->division->icon,
            ] : null,
            'category' => $complaint->category ? [
                'id' => $complaint->category->id,
                'name' => $complaint->category->name,
                'name_mr' => $complaint->category->name_mr,
            ] : null,
            'assigned_at' => $complaint->assigned_at,
            'resolved_at' => $complaint->resolved_at,
            'due_at' => $complaint->due_at,
            'created_at' => $complaint->created_at,
            'updated_at' => $complaint->updated_at,
        ];

        if ($detailed) {
            $data['timelines'] = $complaint->timelines->map(fn ($t) => [
                'id' => $t->id,
                'title' => $t->title,
                'title_mr' => $t->title_mr,
                'description' => $t->description,
                'description_mr' => $t->description_mr,
                'status' => $t->status,
                'actor_type' => $t->actor_type,
                'media_paths' => $t->media_paths,
                'created_by' => $t->creator?->name,
                'created_at' => $t->created_at,
            ])->values()->toArray();

            $data['user'] = $complaint->is_anonymous ? null : [
                'id' => $complaint->user?->id,
                'name' => $complaint->user?->name,
                'phone' => $complaint->user?->phone,
            ];

            $data['assigned_employee'] = $complaint->assignedEmployee ? [
                'id' => $complaint->assignedEmployee->id,
                'name' => $complaint->assignedEmployee->user?->name,
                'designation' => $complaint->assignedEmployee->designation,
                'phone' => $complaint->assignedEmployee->user?->phone,
            ] : null;

            $data['resolution_hours'] = $complaint->resolution_time_hours;
            $data['latitude'] = $complaint->latitude;
            $data['longitude'] = $complaint->longitude;

            $data['attachments'] = $complaint->attachments->map(fn ($a) => [
                'id' => $a->id,
                'url' => Storage::disk('public')->url($a->file_path),
                'stage' => $a->stage,
                'ai_verdict' => $a->ai_verdict,
                'ai_confidence' => $a->ai_confidence,
            ])->values()->toArray();
        }

        return $data;
    }

    private function haversineDistanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371;

        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadiusKm * $c;
    }

    private function getStatusTitle(string $status): string
    {
        return match ($status) {
            'assigned' => 'Complaint Assigned',
            'in_progress' => 'Work In Progress',
            'resolved' => 'Complaint Resolved',
            'closed' => 'Complaint Closed',
            'rejected' => 'Complaint Rejected',
            default => 'Status Updated',
        };
    }

    private function getStatusTitleMr(string $status): string
    {
        return match ($status) {
            'assigned' => 'विभागाकडे पाठवली',
            'in_progress' => 'काम प्रगतीत आहे',
            'resolved' => 'तक्रार निकाली काढली',
            'closed' => 'तक्रार बंद',
            'rejected' => 'तक्रार नाकारली',
            default => 'स्थिती अद्यतनित',
        };
    }
}
