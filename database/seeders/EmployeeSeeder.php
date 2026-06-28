<?php

namespace Database\Seeders;

use App\Models\Division;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Seeder;

class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        $divisions = Division::all()->keyBy('code');
        $employees = User::byRole('employee')->get();

        $assignments = [
            ['code' => 'SAN', 'designation' => 'Sanitation Inspector', 'designation_mr' => 'स्वच्छता निरीक्षक'],
            ['code' => 'SAN', 'designation' => 'Sanitation Supervisor', 'designation_mr' => 'स्वच्छता पर्यवेक्षक'],
            ['code' => 'WAT', 'designation' => 'Water Supply Engineer', 'designation_mr' => 'पाणीपुरवठा अभियंता'],
            ['code' => 'ROD', 'designation' => 'Roads Inspector', 'designation_mr' => 'रस्ते निरीक्षक'],
            ['code' => 'HLT', 'designation' => 'Health Officer', 'designation_mr' => 'आरोग्य अधिकारी'],
            ['code' => 'GRD', 'designation' => 'Garden Supervisor', 'designation_mr' => 'उद्यान पर्यवेक्षक'],
            ['code' => 'ELC', 'designation' => 'Electrical Inspector', 'designation_mr' => 'वीज निरीक्षक'],
            ['code' => 'WAT', 'designation' => 'Water Plumber', 'designation_mr' => 'पाणी प्लंबर'],
        ];

        foreach ($employees as $index => $user) {
            $assign = $assignments[$index] ?? $assignments[0];
            $division = $divisions[$assign['code']] ?? $divisions->first();

            Employee::updateOrCreate(['user_id' => $user->id], [
                'user_id' => $user->id,
                'division_id' => $division->id,
                'employee_code' => 'EMP' . str_pad($index + 1, 4, '0', STR_PAD_LEFT),
                'designation' => $assign['designation'],
                'designation_mr' => $assign['designation_mr'],
                'is_active' => true,
                'joined_at' => now()->subMonths(rand(6, 48)),
            ]);
        }

        // Set division heads
        $divisionUserMap = [
            'SAN' => 0, 'WAT' => 2, 'ROD' => 3,
            'HLT' => 4, 'GRD' => 5, 'ELC' => 6,
        ];

        foreach ($divisionUserMap as $code => $idx) {
            if (isset($divisions[$code]) && isset($employees[$idx])) {
                $divisions[$code]->update(['head_id' => $employees[$idx]->id]);
            }
        }
    }
}
