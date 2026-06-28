<?php

namespace Database\Seeders;

use App\Models\Division;
use Illuminate\Database\Seeder;

class DivisionSeeder extends Seeder
{
    public function run(): void
    {
        $divisions = [
            ['name' => 'Sanitation Department', 'name_mr' => 'स्वच्छता विभाग', 'code' => 'SAN', 'color' => '#4CAF50', 'icon' => 'cleaning_services', 'sort_order' => 1],
            ['name' => 'Water Supply Department', 'name_mr' => 'पाणीपुरवठा विभाग', 'code' => 'WAT', 'color' => '#2196F3', 'icon' => 'water', 'sort_order' => 2],
            ['name' => 'Roads & Construction', 'name_mr' => 'रस्ते व बांधकाम विभाग', 'code' => 'ROD', 'color' => '#FF9800', 'icon' => 'construction', 'sort_order' => 3],
            ['name' => 'Health Department', 'name_mr' => 'आरोग्य विभाग', 'code' => 'HLT', 'color' => '#F44336', 'icon' => 'local_hospital', 'sort_order' => 4],
            ['name' => 'Garden Department', 'name_mr' => 'उद्यान विभाग', 'code' => 'GRD', 'color' => '#8BC34A', 'icon' => 'park', 'sort_order' => 5],
            ['name' => 'Electricity Department', 'name_mr' => 'वीज विभाग', 'code' => 'ELC', 'color' => '#FFC107', 'icon' => 'bolt', 'sort_order' => 6],
            ['name' => 'Tax Department', 'name_mr' => 'कर विभाग', 'code' => 'TAX', 'color' => '#9C27B0', 'icon' => 'receipt', 'sort_order' => 7],
            ['name' => 'Building & Planning', 'name_mr' => 'इमारत व नगर रचना', 'code' => 'BLD', 'color' => '#607D8B', 'icon' => 'apartment', 'sort_order' => 8],
        ];

        foreach ($divisions as $d) {
            Division::updateOrCreate(['code' => $d['code']], array_merge($d, ['is_active' => true]));
        }
    }
}
