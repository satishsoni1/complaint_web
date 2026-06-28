<?php

namespace Database\Seeders;

use App\Models\ComplaintCategory;
use App\Models\Division;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ComplaintCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'SAN' => [
                ['name' => 'Garbage not collected', 'name_mr' => 'कचरा उचलला जात नाही', 'priority' => 2, 'sla' => 24],
                ['name' => 'Overflowing dustbins', 'name_mr' => 'कचऱ्याचे डबे भरले आहेत', 'priority' => 3, 'sla' => 12],
                ['name' => 'Sweepers not coming', 'name_mr' => 'स्वच्छता कर्मचारी येत नाहीत', 'priority' => 2, 'sla' => 48],
                ['name' => 'Dirty public toilets', 'name_mr' => 'सार्वजनिक शौचालय अस्वच्छता', 'priority' => 3, 'sla' => 12],
                ['name' => 'Illegal dumping', 'name_mr' => 'बेकायदेशीर कचरा टाकणे', 'priority' => 2, 'sla' => 48],
            ],
            'WAT' => [
                ['name' => 'No water supply', 'name_mr' => 'पाणीपुरवठा होत नाही', 'priority' => 3, 'sla' => 12],
                ['name' => 'Water pipe leakage', 'name_mr' => 'पाणी पाईप गळती', 'priority' => 3, 'sla' => 8],
                ['name' => 'Dirty water supply', 'name_mr' => 'घाण पाण्याचा पुरवठा', 'priority' => 3, 'sla' => 12],
                ['name' => 'Low water pressure', 'name_mr' => 'पाण्याचा दाब कमी', 'priority' => 2, 'sla' => 48],
                ['name' => 'Water meter issue', 'name_mr' => 'पाणी मीटर समस्या', 'priority' => 1, 'sla' => 72],
            ],
            'ROD' => [
                ['name' => 'Potholes on road', 'name_mr' => 'रस्त्यावर खड्डे आहेत', 'priority' => 3, 'sla' => 48],
                ['name' => 'Road damage', 'name_mr' => 'रस्ता खराब', 'priority' => 2, 'sla' => 72],
                ['name' => 'Street light not working', 'name_mr' => 'रस्त्यावरील दिवे बंद', 'priority' => 2, 'sla' => 24],
                ['name' => 'Broken pavement', 'name_mr' => 'फुटपाथ खराब', 'priority' => 1, 'sla' => 96],
                ['name' => 'Drainage blockage', 'name_mr' => 'नाली बंद', 'priority' => 3, 'sla' => 24],
            ],
            'HLT' => [
                ['name' => 'Stray dogs menace', 'name_mr' => 'भटकी कुत्री समस्या', 'priority' => 3, 'sla' => 24],
                ['name' => 'Mosquito breeding', 'name_mr' => 'डासांची पैदास', 'priority' => 2, 'sla' => 48],
                ['name' => 'Stagnant water', 'name_mr' => 'साचलेले पाणी', 'priority' => 2, 'sla' => 24],
                ['name' => 'Food adulteration', 'name_mr' => 'अन्न भेसळ', 'priority' => 3, 'sla' => 12],
            ],
            'GRD' => [
                ['name' => 'Garden not maintained', 'name_mr' => 'उद्यान देखभाल होत नाही', 'priority' => 1, 'sla' => 96],
                ['name' => 'Tree fallen on road', 'name_mr' => 'रस्त्यावर झाड पडले', 'priority' => 3, 'sla' => 4],
                ['name' => 'Damaged play equipment', 'name_mr' => 'खेळाची साधने खराब', 'priority' => 2, 'sla' => 72],
            ],
            'ELC' => [
                ['name' => 'Street light not working', 'name_mr' => 'दिवे काम करत नाहीत', 'priority' => 2, 'sla' => 24],
                ['name' => 'Wire hanging loose', 'name_mr' => 'तार लोंबकळत आहे', 'priority' => 3, 'sla' => 4],
                ['name' => 'Power outage', 'name_mr' => 'वीज खंडित', 'priority' => 3, 'sla' => 8],
            ],
        ];

        $divisions = Division::all()->keyBy('code');

        foreach ($categories as $code => $cats) {
            if (!isset($divisions[$code])) continue;
            $division = $divisions[$code];

            foreach ($cats as $i => $cat) {
                ComplaintCategory::updateOrCreate(
                    ['slug' => Str::slug($cat['name'])],
                    [
                        'division_id' => $division->id,
                        'name' => $cat['name'],
                        'name_mr' => $cat['name_mr'],
                        'slug' => Str::slug($cat['name']),
                        'default_priority' => $cat['priority'],
                        'sla_hours' => $cat['sla'],
                        'is_active' => true,
                        'sort_order' => $i + 1,
                    ]
                );
            }
        }
    }
}
