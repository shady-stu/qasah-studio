<?php

namespace Database\Seeders;

use App\Models\NavigationItem;
use Illuminate\Database\Seeder;

class NavigationSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            // Header
            ['location' => 'header', 'label_ar' => 'الرئيسية', 'label_en' => 'Home', 'url' => '/', 'sort_order' => 1],
            ['location' => 'header', 'label_ar' => 'الخدمات', 'label_en' => 'Services', 'url' => '/services', 'sort_order' => 2],
            ['location' => 'header', 'label_ar' => 'عن قصّة', 'label_en' => 'About', 'url' => '/about', 'sort_order' => 3],
            ['location' => 'header', 'label_ar' => 'المدونة', 'label_en' => 'Blog', 'url' => '/blog', 'sort_order' => 4],
            ['location' => 'header', 'label_ar' => 'تواصل معنا', 'label_en' => 'Contact', 'url' => '/contact', 'sort_order' => 5],

            // Footer — quick links
            ['location' => 'footer_quick', 'label_ar' => 'احجز موعدك', 'label_en' => 'Book Now', 'url' => '/book', 'sort_order' => 1],
            ['location' => 'footer_quick', 'label_ar' => 'الخدمات', 'label_en' => 'Services', 'url' => '/services', 'sort_order' => 2],
            ['location' => 'footer_quick', 'label_ar' => 'عن قصّة', 'label_en' => 'About', 'url' => '/about', 'sort_order' => 3],
            ['location' => 'footer_quick', 'label_ar' => 'المدونة', 'label_en' => 'Blog', 'url' => '/blog', 'sort_order' => 4],
            ['location' => 'footer_quick', 'label_ar' => 'تواصل معنا', 'label_en' => 'Contact', 'url' => '/contact', 'sort_order' => 5],

            // Footer — legal
            ['location' => 'footer_legal', 'label_ar' => 'سياسة الخصوصية', 'label_en' => 'Privacy Policy', 'url' => '/privacy', 'sort_order' => 1],
            ['location' => 'footer_legal', 'label_ar' => 'الشروط وسياسة الحجز', 'label_en' => 'Terms & Booking Policy', 'url' => '/terms', 'sort_order' => 2],
        ];

        foreach ($rows as $row) {
            NavigationItem::query()->updateOrCreate(
                [
                    'location' => $row['location'],
                    'parent_id' => null,
                    'url' => $row['url'],
                ],
                [
                    'label_ar' => $row['label_ar'],
                    'label_en' => $row['label_en'],
                    'target' => 'self',
                    'sort_order' => $row['sort_order'],
                    'is_active' => true,
                ]
            );
        }
    }
}
