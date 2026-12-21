<?php

namespace Database\Seeders;

use App\Models\Branch;
use Database\Seeders\Support\SeedMedia;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        $branches = [
            [
                'slug' => 'ramallah-main',
                'name_ar' => 'الفرع الرئيسي — رام الله',
                'name_en' => 'Main Branch — Ramallah',
                'city_ar' => 'رام الله',
                'city_en' => 'Ramallah',
                'address_ar' => 'شارع الماصيون، رام الله، فلسطين',
                'address_en' => 'Al-Masyoun Street, Ramallah, Palestine',
                'phone' => '+970590000001',
                'whatsapp' => '+970590000001',
                'email' => 'ramallah@qasahstudio.ps',
                'map_url' => 'https://maps.google.com/?q=Al-Masyoun+Street+Ramallah',
                'photo_key' => 'branch-ramallah',
                'sort_order' => 1,
            ],
            [
                'slug' => 'nablus-rafidia',
                'name_ar' => 'الفرع الثاني — نابلس',
                'name_en' => 'Branch 2 — Nablus',
                'city_ar' => 'نابلس',
                'city_en' => 'Nablus',
                'address_ar' => 'شارع رفيديا، نابلس، فلسطين',
                'address_en' => 'Rafidia Street, Nablus, Palestine',
                'phone' => '+970590000002',
                'whatsapp' => '+970590000002',
                'email' => 'nablus@qasahstudio.ps',
                'map_url' => 'https://maps.google.com/?q=Rafidia+Street+Nablus',
                'photo_key' => 'branch-nablus',
                'sort_order' => 2,
            ],
        ];

        foreach ($branches as $data) {
            Branch::query()->updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'name_ar' => $data['name_ar'],
                    'name_en' => $data['name_en'],
                    'city_ar' => $data['city_ar'],
                    'city_en' => $data['city_en'],
                    'address_ar' => $data['address_ar'],
                    'address_en' => $data['address_en'],
                    'phone' => $data['phone'],
                    'whatsapp' => $data['whatsapp'],
                    'email' => $data['email'],
                    'map_url' => $data['map_url'],
                    'photo_media_id' => SeedMedia::id($data['photo_key']),
                    'slot_interval_minutes' => 30,
                    'is_active' => true,
                    'sort_order' => $data['sort_order'],
                ]
            );
        }
    }
}
