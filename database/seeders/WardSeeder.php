<?php

namespace Database\Seeders;

use App\Models\Ward;
use Illuminate\Database\Seeder;

class WardSeeder extends Seeder
{
    public function run(): void
    {
        $wards = [
            ['name' => 'Ward 1 - Rajaram Nagar', 'name_mr' => 'प्रभाग १ - राजाराम नगर', 'ward_no' => '1', 'zone' => 'North Zone', 'population' => 18500],
            ['name' => 'Ward 2 - Ram Nagar', 'name_mr' => 'प्रभाग २ - राम नगर', 'ward_no' => '2', 'zone' => 'North Zone', 'population' => 21200],
            ['name' => 'Ward 3 - Malkapur Road', 'name_mr' => 'प्रभाग ३ - मलकापूर रोड', 'ward_no' => '3', 'zone' => 'East Zone', 'population' => 19800],
            ['name' => 'Ward 4 - Rajapeth', 'name_mr' => 'प्रभाग ४ - राजापेठ', 'ward_no' => '4', 'zone' => 'East Zone', 'population' => 23100],
            ['name' => 'Ward 5 - Tapowan', 'name_mr' => 'प्रभाग ५ - तपोवन', 'ward_no' => '5', 'zone' => 'South Zone', 'population' => 17600],
            ['name' => 'Ward 6 - Shivaji Nagar', 'name_mr' => 'प्रभाग ६ - शिवाजी नगर', 'ward_no' => '6', 'zone' => 'South Zone', 'population' => 20400],
            ['name' => 'Ward 7 - Ashok Nagar', 'name_mr' => 'प्रभाग ७ - अशोक नगर', 'ward_no' => '7', 'zone' => 'West Zone', 'population' => 16900],
            ['name' => 'Ward 8 - Ranpise Nagar', 'name_mr' => 'प्रभाग ८ - रणपिसे नगर', 'ward_no' => '8', 'zone' => 'West Zone', 'population' => 22300],
            ['name' => 'Ward 9 - Dabki Road', 'name_mr' => 'प्रभाग ९ - दाबकी रोड', 'ward_no' => '9', 'zone' => 'Central Zone', 'population' => 19500],
            ['name' => 'Ward 10 - Kaulkhed', 'name_mr' => 'प्रभाग १० - कौळखेड', 'ward_no' => '10', 'zone' => 'Central Zone', 'population' => 18100],
        ];

        foreach ($wards as $ward) {
            Ward::updateOrCreate(
                ['ward_no' => $ward['ward_no']],
                array_merge($ward, ['is_active' => true])
            );
        }
    }
}
