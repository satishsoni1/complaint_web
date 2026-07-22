<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => 'super_admin',
                'guard_name' => 'web',
                'permissions' => ['*'],
            ],
            [
                'name' => 'admin',
                'guard_name' => 'web',
                'permissions' => [
                    'view_dashboard', 'manage_complaints', 'manage_users',
                    'manage_employees', 'view_analytics', 'generate_reports',
                    'manage_notifications', 'manage_settings',
                ],
            ],
            [
                'name' => 'employee',
                'guard_name' => 'web',
                'permissions' => [
                    'view_assigned_complaints', 'update_complaint_status',
                    'add_timeline_event', 'upload_media',
                ],
            ],
            [
                'name' => 'citizen',
                'guard_name' => 'web',
                'permissions' => [
                    'create_complaint', 'view_own_complaints',
                    'track_complaint', 'rate_complaint',
                ],
            ],
            [
                'name' => 'chief_officer',
                'guard_name' => 'web',
                'permissions' => [
                    'view_dashboard', 'view_all_complaints', 'escalate_complaint', 'transfer_complaint',
                    'view_officer_performance', 'view_citizen_feedback', 'view_heatmap',
                    'generate_reports', 'approve_closure', 'export_reports',
                ],
            ],
            [
                'name' => 'department_head',
                'guard_name' => 'web',
                'permissions' => [
                    'view_department_complaints', 'assign_complaint', 'change_priority', 'set_deadline',
                    'monitor_staff', 'approve_completion', 'view_department_report',
                ],
            ],
            [
                'name' => 'field_officer',
                'guard_name' => 'web',
                'permissions' => [
                    'view_assigned_complaints', 'upload_photo', 'update_progress',
                    'add_remark', 'mark_complete', 'request_material',
                ],
            ],
            [
                'name' => 'ward_officer',
                'guard_name' => 'web',
                'permissions' => [
                    'view_ward_complaints', 'view_ward_stats', 'assign_to_department', 'view_local_report',
                ],
            ],
            [
                'name' => 'mayor',
                'guard_name' => 'web',
                'permissions' => [
                    'view_city_dashboard', 'view_department_performance', 'view_ward_comparison',
                    'view_monthly_reports', 'view_citizen_satisfaction', 'view_top_officers',
                ],
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['name' => $role['name']], $role);
        }
    }
}
