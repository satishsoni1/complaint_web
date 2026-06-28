<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $superAdminRole = Role::where('name', 'super_admin')->first();
        $adminRole = Role::where('name', 'admin')->first();
        $employeeRole = Role::where('name', 'employee')->first();
        $citizenRole = Role::where('name', 'citizen')->first();

        // Super Admin
        User::updateOrCreate(['phone' => '9000000001'], [
            'name' => 'Super Admin',
            'name_mr' => 'सुपर प्रशासक',
            'email' => 'superadmin@compaint.app',
            'phone' => '9000000001',
            'role_id' => $superAdminRole->id,
            'is_active' => true,
            'is_verified' => true,
            'password' => Hash::make('Admin@123'),
        ]);

        // Admin
        User::updateOrCreate(['phone' => '9000000002'], [
            'name' => 'Municipal Admin',
            'name_mr' => 'नगरपरिषद प्रशासक',
            'email' => 'admin@compaint.app',
            'phone' => '9000000002',
            'role_id' => $adminRole->id,
            'is_active' => true,
            'is_verified' => true,
            'password' => Hash::make('Admin@123'),
        ]);

        // Employees
        $employeeData = [
            ['name' => 'Suresh Patil', 'name_mr' => 'सुरेश पाटील', 'phone' => '9100000001', 'email' => 'suresh@compaint.app'],
            ['name' => 'Priya Sharma', 'name_mr' => 'प्रिया शर्मा', 'phone' => '9100000002', 'email' => 'priya@compaint.app'],
            ['name' => 'Ramesh Shinde', 'name_mr' => 'रमेश शिंदे', 'phone' => '9100000003', 'email' => 'ramesh@compaint.app'],
            ['name' => 'Anita Desai', 'name_mr' => 'अनिता देसाई', 'phone' => '9100000004', 'email' => 'anita@compaint.app'],
            ['name' => 'Vijay Kulkarni', 'name_mr' => 'विजय कुलकर्णी', 'phone' => '9100000005', 'email' => 'vijay@compaint.app'],
            ['name' => 'Sunita More', 'name_mr' => 'सुनिता मोरे', 'phone' => '9100000006', 'email' => 'sunita@compaint.app'],
            ['name' => 'Anil Jadhav', 'name_mr' => 'अनिल जाधव', 'phone' => '9100000007', 'email' => 'anil@compaint.app'],
            ['name' => 'Meena Gaikwad', 'name_mr' => 'मीना गायकवाड', 'phone' => '9100000008', 'email' => 'meena@compaint.app'],
        ];

        foreach ($employeeData as $emp) {
            User::updateOrCreate(['phone' => $emp['phone']], array_merge($emp, [
                'role_id' => $employeeRole->id,
                'is_active' => true,
                'is_verified' => true,
                'password' => Hash::make('Employee@123'),
            ]));
        }

        // Citizens
        $citizenData = [
            ['name' => 'Rohan Deshmukh', 'name_mr' => 'रोहन देशमुख', 'phone' => '9876543210', 'ward_no' => '07'],
            ['name' => 'Priti Sawant', 'name_mr' => 'प्रीती सावंत', 'phone' => '9876543211', 'ward_no' => '12'],
            ['name' => 'Sachin Bhosale', 'name_mr' => 'सचिन भोसले', 'phone' => '9876543212', 'ward_no' => '03'],
            ['name' => 'Kavita Naik', 'name_mr' => 'कविता नाईक', 'phone' => '9876543213', 'ward_no' => '09'],
            ['name' => 'Prakash Pawar', 'name_mr' => 'प्रकाश पवार', 'phone' => '9876543214', 'ward_no' => '15'],
            ['name' => 'Sneha Mahajan', 'name_mr' => 'स्नेहा महाजन', 'phone' => '9876543215', 'ward_no' => '02'],
            ['name' => 'Rahul Tarte', 'name_mr' => 'राहुल तारटे', 'phone' => '9876543216', 'ward_no' => '11'],
            ['name' => 'Pooja Kamble', 'name_mr' => 'पूजा कांबळे', 'phone' => '9876543217', 'ward_no' => '06'],
            ['name' => 'Sanjay Mane', 'name_mr' => 'संजय माने', 'phone' => '9876543218', 'ward_no' => '08'],
            ['name' => 'Deepa Wagh', 'name_mr' => 'दीपा वाघ', 'phone' => '9876543219', 'ward_no' => '14'],
        ];

        foreach ($citizenData as $citizen) {
            User::updateOrCreate(['phone' => $citizen['phone']], array_merge($citizen, [
                'role_id' => $citizenRole->id,
                'is_active' => true,
                'is_verified' => true,
                'password' => Hash::make('Citizen@123'),
            ]));
        }
    }
}
