<?php

namespace App\Services;

use App\Models\Complaint;
use App\Models\Employee;
use App\Models\Setting;

class ComplaintService
{
    public function autoAssign(Complaint $complaint): void
    {
        if (! Setting::get('auto_assign_enabled', true)) {
            return;
        }

        $employee = Employee::active()
            ->where('division_id', $complaint->division_id)
            ->withCount(['assignedComplaints as active_count' => fn ($q) => $q->whereIn('status', ['assigned', 'in_progress'])])
            ->orderBy('active_count')
            ->first();

        if ($employee) {
            $complaint->update([
                'assigned_to' => $employee->id,
                'status' => 'assigned',
                'assigned_at' => now(),
            ]);

            $complaint->timelines()->create([
                'title' => 'Auto Assigned',
                'title_mr' => 'स्वयंचलितपणे सोपवले',
                'description' => "Auto-assigned to {$employee->designation}",
                'status' => 'assigned',
                'actor_type' => 'system',
            ]);
        }
    }

    public function getStatsSummary(?int $divisionId = null): array
    {
        $query = Complaint::query()->when($divisionId, fn ($q) => $q->where('division_id', $divisionId));

        return [
            'total' => $query->count(),
            'pending' => (clone $query)->where('status', 'pending')->count(),
            'in_progress' => (clone $query)->whereIn('status', ['assigned', 'in_progress'])->count(),
            'resolved' => (clone $query)->where('status', 'resolved')->count(),
            'today' => (clone $query)->whereDate('created_at', today())->count(),
        ];
    }
}
