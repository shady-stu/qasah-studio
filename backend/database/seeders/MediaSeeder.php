<?php

namespace Database\Seeders;

use App\Models\Media;
use App\Models\User;
use Database\Seeders\Support\SeedImageFactory;
use Database\Seeders\Support\SeedMedia;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class MediaSeeder extends Seeder
{
    public function run(): void
    {
        SeedMedia::flush();

        $disk = Storage::disk('public');
        $uploaderId = User::query()->where('role', 'admin')->orderBy('id')->value('id');

        foreach ($this->definitions() as $key => $def) {
            $path = 'media/seed/'.$key.'.jpg';

            if (! $disk->exists($path)) {
                $bytes = SeedImageFactory::render(
                    $key,
                    $def['w'],
                    $def['h'],
                    $def['motif'],
                    SeedImageFactory::color($def['from']),
                    SeedImageFactory::color($def['to']),
                    $def['accent'] ?? 'gold'
                );
                $disk->put($path, $bytes);
            }

            $size = (int) ($disk->size($path) ?: 0);

            $media = Media::query()->updateOrCreate(
                ['path' => $path],
                [
                    'disk' => 'public',
                    'file_name' => $key.'.jpg',
                    'original_name' => $key.'.jpg',
                    'mime_type' => 'image/jpeg',
                    'extension' => 'jpg',
                    'size_bytes' => $size,
                    'width' => $def['w'],
                    'height' => $def['h'],
                    'alt_ar' => $def['alt_ar'],
                    'alt_en' => $def['alt_en'],
                    'title' => $def['title'],
                    'uploaded_by' => $uploaderId,
                ]
            );

            SeedMedia::set($key, $media->id);
        }
    }

    /**
     * @return array<string, array{w:int,h:int,motif:string,from:string,to:string,accent?:string,alt_ar:string,alt_en:string,title:string}>
     */
    private function definitions(): array
    {
        return [
            'logo' => ['w' => 512, 'h' => 512, 'motif' => 'logo', 'from' => 'green', 'to' => 'ink', 'accent' => 'gold', 'alt_ar' => 'شعار قصّة ستوديو', 'alt_en' => 'Qasah Studio logo', 'title' => 'شعار قصّة ستوديو'],
            'hero' => ['w' => 1600, 'h' => 1000, 'motif' => 'arcs', 'from' => 'green', 'to' => 'ink', 'accent' => 'gold', 'alt_ar' => 'جلسة حلاقة في قصّة ستوديو', 'alt_en' => 'A grooming session at Qasah Studio', 'title' => 'الواجهة الرئيسية'],
            'branch-ramallah' => ['w' => 1200, 'h' => 800, 'motif' => 'bands', 'from' => 'green', 'to' => 'charcoal', 'accent' => 'gold', 'alt_ar' => 'الفرع الرئيسي — رام الله', 'alt_en' => 'Main Branch — Ramallah', 'title' => 'الفرع الرئيسي — رام الله'],
            'branch-nablus' => ['w' => 1200, 'h' => 800, 'motif' => 'stripes', 'from' => 'charcoal', 'to' => 'green', 'accent' => 'vermilion', 'alt_ar' => 'الفرع الثاني — نابلس', 'alt_en' => 'Branch 2 — Nablus', 'title' => 'الفرع الثاني — نابلس'],

            'barber-tariq' => ['w' => 800, 'h' => 1000, 'motif' => 'portrait', 'from' => 'green', 'to' => 'ink', 'accent' => 'gold', 'alt_ar' => 'طارق الخطيب — حلّاق رئيسي', 'alt_en' => 'Tariq Al-Khatib — Master Barber', 'title' => 'طارق الخطيب'],
            'barber-kareem' => ['w' => 800, 'h' => 1000, 'motif' => 'portrait', 'from' => 'charcoal', 'to' => 'green', 'accent' => 'vermilion', 'alt_ar' => 'كريم منصور — قصّات كلاسيكية وهندسة اللحية', 'alt_en' => 'Kareem Mansour — Classic Cuts & Beard Architecture', 'title' => 'كريم منصور'],
            'barber-omar' => ['w' => 800, 'h' => 1000, 'motif' => 'portrait', 'from' => 'green_soft', 'to' => 'charcoal', 'accent' => 'gold', 'alt_ar' => 'عمر درويش — أخصائي باقات العريس', 'alt_en' => 'Omar Darwish — Groom Packages Specialist', 'title' => 'عمر درويش'],
            'barber-yousef' => ['w' => 800, 'h' => 1000, 'motif' => 'portrait', 'from' => 'sage', 'to' => 'green', 'accent' => 'cream', 'alt_ar' => 'يوسف ناصر — تصفيف عصري وقصّات الأطفال', 'alt_en' => 'Yousef Nasser — Modern Styling & Kids Haircuts', 'title' => 'يوسف ناصر'],

            'classic-haircut' => ['w' => 1000, 'h' => 750, 'motif' => 'ring', 'from' => 'green', 'to' => 'charcoal', 'accent' => 'gold', 'alt_ar' => 'قصّة كلاسيكية', 'alt_en' => 'Classic Haircut', 'title' => 'قصّة كلاسيكية'],
            'skin-fade' => ['w' => 1000, 'h' => 750, 'motif' => 'stripes', 'from' => 'ink', 'to' => 'green_soft', 'accent' => 'gold', 'alt_ar' => 'فيد ناعم', 'alt_en' => 'Skin Fade', 'title' => 'فيد ناعم'],
            'kids-haircut' => ['w' => 1000, 'h' => 750, 'motif' => 'arcs', 'from' => 'sage', 'to' => 'green', 'accent' => 'cream', 'alt_ar' => 'قصّة أطفال', 'alt_en' => 'Kids Haircut', 'title' => 'قصّة أطفال'],
            'beard-trim-shape' => ['w' => 1000, 'h' => 750, 'motif' => 'rings', 'from' => 'charcoal', 'to' => 'green', 'accent' => 'vermilion', 'alt_ar' => 'تهذيب وتحديد اللحية', 'alt_en' => 'Beard Trim & Shape', 'title' => 'تهذيب وتحديد اللحية'],
            'hot-towel-shave' => ['w' => 1000, 'h' => 750, 'motif' => 'bands', 'from' => 'ink', 'to' => 'charcoal', 'accent' => 'gold', 'alt_ar' => 'حلاقة تقليدية بالمنشفة الساخنة', 'alt_en' => 'Hot Towel Traditional Shave', 'title' => 'حلاقة تقليدية بالمنشفة الساخنة'],
            'haircut-beard-combo' => ['w' => 1000, 'h' => 750, 'motif' => 'arcs', 'from' => 'green', 'to' => 'green_soft', 'accent' => 'vermilion', 'alt_ar' => 'قصّة + لحية', 'alt_en' => 'Haircut + Beard Combo', 'title' => 'قصّة + لحية'],
            'groom-vip-package' => ['w' => 1000, 'h' => 750, 'motif' => 'rings', 'from' => 'ink', 'to' => 'green', 'accent' => 'gold', 'alt_ar' => 'باقة العريس VIP', 'alt_en' => 'Groom / VIP Wedding Package', 'title' => 'باقة العريس VIP'],
            'eid-glow-up-package' => ['w' => 1000, 'h' => 750, 'motif' => 'stripes', 'from' => 'green', 'to' => 'ink', 'accent' => 'gold', 'alt_ar' => 'باقة إشراقة العيد', 'alt_en' => 'Eid Glow-Up Package', 'title' => 'باقة إشراقة العيد'],

            'matte-hair-clay' => ['w' => 1000, 'h' => 750, 'motif' => 'product', 'from' => 'charcoal', 'to' => 'green', 'accent' => 'gold', 'alt_ar' => 'طين الشعر مات', 'alt_en' => 'Matte Hair Clay', 'title' => 'طين الشعر مات'],
            'argan-beard-oil' => ['w' => 1000, 'h' => 750, 'motif' => 'product', 'from' => 'green', 'to' => 'ink', 'accent' => 'vermilion', 'alt_ar' => 'زيت اللحية بالأرغان', 'alt_en' => 'Argan Beard Oil', 'title' => 'زيت اللحية بالأرغان'],
            'charcoal-facial-scrub' => ['w' => 1000, 'h' => 750, 'motif' => 'product', 'from' => 'ink', 'to' => 'green_soft', 'accent' => 'cream', 'alt_ar' => 'مقشّر الوجه بالفحم', 'alt_en' => 'Charcoal Facial Scrub', 'title' => 'مقشّر الوجه بالفحم'],

            'post-winter-beard-care-guide' => ['w' => 1200, 'h' => 800, 'motif' => 'bands', 'from' => 'charcoal', 'to' => 'green', 'accent' => 'gold', 'alt_ar' => 'دليل العناية باللحية في الشتاء', 'alt_en' => 'Winter beard care guide', 'title' => 'دليل العناية باللحية في الشتاء'],
            'post-summer-haircut-trends' => ['w' => 1200, 'h' => 800, 'motif' => 'arcs', 'from' => 'green', 'to' => 'ink', 'accent' => 'vermilion', 'alt_ar' => 'صيحات قصّ الشعر للصيف', 'alt_en' => 'Summer haircut trends', 'title' => 'صيحات قصّ الشعر للصيف'],
            'post-ramadan-eid-hours' => ['w' => 1200, 'h' => 800, 'motif' => 'rings', 'from' => 'ink', 'to' => 'charcoal', 'accent' => 'gold', 'alt_ar' => 'مواعيد رمضان والعيد', 'alt_en' => 'Ramadan and Eid hours', 'title' => 'مواعيد رمضان والعيد'],
            'post-eid-grooming-routine' => ['w' => 1200, 'h' => 800, 'motif' => 'stripes', 'from' => 'green_soft', 'to' => 'green', 'accent' => 'cream', 'alt_ar' => 'روتين العناية قبل العيد', 'alt_en' => 'Pre-Eid grooming routine', 'title' => 'روتين العناية قبل العيد'],
        ];
    }
}
