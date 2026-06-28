<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class EmployeeAdminController extends Controller
{
    public function index(Request $request)
    {
        $query = Employee::with(['user', 'division'])->latest();
        if ($request->division_id) $query->where('division_id', $request->division_id);
        if ($request->search) {
            $query->whereHas('user', fn($q) => $q->where('name', 'like', "%{$request->search}%")
                ->orWhere('phone', 'like', "%{$request->search}%"));
        }

        $employees = $query->paginate(20)->withQueryString();
        $divisions = Division::active()->get();
        return view('admin.employees.index', compact('employees', 'divisions'));
    }

    public function show(int $id)
    {
        $employee = Employee::with(['user', 'division', 'assignedComplaints.category'])->findOrFail($id);
        return view('admin.employees.show', compact('employee'));
    }

    public function create()
    {
        $divisions = Division::active()->get();
        return view('admin.employees.create', compact('divisions'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'phone' => 'required|digits:10|unique:users,phone',
            'email' => 'sometimes|email|unique:users,email',
            'division_id' => 'required|exists:divisions,id',
            'designation' => 'required|string|max:100',
            'employee_code' => 'required|string|unique:employees,employee_code',
        ]);

        DB::transaction(function () use ($request) {
            $role = Role::where('name', 'employee')->first();
            $user = User::create([
                'name' => $request->name,
                'phone' => $request->phone,
                'email' => $request->email,
                'role_id' => $role->id,
                'is_active' => true,
                'is_verified' => true,
                'password' => Hash::make('Employee@123'),
            ]);

            Employee::create([
                'user_id' => $user->id,
                'division_id' => $request->division_id,
                'employee_code' => $request->employee_code,
                'designation' => $request->designation,
                'designation_mr' => $request->designation_mr,
                'is_active' => true,
                'joined_at' => now(),
            ]);
        });

        return redirect()->route('admin.employees.index')->with('success', 'Employee created successfully');
    }

    public function destroy(int $id)
    {
        Employee::findOrFail($id)->delete();
        return redirect()->route('admin.employees.index')->with('success', 'Employee removed');
    }

    public function toggle(int $id)
    {
        $employee = Employee::with('user')->findOrFail($id);
        $employee->update(['is_active' => !$employee->is_active]);
        $employee->user->update(['is_active' => !$employee->user->is_active]);
        return back()->with('success', 'Employee status updated');
    }
}
