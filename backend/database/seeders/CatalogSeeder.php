<?php

namespace Database\Seeders;

use App\Enums\ContentStatus;
use App\Enums\ServiceType;
use App\Models\Barber;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Service;
use Database\Seeders\Support\SeedMedia;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categories = $this->seedCategories();
        $services = $this->seedServices($categories);
        $this->seedBarbers($services);
    }

    /** @return array<string, Category> */
    private function seedCategories(): array
    {
        $rows = [
            ['type' => 'service', 'slug' => 'haircuts', 'name_ar' => 'حلاقة الشعر', 'name_en' => 'Haircuts', 'description_ar' => 'قصّات مدروسة لكل شكل وجه ونوع شعر — من الكلاسيكية الهادئة إلى الفيد الناعم.', 'description_en' => 'Considered cuts for every face shape and hair type — from calm classics to clean skin fades.', 'sort_order' => 1],
            ['type' => 'service', 'slug' => 'beard-shave', 'name_ar' => 'اللحية والحلاقة', 'name_en' => 'Beard & Shave', 'description_ar' => 'تهذيب وتحديد للحية وحلاقة تقليدية بالمنشفة الساخنة بعناية تفصيلية.', 'description_en' => 'Beard trimming and shaping plus a traditional hot-towel shave with detailed care.', 'sort_order' => 2],
            ['type' => 'service', 'slug' => 'packages', 'name_ar' => 'الباقات', 'name_en' => 'Packages', 'description_ar' => 'باقات متكاملة للعريس والمناسبات والعيد، بوقت مخصص وتجربة متكاملة.', 'description_en' => 'Complete packages for grooms, occasions and Eid with dedicated time and a full experience.', 'sort_order' => 3],
            ['type' => 'service', 'slug' => 'grooming-products', 'name_ar' => 'منتجات العناية', 'name_en' => 'Grooming Products', 'description_ar' => 'منتجات مختارة للعناية اليومية بالشعر واللحية، متوفرة في الفرعين.', 'description_en' => 'Selected grooming essentials for daily hair and beard care, available at both branches.', 'sort_order' => 4],
            ['type' => 'post', 'slug' => 'beard-care', 'name_ar' => 'العناية باللحية', 'name_en' => 'Beard Care', 'description_ar' => 'نصائح عملية للحفاظ على لحية مرتبة وصحية في كل الفصول.', 'description_en' => 'Practical advice for keeping your beard neat and healthy in every season.', 'sort_order' => 1],
            ['type' => 'post', 'slug' => 'hair-trends', 'name_ar' => 'صيحات الشعر', 'name_en' => 'Hair Trends', 'description_ar' => 'أحدث القصّات والتصفيفات وما يناسبها من تفضيلات.', 'description_en' => 'Fresh cuts and styling ideas, and how to pick what suits you.', 'sort_order' => 2],
            ['type' => 'post', 'slug' => 'seasonal-hours', 'name_ar' => 'المواسم والمواعيد', 'name_en' => 'Seasonal & Hours', 'description_ar' => 'مواعيد العمل خلال المواسم ورمضان والعيد وتحديثات الفروع.', 'description_en' => 'Opening hours through seasons, Ramadan and Eid, plus branch updates.', 'sort_order' => 3],
            ['type' => 'post', 'slug' => 'grooming-tips', 'name_ar' => 'نصائح العناية', 'name_en' => 'Grooming Tips', 'description_ar' => 'خطوات بسيطة تعتني بمظهرك بين الزيارات.', 'description_en' => 'Simple steps to keep your look sharp between visits.', 'sort_order' => 4],
        ];

        $result = [];
        foreach ($rows as $row) {
            $result[$row['slug']] = Category::query()->updateOrCreate(
                ['slug' => $row['slug']],
                array_merge($row, ['slug' => $row['slug']])
            );
        }

        return $result;
    }

    /**
     * @param  array<string, Category>  $categories
     * @return array<string, Service>
     */
    private function seedServices(array $categories): array
    {
        $rows = [
            [
                'slug' => 'classic-haircut', 'type' => 'service', 'category' => 'haircuts',
                'name_ar' => 'قصّة كلاسيكية', 'name_en' => 'Classic Haircut', 'price' => '40.00', 'duration' => 30,
                'short_ar' => 'قصّة متقنة بالمقص والماكينة تناسب كل يوم، مع تشطيب نظيف وخطوط مرتبة.', 'short_en' => 'A precise scissor-and-clipper cut for every day, finished with clean lines.',
                'desc_ar' => "## قصّة كلاسيكية\n\nنبدأ بالاستماع لما يناسبك، ثم نقصّ بالمقص والماكينة درجات متناسقة مع شكل وجهك ونوع شعرك، وننتهي بتشطيب دقيق للرقبة والأذنين وتصفيف خفيف.\n\n### ماذا تتضمن؟\n- استشارة قصيرة قبل البدء\n- قصّ متدرّج وتحديد نظيف للرقبة\n- تصفيف نهائي خفيف\n\n### لمن تناسب؟\nلكل من يحب إطلالة مرتبة وأنيقة تناسب العمل والمناسبات اليومية.\n\n### احجز موعدك\nاحجز إلكترونياً في فرع رام الله أو نابلس، وسيتواصل معك الفريق لتأكيد الموعد. الدفع نقداً بالشيكل (₪).",
                'desc_en' => "## Classic Haircut\n\nWe start by listening to what suits you, then cut with scissors and clippers in balanced layers for your face shape and hair type, finishing with a clean neckline and light styling.\n\n### What is included?\n- A quick consultation before we start\n- A layered cut and clean neckline\n- A light final style\n\n### Who is it for?\nAnyone who wants a neat, timeless look for work and everyday occasions.\n\n### Book your chair\nBook online in Ramallah or Nablus and our team will contact you to confirm. Payment is cash in Israeli New Shekels (₪).",
                'featured' => false,
            ],
            [
                'slug' => 'skin-fade', 'type' => 'service', 'category' => 'haircuts',
                'name_ar' => 'فيد ناعم', 'name_en' => 'Skin Fade', 'price' => '50.00', 'duration' => 40,
                'short_ar' => 'فيد متدرّج ناعم بالماكينة حتى نعومة الجلد، بانتقالات دقيقة وتشطيب حاد.', 'short_en' => 'A smooth skin fade blended down to the skin with precise gradients and a sharp finish.',
                'desc_ar' => "## فيد ناعم\n\nفيد متدرّج يبدأ من طول مناسب في الأعلى وينزل تدريجياً حتى الجلد في الجانبين والخلف. نراعي شكل الرأس وخط الشعر لنمنحك انتقالات ناعمة بدون خطوط مفاجئة.\n\n### ماذا تتضمن؟\n- اختيار درجة الفيد المناسبة\n- تدرّج ناعم بالماكينة والشفرة\n- تحديد خط الشعر والرقبة\n\n### لمن تناسب؟\nلمن يحب إطلالة عصرية حادّة وواضحة، وتناسب الشعر القصير والمتوسط.\n\n### احجز موعدك\nاحجز إلكترونياً في فرع رام الله أو نابلس، وسيتواصل معك الفريق لتأكيد الموعد. الدفع نقداً بالشيكل (₪).",
                'desc_en' => "## Skin Fade\n\nA blended fade that starts at a wearable length on top and drops gradually to the skin on the sides and back. We follow your head shape and hairline for soft transitions without harsh lines.\n\n### What is included?\n- Choosing the right fade level\n- A smooth clipper-and-razor blend\n- A clean hairline and neckline\n\n### Who is it for?\nAnyone who likes a sharp, modern look; it works well on short and medium hair.\n\n### Book your chair\nBook online in Ramallah or Nablus and our team will contact you to confirm. Payment is cash in Israeli New Shekels (₪).",
                'featured' => true,
            ],
            [
                'slug' => 'kids-haircut', 'type' => 'service', 'category' => 'haircuts',
                'name_ar' => 'قصّة أطفال', 'name_en' => 'Kids Haircut', 'price' => '30.00', 'duration' => 25,
                'short_ar' => 'قصّة صبورة وسريعة للأطفال بأدوات هادئة وتشطيب مرتب يحبّه الطفل والأهل.', 'short_en' => 'A patient, quick haircut for kids with a calm pace and a neat finish.',
                'desc_ar' => "## قصّة أطفال\n\nنجعل أول زيارة للصالون تجربة مريحة: نتحدث مع الطفل بهدوء، نختار معه القصّة، ثم نقصّ على مراحل قصيرة حتى لا يملّ. النتيجة قصّة نظيفة تناسب المدرسة واللعب.\n\n### ماذا تتضمن؟\n- استشارة سريعة مع الطفل والأهل\n- قصّة عملية بطول مناسب\n- تشطيب نظيف حول الأذنين والرقبة\n\n### لمن تناسب؟\nللأطفال من عمر ٣ سنوات وأكثر.\n\n### احجز موعدك\nاحجز إلكترونياً في فرع رام الله أو نابلس، وسيتواصل معك الفريق لتأكيد الموعد. الدفع نقداً بالشيكل (₪).",
                'desc_en' => "## Kids Haircut\n\nWe make the salon visit relaxed: we talk to the child calmly, choose the cut together, then work in short stages so they do not get bored. The result is a clean cut for school and play.\n\n### What is included?\n- A quick chat with the child and parents\n- A practical, age-appropriate cut\n- A neat finish around the ears and neck\n\n### Who is it for?\nChildren aged 3 and up.\n\n### Book your chair\nBook online in Ramallah or Nablus and our team will contact you to confirm. Payment is cash in Israeli New Shekels (₪).",
                'featured' => false,
            ],
            [
                'slug' => 'beard-trim-shape', 'type' => 'service', 'category' => 'beard-shave',
                'name_ar' => 'تهذيب وتحديد اللحية', 'name_en' => 'Beard Trim & Shape', 'price' => '25.00', 'duration' => 20,
                'short_ar' => 'تهذيب للحية بالمقص والماكينة وتحديد للخطوط وترتيب نهائي بالزيت.', 'short_en' => 'Beard trimming with scissors and clippers, crisp line-ups and a finishing oil.',
                'desc_ar' => "## تهذيب وتحديد اللحية\n\nنحدّد أولاً الشكل المناسب لوجهك: لحية كاملة، ذقن محددة، أو لمسة خفيفة. ثم نهذّب الأطوال بالمقص والماكينة، ونحدّد خط الخد والرقبة، وننهي بزيت خفيف يرطّب الشعر.\n\n### ماذا تتضمن؟\n- تشكيل اللحية حسب شكل الوجه\n- تحديد خطوط الخد والرقبة\n- ترطيب خفيف بزيت اللحية\n\n### لمن تناسب؟\nلكل من يريد لحية مرتبة المظهر وواضحة الخطوط.\n\n### احجز موعدك\nاحجز إلكترونياً في فرع رام الله أو نابلس، وسيتواصل معك الفريق لتأكيد الموعد. الدفع نقداً بالشيكل (₪).",
                'desc_en' => "## Beard Trim & Shape\n\nFirst we set the right shape for your face: full beard, defined goatee or a light touch-up. Then we trim lengths with scissors and clippers, clean the cheek and neck lines, and finish with a light beard oil.\n\n### What is included?\n- Shaping to suit your face\n- Clean cheek and neck lines\n- Light conditioning with beard oil\n\n### Who is it for?\nAnyone who wants a tidy beard with clear lines.\n\n### Book your chair\nBook online in Ramallah or Nablus and our team will contact you to confirm. Payment is cash in Israeli New Shekels (₪).",
                'featured' => false,
            ],
            [
                'slug' => 'hot-towel-shave', 'type' => 'service', 'category' => 'beard-shave',
                'name_ar' => 'حلاقة تقليدية بالمنشفة الساخنة', 'name_en' => 'Hot Towel Traditional Shave', 'price' => '45.00', 'duration' => 35,
                'short_ar' => 'حلاقة كاملة بمنشفة ساخنة وصابون تقليدي وزيت مرطّب لجلسة هادئة وناعمة.', 'short_en' => 'A full traditional shave with a hot towel, classic lather and a soothing after-balm.',
                'desc_ar' => "## حلاقة تقليدية بالمنشفة الساخنة\n\nجلسة كلاسيكية تبدأ بمنشفة ساخنة تفتح المسام وتليّن الشعر، ثم رغوة صابون تقليدية وحلاقة بشفرة نظيفة بخطوط مدروسة، ونهاية بمنشفة باردة وبلسم مهدّئ.\n\n### ماذا تتضمن؟\n- كمادة منشفة ساخنة قبل الحلاقة\n- حلاقة كاملة بشفرة نظيفة\n- منشفة باردة وبلسم مرطّب\n\n### لمن تناسب؟\nلمن يبحث عن تجربة حلاقة كلاسيكية هادئة وبشرة ناعمة.\n\n### احجز موعدك\nاحجز إلكترونياً في فرع رام الله أو نابلس، وسيتواصل معك الفريق لتأكيد الموعد. الدفع نقداً بالشيكل (₪).",
                'desc_en' => "## Hot Towel Traditional Shave\n\nA classic session that opens with a hot towel to soften the skin and hair, followed by traditional lather and a clean straight-razor shave along considered lines, ending with a cool towel and soothing balm.\n\n### What is included?\n- A hot towel compress before the shave\n- A full shave with a fresh blade\n- A cool towel and moisturising balm\n\n### Who is it for?\nAnyone after a calm, classic shave and a smooth finish.\n\n### Book your chair\nBook online in Ramallah or Nablus and our team will contact you to confirm. Payment is cash in Israeli New Shekels (₪).",
                'featured' => false,
            ],
            [
                'slug' => 'haircut-beard-combo', 'type' => 'package', 'category' => 'packages',
                'name_ar' => 'قصّة + لحية', 'name_en' => 'Haircut + Beard Combo', 'price' => '65.00', 'duration' => 50,
                'short_ar' => 'الباقة الأكثر طلباً: قصّة كاملة مع تهذيب وتحديد اللحية في جلسة واحدة متكاملة.', 'short_en' => 'Our most requested combo: a full haircut plus beard trim and shape in one session.',
                'desc_ar' => "## قصّة + لحية\n\nجلسة متكاملة تبدأ بقصّة الشعر بالأسلوب الذي تفضّله، ثم ننتقل مباشرة إلى تهذيب اللحية وتحديد خطوطها، مع تنسيق بين طول الشعر وشكل اللحية ليبدو المظهر متناسقاً.\n\n### ماذا تتضمن؟\n- قصّة شعر كاملة مع تشطيب وتصفيف\n- تهذيب وتحديد اللحية\n- زيت خفيف للحية في النهاية\n\n### لمن تناسب؟\nلمن يريد تجديد الإطلالة كاملة في زيارة واحدة.\n\n### احجز موعدك\nاحجز إلكترونياً في فرع رام الله أو نابلس، وسيتواصل معك الفريق لتأكيد الموعد. الدفع نقداً بالشيكل (₪).",
                'desc_en' => "## Haircut + Beard Combo\n\nA complete session that starts with the haircut you prefer, then moves straight into trimming and shaping the beard, coordinating lengths so the whole look sits together.\n\n### What is included?\n- A full haircut with a clean finish and style\n- Beard trim and shape\n- A light beard oil to finish\n\n### Who is it for?\nAnyone who wants a full refresh in a single visit.\n\n### Book your chair\nBook online in Ramallah or Nablus and our team will contact you to confirm. Payment is cash in Israeli New Shekels (₪).",
                'featured' => true,
            ],
            [
                'slug' => 'groom-vip-package', 'type' => 'package', 'category' => 'packages',
                'name_ar' => 'باقة العريس VIP', 'name_en' => 'Groom / VIP Wedding Package', 'price' => '250.00', 'duration' => 120,
                'short_ar' => 'باقة عريس متكاملة: قصّة وتصفيف، حلاقة وتحديد لحية، عناية بالبشرة، وتجربة هادئة بمشروب ساخن.', 'short_en' => 'A complete groom package: cut and style, shave and beard sculpting, skin care and a calm chair with a hot drink.',
                'desc_ar' => "## باقة العريس VIP\n\nيوم الزفاف يستحق وقتاً خاصاً. نبدأ بجلسة هادئة ومشروب ساخن، ثم قصّة وتصفيف مدروس يناسب البدلة والمناسبة، حلاقة وتحديد لحية بعناية، عناية بالوجه للمسة إشراق، ولمسة أخيرة قبل أن تلتقط الصور.\n\n### ماذا تتضمن؟\n- استشارة مسبقة لتنسيق الإطلالة\n- قصّة وتصفيف كامل\n- حلاقة وتحديد وتشكيل اللحية\n- تنظيف وعناية بالوجه\n- مشروب ساخن ووقت مخصص\n\n### لمن تناسب؟\nللعريس وأصحاب المناسبات الخاصة الذين يريدون إطلالة مميزة وبلا استعجال.\n\n### احجز موعدك\nاحجز إلكترونياً في فرع رام الله أو نابلس، وسيتواصل معك الفريق لتأكيد الموعد وتنسيق التفاصيل. الدفع نقداً بالشيكل (₪).",
                'desc_en' => "## Groom / VIP Wedding Package\n\nWedding day deserves dedicated time. We start with a calm sit and a hot drink, then a considered cut and style that fits the suit and occasion, a careful shave and beard sculpt, facial care for a fresh glow, and a final touch before the photos.\n\n### What is included?\n- A planning chat to coordinate the look\n- Full cut and styling\n- Shave, beard trim and sculpting\n- Facial cleanse and care\n- A hot drink and dedicated time\n\n### Who is it for?\nGrooms and special-occasion guests who want a standout look without rushing.\n\n### Book your chair\nBook online in Ramallah or Nablus and our team will contact you to confirm and plan the details. Payment is cash in Israeli New Shekels (₪).",
                'featured' => true,
            ],
            [
                'slug' => 'eid-glow-up-package', 'type' => 'package', 'category' => 'packages',
                'name_ar' => 'باقة إشراقة العيد', 'name_en' => 'Eid Glow-Up Package', 'price' => '120.00', 'duration' => 75,
                'short_ar' => 'قصّة وتصفيف، تهذيب لحية أو حلاقة خفيفة، وعناية منعشة بالوجه لاستقبال العيد بإطلالة جديدة.', 'short_en' => 'A cut and style, beard trim or light shave, and a refreshing facial for an Eid-ready look.',
                'desc_ar' => "## باقة إشراقة العيد\n\nاستقبل العيد بإطلالة جديدة ومتكاملة: قصّة وتصفيف أنيق، تهذيب لحية أو حلاقة خفيفة بحسب رغبتك، وجلسة عناية منعشة بالوجه تختتم بمقشّر خفيف ومرطّب.\n\n### ماذا تتضمن؟\n- قصّة شعر وتصفيف مناسب للعيد\n- تهذيب اللحية أو حلاقة خفيفة\n- مقشّر وعناية منعشة بالوجه\n- لمسة أخيرة وأنت في طريقتك للاحتفال\n\n### لمن تناسب؟\nلمن يريد تجديد إطلالته قبل صلاة العيد وزيارات العائلة.\n\n### احجز موعدك\nاحجز إلكترونياً في فرع رام الله أو نابلس، وسيتواصل معك الفريق لتأكيد الموعد. الدفع نقداً بالشيكل (₪).",
                'desc_en' => "## Eid Glow-Up Package\n\nStep into Eid with a complete refresh: a smart cut and style, a beard trim or light shave as you prefer, and a refreshing facial session finished with a gentle scrub and moisturiser.\n\n### What is included?\n- A haircut and style ready for Eid\n- Beard trim or light shave\n- A refreshing scrub and facial care\n- A final touch before you head out to celebrate\n\n### Who is it for?\nAnyone who wants a fresh look before Eid prayer and family visits.\n\n### Book your chair\nBook online in Ramallah or Nablus and our team will contact you to confirm. Payment is cash in Israeli New Shekels (₪).",
                'featured' => true,
            ],
            [
                'slug' => 'matte-hair-clay', 'type' => 'product', 'category' => 'grooming-products',
                'name_ar' => 'طين الشعر مات', 'name_en' => 'Matte Hair Clay', 'price' => '60.00', 'duration' => null,
                'short_ar' => 'طين تصفيف بثبات متوسط ومظهر مطفي طبيعي، مناسب للشعر القصير والمتوسط.', 'short_en' => 'A styling clay with medium hold and a natural matte finish for short and medium hair.',
                'desc_ar' => "## طين الشعر مات\n\nطين تصفيف خفيف يمنح شعرك ثباتاً متوسطاً ومظهراً مطفياً بلا لمعان زائد، ويسهل توزيعه وغسله بالماء والشامبو.\n\n### الاستخدام\nخذ كمية صغيرة، دفّئها بين راحتي اليد، ووزّعها على شعر جاف من الجذور إلى الأطراف.\n\n### متوفر في\nفرعي رام الله ونابلس. الطلب المسبق متاح عبر صفحة التواصل.",
                'desc_en' => "## Matte Hair Clay\n\nA light styling clay that gives medium hold and a natural matte finish without excess shine. It spreads easily and washes out with water and shampoo.\n\n### How to use\nTake a small amount, warm it between your palms and work it through dry hair from roots to tips.\n\n### Available at\nBoth Ramallah and Nablus branches. Pre-order via the contact page.",
                'featured' => false,
            ],
            [
                'slug' => 'argan-beard-oil', 'type' => 'product', 'category' => 'grooming-products',
                'name_ar' => 'زيت اللحية بالأرغان', 'name_en' => 'Argan Beard Oil', 'price' => '55.00', 'duration' => null,
                'short_ar' => 'زيت خفيف بزيت الأرغان لترطيب اللحية وتنعيمها وتقليل التقصّف.', 'short_en' => 'A light argan-based oil to soften, condition and tame a dry beard.',
                'desc_ar' => "## زيت اللحية بالأرغان\n\nتركيبة خفيفة بزيت الأرغان تمتصّ سريعاً وترطّب شعر اللحية والبشرة تحته، وتقلّل مظهر التقصّف وتمنح رائحة هادئة.\n\n### الاستخدام\nضع ٣–٥ قطرات على لحية نظيفة شبه جافة، ودلّك بلطف ثم مشّط.\n\n### متوفر في\nفرعي رام الله ونابلس. الطلب المسبق متاح عبر صفحة التواصل.",
                'desc_en' => "## Argan Beard Oil\n\nA light argan oil blend that absorbs quickly to condition beard hair and the skin beneath, reduce the look of dryness and leave a calm scent.\n\n### How to use\nApply 3–5 drops to a clean, towel-dry beard, massage gently and comb through.\n\n### Available at\nBoth Ramallah and Nablus branches. Pre-order via the contact page.",
                'featured' => false,
            ],
            [
                'slug' => 'charcoal-facial-scrub', 'type' => 'product', 'category' => 'grooming-products',
                'name_ar' => 'مقشّر الوجه بالفحم', 'name_en' => 'Charcoal Facial Scrub', 'price' => '70.00', 'duration' => null,
                'short_ar' => 'مقشّر لطيف بحبيبات ناعمة يساعد على تنقية المسام وتنعيم ملمس البشرة.', 'short_en' => 'A gentle scrub with fine grains to clarify pores and smooth the skin.',
                'desc_ar' => "## مقشّر الوجه بالفحم\n\nمقشّر لطيف بحبيبات دقيقة يساعد على إزالة الخلايا الميتة وتنقية مظهر المسام، لبشرة أنعم ومظهر منعش.\n\n### الاستخدام\nاستخدمه مرة إلى مرتين أسبوعياً على بشرة مبللة، ودلّك بحركات دائرية لطيفة ثم اشطف بالماء الفاتر.\n\n### متوفر في\nفرعي رام الله ونابلس. الطلب المسبق متاح عبر صفحة التواصل.",
                'desc_en' => "## Charcoal Facial Scrub\n\nA gentle scrub with fine grains that helps lift dead skin and clarify the look of pores for smoother, fresher skin.\n\n### How to use\nUse once or twice a week on damp skin, massage in gentle circles and rinse with lukewarm water.\n\n### Available at\nBoth Ramallah and Nablus branches. Pre-order via the contact page.",
                'featured' => false,
            ],
        ];

        $result = [];
        $now = now()->utc();

        foreach ($rows as $index => $row) {
            $category = $categories[$row['category']];
            $isBookable = $row['type'] !== 'product';

            $result[$row['slug']] = Service::query()->updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'category_id' => $category->id,
                    'type' => $row['type'] === 'product' ? ServiceType::Product->value : ($row['type'] === 'package' ? ServiceType::Package->value : ServiceType::Service->value),
                    'name_ar' => $row['name_ar'],
                    'name_en' => $row['name_en'],
                    'short_description_ar' => $row['short_ar'],
                    'short_description_en' => $row['short_en'],
                    'description_ar' => $row['desc_ar'],
                    'description_en' => $row['desc_en'],
                    'price_ils' => $row['price'],
                    'duration_minutes' => $isBookable ? $row['duration'] : null,
                    'featured_media_id' => SeedMedia::id($row['slug']),
                    'status' => ContentStatus::Published->value,
                    'published_at' => $now->copy()->subDays(count($rows) - $index),
                    'is_featured' => $row['featured'],
                    'sort_order' => $index + 1,
                ]
            );
        }

        return $result;
    }

    /** @param array<string, Service> $services */
    private function seedBarbers(array $services): void
    {
        $branches = Branch::query()->pluck('id', 'slug');

        $barbers = [
            [
                'slug' => 'tariq-al-khatib', 'branch' => 'ramallah-main',
                'name_ar' => 'طارق الخطيب', 'name_en' => 'Tariq Al-Khatib',
                'title_ar' => 'حلّاق رئيسي وأخصائي فيد ناعم', 'title_en' => 'Master Barber & Skin Fade Specialist',
                'bio_ar' => 'خبرة تمتد لأكثر من عشر سنوات في الفيد الناعم والقصّات العصرية. يهتم طارق بأدق التفاصيل ليخرج كل زائر بخطوط نظيفة وإطلالة مدروسة تناسب ملامحه.',
                'bio_en' => 'More than ten years of experience in skin fades and modern cuts. Tariq cares about the smallest details so every guest leaves with clean lines and a look that suits them.',
                'photo' => 'barber-tariq', 'featured' => true, 'sort_order' => 1,
                'services' => ['classic-haircut', 'skin-fade', 'beard-trim-shape', 'haircut-beard-combo', 'groom-vip-package', 'eid-glow-up-package'],
            ],
            [
                'slug' => 'kareem-mansour', 'branch' => 'ramallah-main',
                'name_ar' => 'كريم منصور', 'name_en' => 'Kareem Mansour',
                'title_ar' => 'قصّات كلاسيكية وهندسة اللحية', 'title_en' => 'Classic Cuts & Beard Architecture',
                'bio_ar' => 'متخصص في القصّات الكلاسيكية وهندسة اللحية بالمقص، ويجمع بين الحرفية التقليدية والحلاقة بالمنشفة الساخنة. يحب كريم أن يفهم روتينك اليومي قبل أن يختار القصّة.',
                'bio_en' => 'A specialist in classic scissor cuts and beard architecture, blending traditional craft with hot-towel shaves. Kareem likes to understand your daily routine before choosing the cut.',
                'photo' => 'barber-kareem', 'featured' => true, 'sort_order' => 2,
                'services' => ['classic-haircut', 'skin-fade', 'beard-trim-shape', 'hot-towel-shave', 'haircut-beard-combo', 'groom-vip-package', 'eid-glow-up-package'],
            ],
            [
                'slug' => 'omar-darwish', 'branch' => 'nablus-rafidia',
                'name_ar' => 'عمر درويش', 'name_en' => 'Omar Darwish',
                'title_ar' => 'أخصائي باقات العريس والمنشفة الساخنة', 'title_en' => 'Groom Packages & Hot Towel Shave Specialist',
                'bio_ar' => 'يقود عمر جلسات العرسان والباقات المميزة في فرع نابلس، مع عناية خاصة بالبشرة واللحية وحلاقة تقليدية بالمنشفة الساخنة تمنحك تجربة هادئة قبل المناسبة.',
                'bio_en' => 'Omar leads groom sessions and signature packages at the Nablus branch, with focused skin and beard care plus a traditional hot-towel shave for a calm pre-event experience.',
                'photo' => 'barber-omar', 'featured' => true, 'sort_order' => 1,
                'services' => ['classic-haircut', 'beard-trim-shape', 'hot-towel-shave', 'haircut-beard-combo', 'groom-vip-package', 'eid-glow-up-package'],
            ],
            [
                'slug' => 'yousef-nasser', 'branch' => 'nablus-rafidia',
                'name_ar' => 'يوسف ناصر', 'name_en' => 'Yousef Nasser',
                'title_ar' => 'تصفيف عصري وقصّات الأطفال', 'title_en' => 'Modern Styling & Kids Haircuts',
                'bio_ar' => 'يحب يوسف القصّات العصرية والتصفيف السريع، ولديه صبر خاص مع الأطفال يجعل زيارتهم الأولى تجربة مريحة وممتعة. يجيد الفيد الناعم والقصّات الخفيفة للصيف.',
                'bio_en' => 'Yousef enjoys modern cuts and easy styling, and has a special patience for kids that makes their first visit relaxed and fun. He excels at skin fades and light summer cuts.',
                'photo' => 'barber-yousef', 'featured' => false, 'sort_order' => 2,
                'services' => ['classic-haircut', 'skin-fade', 'kids-haircut', 'haircut-beard-combo', 'eid-glow-up-package'],
            ],
        ];

        foreach ($barbers as $data) {
            $barber = Barber::query()->updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'branch_id' => $branches[$data['branch']],
                    'name_ar' => $data['name_ar'],
                    'name_en' => $data['name_en'],
                    'title_ar' => $data['title_ar'],
                    'title_en' => $data['title_en'],
                    'bio_ar' => $data['bio_ar'],
                    'bio_en' => $data['bio_en'],
                    'photo_media_id' => SeedMedia::id($data['photo']),
                    'is_featured' => $data['featured'],
                    'is_active' => true,
                    'sort_order' => $data['sort_order'],
                ]
            );

            $serviceIds = [];
            foreach ($data['services'] as $serviceSlug) {
                if (isset($services[$serviceSlug])) {
                    $serviceIds[] = $services[$serviceSlug]->id;
                }
            }
            $barber->services()->sync($serviceIds);
        }
    }
}
