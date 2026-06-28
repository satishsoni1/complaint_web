<?php

namespace Database\Seeders;

use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\ComplaintTimeline;
use App\Models\Division;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Seeder;

class ComplaintSeeder extends Seeder
{
    public function run(): void
    {
        $citizens = User::byRole('citizen')->get();
        $divisions = Division::with('categories')->get()->filter(fn($d) => $d->categories->isNotEmpty())->values();
        $employees = Employee::active()->get();

        if ($citizens->isEmpty() || $divisions->isEmpty() || $employees->isEmpty()) {
            $this->command->warn('Skipping complaint seeding: insufficient data');
            return;
        }

        $statuses = ['pending', 'assigned', 'in_progress', 'resolved', 'resolved', 'resolved', 'closed', 'rejected'];
        $locations = [
            'Shantinagar, Ward No. 07', 'Gandhi Nagar', 'Nehru Chowk', 'Gandhi Chowk',
            'Shivaji Nagar', 'Rajiv Gandhi Colony', 'Ambedkar Nagar', 'Patel Nagar',
            'Laxmi Colony', 'Sai Nagar', 'Ram Nagar, Ward No. 12', 'Ganesh Colony',
        ];
        $wards = ['01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11', '12', '13', '14', '15'];
        $priorities = ['low', 'medium', 'medium', 'high', 'critical'];

        $descriptions = [
            'Garbage has not been collected from our area for the past 5 days. Foul smell is spreading.',
            'The dustbins on the main road are completely overflowing. Urgent action needed.',
            'Sweepers have not come to our street for the past week. Road is very dirty.',
            'There is a large pothole on the main road near the school. Accident risk is very high.',
            'Water supply has been completely cut off for 3 days. Residents are facing severe hardship.',
            'The street light near the bus stop has not been working for 2 weeks. Safety concern at night.',
            'Open drain near our colony is causing waterlogging and mosquito breeding.',
            'Public toilet near market is very dirty. Health hazard for citizens.',
            'Water pipe near temple is leaking continuously. Water wastage and road damage.',
            'Stray dogs are attacking residents near park. Child was bitten yesterday.',
        ];

        $year = date('Y');
        $usedNos = [];

        for ($i = 0; $i < 150; $i++) {
            $division = $divisions->random();
            $category = $division->categories->random();
            $citizen = $citizens->random();
            $status = $statuses[array_rand($statuses)];
            $employee = $employees->where('division_id', $division->id)->first() ?? $employees->random();
            $daysAgo = rand(1, 180);
            $createdAt = now()->subDays($daysAgo)->subHours(rand(0, 23));

            do {
                $num = rand(10000, 99999);
                $complaintNo = 'CMP' . $year . $num;
            } while (in_array($complaintNo, $usedNos));
            $usedNos[] = $complaintNo;

            $resolvedAt = null;
            $assignedAt = null;
            $closedAt = null;

            if (in_array($status, ['assigned', 'in_progress', 'resolved', 'closed'])) {
                $assignedAt = $createdAt->copy()->addHours(rand(1, 6));
            }
            if (in_array($status, ['resolved', 'closed'])) {
                $resolvedAt = $assignedAt ? $assignedAt->copy()->addHours(rand(4, 72)) : $createdAt->copy()->addHours(rand(8, 72));
            }
            if ($status === 'closed') {
                $closedAt = $resolvedAt ? $resolvedAt->copy()->addHours(rand(1, 24)) : null;
            }

            $complaint = Complaint::create([
                'complaint_no' => $complaintNo,
                'user_id' => $citizen->id,
                'division_id' => $division->id,
                'category_id' => $category->id,
                'assigned_to' => in_array($status, ['assigned', 'in_progress', 'resolved', 'closed']) ? $employee->id : null,
                'description' => $descriptions[array_rand($descriptions)],
                'location' => $locations[array_rand($locations)],
                'ward_no' => $wards[array_rand($wards)],
                'status' => $status,
                'priority' => $priorities[array_rand($priorities)],
                'rating' => in_array($status, ['resolved', 'closed']) ? rand(3, 5) : null,
                'assigned_at' => $assignedAt,
                'resolved_at' => $resolvedAt,
                'closed_at' => $closedAt,
                'due_at' => $createdAt->copy()->addHours($category->sla_hours),
                'created_at' => $createdAt,
                'updated_at' => $resolvedAt ?? $assignedAt ?? $createdAt,
            ]);

            // Add timelines
            $this->addTimelines($complaint, $createdAt, $assignedAt, $resolvedAt, $closedAt, $employee);
        }
    }

    private function addTimelines(Complaint $complaint, $createdAt, $assignedAt, $resolvedAt, $closedAt, $employee): void
    {
        ComplaintTimeline::create([
            'complaint_id' => $complaint->id,
            'title' => 'Complaint Registered',
            'title_mr' => 'तक्रार नोंदवली',
            'description' => 'Your complaint has been successfully registered.',
            'description_mr' => 'आपली तक्रार यशस्वीरित्या नोंदवली गेली आहे.',
            'status' => 'pending',
            'actor_type' => 'system',
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        if ($assignedAt) {
            ComplaintTimeline::create([
                'complaint_id' => $complaint->id,
                'created_by' => $employee->user_id,
                'title' => 'Complaint Assigned',
                'title_mr' => 'विभागाकडे पाठवली',
                'description' => "Assigned to {$employee->designation}",
                'description_mr' => 'कर्मचाऱ्याकडे सोपवली',
                'status' => 'assigned',
                'actor_type' => 'admin',
                'created_at' => $assignedAt,
                'updated_at' => $assignedAt,
            ]);

            ComplaintTimeline::create([
                'complaint_id' => $complaint->id,
                'created_by' => $employee->user_id,
                'title' => 'Inspection Started',
                'title_mr' => 'प्रत्यक्ष तपासणी सुरू',
                'description' => 'Physical inspection of the complaint has started.',
                'description_mr' => 'तक्रारीची प्रत्यक्ष तपासणी सुरू झाली आहे.',
                'status' => 'in_progress',
                'actor_type' => 'employee',
                'created_at' => $assignedAt->copy()->addHours(rand(1, 4)),
                'updated_at' => $assignedAt->copy()->addHours(rand(1, 4)),
            ]);
        }

        if ($resolvedAt) {
            ComplaintTimeline::create([
                'complaint_id' => $complaint->id,
                'created_by' => $employee->user_id,
                'title' => 'Complaint Resolved',
                'title_mr' => 'तक्रार निकाली काढली',
                'description' => 'The issue has been resolved successfully.',
                'description_mr' => 'समस्या यशस्वीरित्या सोडवण्यात आली आहे.',
                'status' => 'resolved',
                'actor_type' => 'employee',
                'created_at' => $resolvedAt,
                'updated_at' => $resolvedAt,
            ]);
        }

        if ($closedAt) {
            ComplaintTimeline::create([
                'complaint_id' => $complaint->id,
                'title' => 'Complaint Closed',
                'title_mr' => 'तक्रार बंद',
                'description' => 'Complaint has been closed.',
                'description_mr' => 'तक्रार बंद करण्यात आली आहे.',
                'status' => 'closed',
                'actor_type' => 'system',
                'created_at' => $closedAt,
                'updated_at' => $closedAt,
            ]);
        }
    }
}
