<?php

namespace Database\Seeders;

use App\Enums\ReviewStatus;
use App\Models\Barber;
use App\Models\Review;
use App\Models\Service;
use Illuminate\Database\Seeder;

class ReviewsSeeder extends Seeder
{
    public function run(): void
    {
        $service = fn (string $slug) => Service::query()->where('slug', $slug)->first();
        $barber = fn (string $slug) => Barber::query()->where('slug', $slug)->first();

        $rows = [
            // [service slug, barber slug|null, customer, rating, title, comment]
            ['classic-haircut', 'tariq-al-khatib', 'أحمد خليل', 5, 'أفضل قصّة في رام الله', 'طارق فهم عليّ من أول مرة، وقصّتي طلعت مرتبة ونظيفة. تجربة مريحة من الاستقبال حتى الدفع، أكيد سأرجع.'],
            ['classic-haircut', null, 'سامي ناصر', 5, 'دقيق ومرتب', 'التزام كامل بالموعد، وشغل نظيف على الجوانب. السعر واضح قبل الحجز وبدون مفاجآت، أنصح فيه وبقوة.'],
            ['beard-trim-shape', 'kareem-mansour', 'يوسف دعيبس', 5, 'لحية مضبوطة', 'كريم ظبط اللحية بشكل مش طبيعي، ونظّف الحواف بس موس حامي. طلعت من عندهم بمظهر جديد وأنظف.'],
            ['groom-vip-package', 'tariq-al-khatib', 'محمد عودة', 5, 'باقة العريس تستحق', 'أخذت باقة العريس قبل عرسي بيوم، قصّة ولحية وبشرة — كل شيء كان مرتب وهادي. طلعت جاهز للتصوير بثقة.'],
            ['kids-haircut', null, 'ليلى حسن', 4, 'صبر مع الأطفال', 'ابني كان خايف أول مرة، بس تعاملهم معه كان لطيف وصابر. القصّة طلعت حلوة، بس الانتظار كان شوي طويل.'],
            ['eid-glow-up-package', null, 'عمر فاروق', 5, 'جاهز للعيد', 'حجزت باقة العيد، طلعت بإطلالة مرتبة قبل الزحمة. التنظيف والتعقيم واضحين، والفريق محترم ومتعاون.'],
        ];

        foreach ($rows as [$serviceSlug, $barberSlug, $name, $rating, $title, $comment]) {
            $svc = $service($serviceSlug);
            if (! $svc) {
                continue;
            }

            Review::query()->updateOrCreate(
                ['service_id' => $svc->id, 'customer_name' => $name],
                [
                    'barber_id' => $barberSlug ? $barber($barberSlug)?->id : null,
                    'rating' => $rating,
                    'title' => $title,
                    'comment' => $comment,
                    'locale' => 'ar',
                    'status' => ReviewStatus::Approved->value,
                    'moderated_at' => now()->utc(),
                ]
            );
        }
    }
}
