<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class UserAdminController extends Controller
{
    public function index(Request $request)
    {
        $query = User::with('role')->byRole('citizen')->latest();

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('phone', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%");
            });
        }
        if ($request->ward_no) $query->where('ward_no', $request->ward_no);
        if ($request->status !== null) $query->where('is_active', $request->status === 'active');

        $users = $query->paginate(25)->withQueryString();
        return view('admin.users.index', compact('users'));
    }

    public function show(int $id)
    {
        $user = User::with(['role', 'complaints.division', 'complaints.category'])->findOrFail($id);
        return view('admin.users.show', compact('user'));
    }

    public function toggle(int $id)
    {
        $user = User::findOrFail($id);
        $user->update(['is_active' => !$user->is_active]);
        return back()->with('success', 'User status updated');
    }
}
