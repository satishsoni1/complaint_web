<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Ward;
use Illuminate\Http\Request;

class WardAdminController extends Controller
{
    public function index(Request $request)
    {
        $query = Ward::query()->orderBy('ward_no');

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                    ->orWhere('ward_no', 'like', "%{$request->search}%");
            });
        }

        $wards = $query->paginate(20)->withQueryString();

        return view('admin.wards.index', compact('wards'));
    }

    public function create()
    {
        return view('admin.wards.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'name_mr' => 'sometimes|nullable|string|max:100',
            'ward_no' => 'required|string|max:10|unique:wards,ward_no',
            'zone' => 'sometimes|nullable|string|max:100',
            'population' => 'sometimes|nullable|integer|min:0',
        ]);

        $ward = Ward::create([
            'name' => $request->name,
            'name_mr' => $request->name_mr,
            'ward_no' => $request->ward_no,
            'zone' => $request->zone,
            'population' => $request->population,
            'is_active' => true,
        ]);

        AuditLog::record('ward_created', $ward, [], $ward->toArray());

        return redirect()->route('admin.wards.index')->with('success', 'Ward created successfully');
    }

    public function edit(int $id)
    {
        $ward = Ward::findOrFail($id);

        return view('admin.wards.edit', compact('ward'));
    }

    public function update(Request $request, int $id)
    {
        $ward = Ward::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:100',
            'name_mr' => 'sometimes|nullable|string|max:100',
            'ward_no' => 'required|string|max:10|unique:wards,ward_no,'.$ward->id,
            'zone' => 'sometimes|nullable|string|max:100',
            'population' => 'sometimes|nullable|integer|min:0',
            'is_active' => 'sometimes|boolean',
        ]);

        $old = $ward->toArray();

        $ward->update([
            'name' => $request->name,
            'name_mr' => $request->name_mr,
            'ward_no' => $request->ward_no,
            'zone' => $request->zone,
            'population' => $request->population,
            'is_active' => $request->boolean('is_active', $ward->is_active),
        ]);

        AuditLog::record('ward_updated', $ward, $old, $ward->toArray());

        return redirect()->route('admin.wards.index')->with('success', 'Ward updated successfully');
    }

    public function destroy(int $id)
    {
        $ward = Ward::findOrFail($id);
        AuditLog::record('ward_deleted', $ward, $ward->toArray());
        $ward->delete();

        return redirect()->route('admin.wards.index')->with('success', 'Ward removed');
    }
}
