<?php

namespace App\Jobs;

use App\Models\Complaint;
use App\Models\ComplaintTimeline;
use App\Models\EscalationRule;
use App\Services\NotificationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class EscalateOverdueComplaints implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public function handle(NotificationService $notifications): void
    {
        try {
            $rules = EscalationRule::active()->get();
            if ($rules->isEmpty()) {
                return;
            }

            $complaints = Complaint::whereNotNull('due_at')
                ->where('due_at', '<', now())
                ->whereNotIn('status', ['resolved', 'closed', 'rejected'])
                ->get();

            foreach ($complaints as $complaint) {
                $hoursOverdue = now()->diffInHours($complaint->due_at);

                $matchedRule = $rules->first(function (EscalationRule $rule) use ($complaint, $hoursOverdue) {
                    if ($rule->division_id !== null && $rule->division_id !== $complaint->division_id) {
                        return false;
                    }
                    if ($rule->priority !== null && $rule->priority !== $complaint->priority) {
                        return false;
                    }

                    return $hoursOverdue >= $rule->sla_breach_hours;
                });

                if (! $matchedRule) {
                    continue;
                }

                $alreadyEscalatedToday = $complaint->timelines()
                    ->where('title', 'Escalation Notice')
                    ->whereDate('created_at', today())
                    ->exists();

                if ($alreadyEscalatedToday) {
                    continue;
                }

                ComplaintTimeline::create([
                    'complaint_id' => $complaint->id,
                    'created_by' => null,
                    'title' => 'Escalation Notice',
                    'title_mr' => 'तक्रार वरिष्ठ स्तरावर पाठवली',
                    'description' => "Complaint escalated to {$matchedRule->escalate_to_role} — {$hoursOverdue}h overdue "
                        ."(SLA breach threshold: {$matchedRule->sla_breach_hours}h).",
                    'status' => $complaint->status,
                    'actor_type' => 'system',
                ]);

                $note = '['.now()->format('Y-m-d H:i')."] Auto-escalated to {$matchedRule->escalate_to_role} due to SLA breach ({$hoursOverdue}h overdue).";
                $complaint->update([
                    'admin_notes' => trim(($complaint->admin_notes ? $complaint->admin_notes."\n" : '').$note),
                ]);

                $notifications->sendEscalationNotice($complaint, $matchedRule->escalate_to_role);
            }
        } catch (\Throwable $e) {
            Log::error('EscalateOverdueComplaints job failed: '.$e->getMessage());
        }
    }
}
