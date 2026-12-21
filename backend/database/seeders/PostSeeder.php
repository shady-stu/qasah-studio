<?php

namespace Database\Seeders;

use App\Enums\ContentStatus;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\Support\SeedMedia;
use Illuminate\Database\Seeder;

class PostSeeder extends Seeder
{
    public function run(): void
    {
        $categories = Category::query()->where('type', 'post')->pluck('id', 'slug');
        $adminId = User::query()->where('role', 'admin')->orderBy('id')->value('id');
        $editorId = User::query()->where('role', 'editor')->orderBy('id')->value('id');
        $now = now()->utc();

        $posts = [
            [
                'slug' => 'winter-beard-care-guide',
                'category' => 'beard-care',
                'author_id' => $editorId ?? $adminId,
                'title_ar' => 'دليل العناية باللحية في الشتاء',
                'title_en' => 'Winter Beard Care Guide',
                'excerpt_ar' => 'برد الشتاء والهواء الجاف قد يجعلان اللحية جافة ومتطايرة. خطوات بسيطة يومية تحافظ على نعومتها وترتيبها حتى في أبرد الأيام.',
                'excerpt_en' => 'Cold air and indoor heating can leave your beard dry and unruly. A few simple daily habits keep it soft and tidy through the coldest days.',
                'body_ar' => "## لماذا تتعب اللحية في الشتاء؟\n\nمع انخفاض الحرارة يقلّ إفراز الدهون الطبيعي في البشرة، ويزيد الهواء الجاف داخل البيوت والسيارات من فقدان الترطيب. النتيجة شعر لحية خشن، تقصّف واضح، وحكّة أحياناً. الخبر الجيد أن المشكلة تُحلّ بروتين بسيط قبل النوم.\n\n## خطوات يومية بسيطة\n\n- **اغسل اللحية بماء فاتر لا ساخن:** الماء الساخن يجرّد البشرة من زيوتها الطبيعية. اختر شامبو لطيفاً مخصّصاً للحية مرتين إلى ثلاث أسبوعياً.\n- **جفّف بالتربيت لا بالفرك:** استخدم منشفة ناعمة واضغط بلطف حتى تتجنّب هيشان الشعر.\n- **ضع الزيت على بشرة شبه رطبة:** ثلاث إلى خمس قطرات من زيت اللحية بالأرغان تكفي. وزّعه أولاً بين راحتي اليد ثم على البشرة تحت الشعر.\n- **مشّط بلطف:** مشط خشبي واسع الأسنان أو فرشاة ناعمة توزّع الزيت وتنظّم اتجاه النمو.\n\n## نصيحة من قصّة ستوديو\n\nاحرص على **تهذيب اللحية كل ثلاثة إلى أربعة أسابيع** للحفاظ على الخطوط نظيفة، خصوصاً على الخدين والرقبة. حلّاقوك في رام الله ونابلس يسعدهم بتهذيب وتحديد اللحية مع لمسة زيت أخيرة.\n\n## متى تحتاج إلى عناية أكثر؟\n\nإذا لاحظت تقصّفاً مستمراً أو جفافاً شديداً، جرّب زيادة عدد مرات الترطيب، وتجنّب الماء الساخن تماماً. وإذا استمرت الحكّة، استشر طبيباً مختصاً؛ فبعض الحالات تحتاج كريماً طبياً بسيطاً.\n\nاحجز موعدك القادم إلكترونياً واستمتع بلحية مرتبة طوال الشتاء.",
                'body_en' => "## Why does your beard feel rough in winter?\n\nAs temperatures drop, your skin produces less natural oil, and dry indoor air pulls moisture from beard hair. The result is a coarse, brittle beard that sometimes itches. The good news: a short, simple routine can solve most of it.\n\n## Simple daily habits\n\n- **Wash with lukewarm, not hot, water:** hot water strips natural oils. Use a gentle beard shampoo two to three times a week.\n- **Pat dry, do not rub:** press with a soft towel to avoid frizz.\n- **Apply oil to slightly damp skin:** three to five drops of argan beard oil is enough. Rub it between your palms first, then work it into the skin under the hair.\n- **Comb gently:** a wide-tooth wooden comb or soft brush distributes the oil and trains growth.\n\n## A tip from Qasah Studio\n\nBook a **beard trim every three to four weeks** to keep the cheek and neck lines clean. Our barbers in Ramallah and Nablus are happy to trim and shape with a light finishing oil.\n\n## When do you need more care?\n\nIf dryness or flaking persists, add more moisture and skip hot water. If irritation continues, consult a doctor — some cases need a simple medicated cream.\n\nBook your next appointment online and enjoy a tidy beard all winter.",
                'reading_minutes' => 5,
                'is_featured' => true,
                'published_at' => $now->copy()->subDays(11),
                'photo_key' => 'post-winter-beard-care-guide',
                'seo_title_ar' => 'دليل العناية باللحية في الشتاء | قصّة ستوديو',
                'seo_title_en' => 'Winter Beard Care Guide | Qasah Studio',
                'seo_description_ar' => 'نصائح عملية للعناية باللحية في الشتاء: الغسل بماء فاتر، الترطيب بالزيت، التمشيط، وموعد التهذيب المناسب.',
                'seo_description_en' => 'Practical winter beard care tips: lukewarm washing, oil conditioning, combing and how often to trim.',
            ],
            [
                'slug' => 'summer-haircut-trends',
                'category' => 'hair-trends',
                'author_id' => $adminId,
                'title_ar' => 'صيحات قصّ الشعر للصيف: خفيف وأنيق بلا مبالغة',
                'title_en' => 'Summer Haircut Trends: Light and Sharp Without the Fuss',
                'excerpt_ar' => 'من الفيد الناعم إلى القصّات المتدرّجة القصيرة، تعرّف على أبرز قصّات الصيف التي تناسب الحرارة وشكل الوجه وروتينك اليومي.',
                'excerpt_en' => 'From the skin fade to short textured crops, here are the summer cuts that suit the heat, your face shape and your morning routine.',
                'body_ar' => "## قصّات الصيف بين الراحة والأناقة\n\nفي حرارة الصيف، تبحث عن قصّة أخفّ من المعتاد لكنها تحافظ على شكلك المرتّب. القاعدة بسيطة: جوانب أقصر، طول عملي في الأعلى، وخطوط نظيفة لا تحتاج وقتاً طويلاً للتصفيف.\n\n## أبرز الصيحات هذا الصيف\n\n### 1. الفيد الناعم (Skin Fade)\nقصّة عصرية حادّة تبدأ بالماكينة ثم تنزل تدريجياً حتى الجلد. تناسب الشعر القصير والمتوسط وتمنح مظهراً نظيفاً في العمل والمناسبات.\n\n### 2. القصّة النصّية المتدرّجة (Textured Crop)\nأعلى الشعر بنصّات خفيفة وجوانب متدرّجة — سهلة التصفيف بقطعة صغيرة من طين الشعر مات. مثالية للشعر المموّج.\n\n### 3. القصّة الكلاسيكية بجوانب قصيرة\nمع قصّ بالمقص في الأعلى وتحديد نظيف للرقبة والأذنين. خيار هادئ وأنيق لمن يفضّل مظهراً تقليدياً.\n\n## كيف تختار القصّة المناسبة؟\n\n- **شكل الوجه:** الوجه المستدير يستفيد من الطول الإضافي في الأعلى والجوانب القصيرة؛ الوجه الطويل يحتاج توازناً مع غرّة خفيفة.\n- **نوع الشعر:** الشعر المجعّد يحب النصّات والتقليم بالمقص، والشعر المستقيم يعطي نتيجة مميزة مع الفيد.\n- **روتينك اليومي:** إذا لم يكن لديك وقت للتصفيف، اختر قصّة لا تحتاج إلا لمسة طين خفيفة.\n\n## خلاصة\n\nأخبر حلّاقك بعادة يومك وبالمسافة التي تقطعها في التصفيف، وسيقترح عليك القصّة الأنسب. احجز موعدك في فرع رام الله أو نابلس وابدأ صيفك بإطلالة خفيفة.",
                'body_en' => "## Summer cuts: comfort with sharp edges\n\nIn the heat you want something lighter than your winter cut that still looks put together. The rule is simple: shorter sides, practical length on top, and clean lines that take little styling.\n\n## Top looks this summer\n\n### 1. Skin fade\nA sharp, modern cut that blends down to the skin. It works on short and medium hair and looks clean at work or on a night out.\n\n### 2. Textured crop\nLayered texture on top with faded sides — easy to style with a small dab of matte clay. Great for wavy hair.\n\n### 3. Classic cut with short sides\nScissor work on top with a clean neckline and around the ears. A calm, timeless option if you prefer a traditional finish.\n\n## How to choose\n\n- **Face shape:** round faces benefit from extra length on top and short sides; longer faces look balanced with a light fringe.\n- **Hair type:** curly hair loves texture and scissor work; straight hair takes beautifully to fades.\n- **Your routine:** if mornings are busy, pick a cut that only needs a light touch of clay.\n\n## Bottom line\n\nTell your barber how you usually style your hair, and we will match the cut to your routine. Book online in Ramallah or Nablus and start summer with a lighter look.",
                'reading_minutes' => 4,
                'is_featured' => true,
                'published_at' => $now->copy()->subDays(24),
                'photo_key' => 'post-summer-haircut-trends',
                'seo_title_ar' => 'صيحات قصّ الشعر للصيف | قصّة ستوديو',
                'seo_title_en' => 'Summer Haircut Trends | Qasah Studio',
                'seo_description_ar' => 'أبرز قصّات صيف 2026 للرجال: الفيد الناعم، القصّة النصّية المتدرّجة، والكلاسيكية بجوانب قصيرة مع نصائح الاختيار.',
                'seo_description_en' => 'The top men’s haircuts for summer: skin fade, textured crop and classic short sides, plus tips on choosing yours.',
            ],
            [
                'slug' => 'ramadan-eid-hours',
                'category' => 'seasonal-hours',
                'author_id' => $adminId,
                'title_ar' => 'مواعيد العمل في رمضان وعيد الفطر ١٤٤٨',
                'title_en' => 'Ramadan and Eid Al-Fitr 1448 Opening Hours',
                'excerpt_ar' => 'نُعلن عن مواعيد خاصة لفرعَي رام الله ونابلس خلال شهر رمضان المبارك وأيام عيد الفطر، مع نصائح للحجز في أوقات الذروة.',
                'excerpt_en' => 'Special opening hours for both Ramallah and Nablus branches through Ramadan and Eid Al-Fitr, plus tips for booking peak times.',
                'body_ar' => "## مواعيد رمضان المبارك\n\nابتداءً من **٨ فبراير 2027** وحتى **٩ مارس 2027**، يعمل الفرعان يومياً من **الساعة 4:00 عصراً حتى 12:30 بعد منتصف الليل**، لنستقبلكم بعد الإفطار وحتى ساعات السحور الأولى.\n\n> تُراعى أوقات الصلاة خلال الشهر الفضيل، وقد يتوقف استقبال الحجوزات لفترات قصيرة وقت الإفطار.\n\n## مواعيد عيد الفطر\n\nخلال أيام العيد من **١٠ مارس 2027** حتى **١٣ مارس 2027**، يعمل الفرعان يومياً من **الساعة 10:00 صباحاً حتى 11:00 مساءً**، لتتمكنوا من تجديد إطلالتكم قبل صلاة العيد وزيارات العائلة.\n\n## نصائح للحجز في رمضان والعيد\n\n- **احجز مبكراً:** الأوقات المسائية بعد الإفطار وخلال أيام العيد تمتلئ سريعاً.\n- **اختر الحلّاق المناسب:** يعرض نظام الحجز أطباء الشعر المتاحين لكل خدمة وفرع.\n- **باقة العريس أو باقة إشراقة العيد:** إن كنت تستعد لمناسبة، احجز قبل موعدك بيومين على الأقل.\n- **راقب حالة الحجز:** يبدأ الحجز قيد الانتظار ثم يؤكده الفريق هاتفياً أو عبر واتساب.\n\n## خارج المواسم\n\nتعود المواعيد الاعتيادية تلقائياً بعد انتهاء أيام العيد: من الأحد إلى الخميس والسبت 10:00 صباحاً – 10:00 مساءً، والجمعة من 2:00 ظهراً – 10:00 مساءً.\n\nاحجز موعدك الآن من صفحة الحجز — ونراكم على خير.",
                'body_en' => "## Ramadan hours\n\nFrom **8 February 2027** to **9 March 2027**, both branches will be open daily from **4:00 PM until 12:30 AM** (after midnight), welcoming you after iftar and into the first hours of suhoor.\n\n> Prayer times are respected during the holy month, and brief pauses around iftar may affect available booking times.\n\n## Eid Al-Fitr hours\n\nDuring Eid days, **10–13 March 2027**, both branches will be open daily from **10:00 AM to 11:00 PM**, so you can refresh your look before Eid prayer and family visits.\n\n## Tips for booking at peak times\n\n- **Book early:** evening slots after iftar and Eid-day appointments fill quickly.\n- **Pick your barber:** the booking engine shows which barbers are available for each service and branch.\n- **Groom or Eid packages:** if you have an occasion, book at least two days ahead.\n- **Track your booking:** appointments start as Pending and the team confirms by phone or WhatsApp.\n\n## Outside the season\n\nRegular hours resume automatically after Eid: Sunday–Thursday and Saturday 10:00 AM–10:00 PM, and Friday 2:00 PM–10:00 PM.\n\nBook online now from the booking page — we look forward to seeing you.",
                'reading_minutes' => 4,
                'is_featured' => true,
                'published_at' => $now->copy()->subDays(4),
                'photo_key' => 'post-ramadan-eid-hours',
                'seo_title_ar' => 'مواعيد رمضان والعيد ١٤٤٨ في قصّة ستوديو',
                'seo_title_en' => 'Ramadan & Eid 1448 Hours at Qasah Studio',
                'seo_description_ar' => 'اعرف مواعيد فرعَي قصّة ستوديو في رمضان وعيد الفطر ١٤٤٨: من 4 عصراً حتى 12:30 ليلاً في رمضان، ومن 10 صباحاً حتى 11 مساءً في العيد.',
                'seo_description_en' => 'Qasah Studio Ramadan and Eid Al-Fitr 1448 hours for both branches: 4 PM–12:30 AM in Ramadan and 10 AM–11 PM on Eid.',
            ],
            [
                'slug' => 'eid-grooming-routine',
                'category' => 'grooming-tips',
                'author_id' => $editorId ?? $adminId,
                'title_ar' => 'روتين العناية قبل العيد: استعدّ لإطلالة مشرقة',
                'title_en' => 'Pre-Eid Grooming Routine for a Fresh Look',
                'excerpt_ar' => 'مسودة مقال: خطة عناية من ثلاثة أيام قبل العيد تشمل الشعر واللحية والبشرة، لتظهر بأفضل إطلالة في صلاة العيد والزيارات.',
                'excerpt_en' => 'Draft article: a three-day pre-Eid grooming plan covering hair, beard and skin so you look your best for Eid prayer and visits.',
                'body_ar' => "## قبل العيد بثلاثة أيام\n\n(مسودة قيد المراجعة) ابدأ بجدولة موعدك في قصّة ستوديو قبل أيام العيد المزدحمة، ثم خصّص وقتاً لبشرة صحية.\n\n- **اليوم الأول:** تقشير لطيف للوجه بمقشّر الفحم لتنقية المسام.\n- **اليوم الثاني:** ترطيب اللحية بزيت الأرغان وتصفيف خفيف بالطين.\n- **يوم العيد:** قصّة وتصفيف صباحاً قبل الصلاة، ولمسة أخيرة من عطرك المفضل.",
                'body_en' => "## Three days before Eid\n\n(Draft under review) Start by booking your slot at Qasah Studio before the busy Eid days, then give your skin some care.\n\n- **Day one:** a gentle charcoal facial scrub to clarify pores.\n- **Day two:** condition your beard with argan oil and light clay styling.\n- **Eid morning:** a cut and style before prayer, then a final touch of your favourite fragrance.",
                'reading_minutes' => 3,
                'is_featured' => false,
                'published_at' => null,
                'photo_key' => 'post-eid-grooming-routine',
                'seo_title_ar' => 'روتين العناية قبل العيد | قصّة ستوديو',
                'seo_title_en' => 'Pre-Eid Grooming Routine | Qasah Studio',
                'seo_description_ar' => 'خطة عناية بسيطة قبل العيد للشعر واللحية والبشرة.',
                'seo_description_en' => 'A simple pre-Eid grooming plan for hair, beard and skin.',
            ],
        ];

        foreach ($posts as $index => $row) {
            $isPublished = $row['published_at'] !== null;

            Post::query()->updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'category_id' => $categories[$row['category']] ?? $categories->first(),
                    'author_id' => $row['author_id'],
                    'title_ar' => $row['title_ar'],
                    'title_en' => $row['title_en'],
                    'excerpt_ar' => $row['excerpt_ar'],
                    'excerpt_en' => $row['excerpt_en'],
                    'body_ar' => $row['body_ar'],
                    'body_en' => $row['body_en'],
                    'featured_media_id' => SeedMedia::id($row['photo_key']),
                    'status' => $isPublished ? ContentStatus::Published->value : ContentStatus::Draft->value,
                    'published_at' => $row['published_at'],
                    'is_featured' => $row['is_featured'],
                    'reading_minutes' => $row['reading_minutes'],
                    'seo_title_ar' => $row['seo_title_ar'],
                    'seo_title_en' => $row['seo_title_en'],
                    'seo_description_ar' => $row['seo_description_ar'],
                    'seo_description_en' => $row['seo_description_en'],
                    'deleted_at' => null,
                ]
            );
        }
    }
}
