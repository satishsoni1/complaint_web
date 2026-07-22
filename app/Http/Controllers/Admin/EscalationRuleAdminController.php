<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Division;
use App\Models\EscalationRule;
use App\Models\Role;
use Illuminate\Http\Request;

class EscalationRuleAdminController extends Controller
{
    public function index(Request $request)
    {
        $query = EscalationRule::with('division')->latest();

        if ($request->division_id) {
            $query->where('division_id', $request->division_id);
        }
        if ($request->is_active !== null && $request->is_active !== '') {
            $query->where('is_active', $request->is_active);
        }

        $rules = $query->paginate(20)->withQueryString();
        $divisions = Division::active()->get();

        return view('admin.escalation-rules.index', compact('rules', 'divisions'));
    }

    public function create()
    {
        $divisions = Division::active()->get();
        $roles = Role::whereNotIn('name', ['citizen'])->orderBy('name')->pluck('name');

        return view('admin.escalation-rules.create', compact('divisions', 'roles'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'division_id' => 'sometimes|nullable|exists:divisions,id',
            'priority' => 'sometimes|nullable|in:low,medium,high,critical',
            'sla_breach_hours' => 'required|integer|min:1',
            'escalate_to_role' => 'required|string|max:50',
        ]);

        $rule = EscalationRule::create([
            'division_id' => $request->division_id,
            'priority' => $request->priority,
            'sla_breach_hours' => $request->sla_breach_hours,
            'escalate_to_role' => $request->escalate_to_role,
            'is_active' => true,
        ]);

        AuditLog::record('escalation_rule_created', $rule, [], $rule->toArray());

        return redirect()->route('admin.escalation-rules.index')->with('success', 'Escalation rule created successfully');
    }

    public function edit(int $id)
    {
        $rule = EscalationRule::findOrFail($id);
        $divisions = Division::active()->get();
        $roles = Role::whereNotIn('name', ['citizen'])->orderBy('name')->pluck('name');

        return view('admin.escalation-rules.edit', compact('rule', 'divisions', 'roles'));
    }

    public function update(Request $request, int $id)
    {
        $rule = EscalationRule::findOrFail($id);

        $request->validate([
            'division_id' => 'sometimes|nullable|exists:divisions,id',
            'priority' => 'sometimes|nullable|in:low,medium,high,critical',
            'sla_breach_hours' => 'required|integer|min:1',
            'escalate_to_role' => 'required|string|max:50',
            'is_active' => 'sometimes|boolean',
        ]);

        $old = $rule->toArray();

        $rule->update([
            'division_id' => $request->division_id,
            'priority' => $request->priority,
            'sla_breach_hours' => $request->sla_breach_hours,
            'escalate_to_role' => $request->escalate_to_role,
            'is_active' => $request->boolean('is_active', $rule->is_active),
        ]);

        AuditLog::record('escalation_rule_updated', $rule, $old, $rule->toArray());

        return redirect()->route('admin.escalation-rules.index')->with('success', 'Escalation rule updated successfully');
    }

    public function destroy(int $id)
    {
        $rule = EscalationRule::findOrFail($id);
        AuditLog::record('escalation_rule_deleted', $rule, $rule->toArray());
        $rule->delete();

        return redirect()->route('admin.escalation-rules.index')->with('success', 'Escalation rule removed');
    }
}
