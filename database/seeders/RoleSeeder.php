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
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['name' => $role['name']], $role);
        }
    }
}
