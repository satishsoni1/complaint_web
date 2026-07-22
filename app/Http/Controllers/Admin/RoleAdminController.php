<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Role;
use Illuminate\Http\Request;

class RoleAdminController extends Controller
{
    const PERMISSION_CATALOG = [
        'Dashboard' => [
            'view_dashboard', 'view_city_dashboard',
        ],
        'Complaints' => [
            'manage_complaints', 'view_all_complaints', 'view_assigned_complaints',
            'view_department_complaints', 'view_ward_complaints', 'escalate_complaint',
            'transfer_complaint', 'assign_complaint', 'assign_to_department', 'change_priority',
            'set_deadline', 'approve_completion', 'approve_closure', 'mark_complete',
            'update_progress', 'add_remark', 'request_material', 'update_complaint_status',
            'add_timeline_event', 'upload_media', 'upload_photo',
            'create_complaint', 'view_own_complaints', 'track_complaint', 'rate_complaint',
        ],
        'Reports & Analytics' => [
            'view_analytics', 'generate_reports', 'export_reports', 'view_officer_performance',
            'view_citizen_feedback', 'view_heatmap', 'view_department_report', 'view_local_report',
            'view_department_performance', 'view_ward_comparison', 'view_monthly_reports',
            'view_citizen_satisfaction', 'view_top_officers', 'view_ward_stats',
        ],
        'Management' => [
            'manage_users', 'manage_employees', 'manage_notifications', 'manage_settings', 'monitor_staff',
        ],
    ];

    public function index()
    {
        $roles = Role::orderBy('name')->get();

        return view('admin.roles.index', compact('roles'));
    }

    public function edit(int $id)
    {
        $role = Role::findOrFail($id);
        $catalog = self::PERMISSION_CATALOG;

        return view('admin.roles.edit', compact('role', 'catalog'));
    }

    public function update(Request $request, int $id)
    {
        $role = Role::findOrFail($id);

        if ($role->name === 'super_admin') {
            return back()->with('error', 'The super_admin role always has full access and cannot be edited.');
        }

        $request->validate(['permissions' => 'sometimes|array']);

        $old = ['permissions' => $role->permissions];
        $new = $request->permissions ?? [];

        $role->update(['permissions' => $new]);

        AuditLog::record('role_permissions_updated', $role, $old, ['permissions' => $new]);

        return redirect()->route('admin.roles.index')->with('success', 'Role permissions updated successfully');
    }
}
