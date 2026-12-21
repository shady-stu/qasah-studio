<?php

namespace Database\Seeders;

use App\Enums\ContentStatus;
use App\Models\Page;
use App\Models\User;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = User::query()->where('role', 'admin')->orderBy('id')->value('id');

        $pages = [
            [
                'slug' => 'about',
                'title_ar' => 'عن قصّة ستوديو',
                'title_en' => 'About Qasah Studio',
                'excerpt_ar' => 'صالون حلاقة عصري في رام الله ونابلس، نجمع بين الحرفية الكلاسيكية واللمسة العصرية لنمنحك إطلالة تليق بقصّتك.',
                'excerpt_en' => 'A modern barbershop in Ramallah and Nablus, blending classic craft with a contemporary edge so your look tells your story.',
                'body_ar' => "## قصّتنا\n\nبدأت **قصّة ستوديو** من فكرة بسيطة: أن يحصل كل شخص على تجربة حلاقة تحترم وقته وتفاصيله. اسم «قصّة» يحمل معنى مزدوجاً — القصّة التي تحكيها عن نفسك، والقصّة التي تبدأ من كرسي الحلّاق.\n\nاليوم لدينا فرعان: الفرع الرئيسي في رام الله والفرع الثاني في نابلس، وفريق من الحلّاقين المتخصصين في القصّات العصرية، هندسة اللحية، الحلاقة التقليدية بالمنشفة الساخنة، وباقات العرسان.\n\n## ما يميّزنا\n\n- **حجز إلكتروني سهل:** اختر الفرع والخدمة والحلّاق والوقت الذي يناسبك.\n- **وقت مخصص لك:** نلتزم بالمواعيد ونمنح كل زائر الوقت الكافي دون استعجال.\n- **أدوات نظيفة ومعقّمة:** نعتمد معايير تعقيم واضحة بعد كل جلسة.\n- **أسعار واضحة بالشيكل (₪):** تعرف السعر والمدة قبل الحجز.\n\n## فروعنا\n\n### رام الله — الفرع الرئيسي\nشارع الماصيون، رام الله. من الأحد إلى الخميس والسبت 10:00 صباحاً – 10:00 مساءً، والجمعة 2:00 ظهراً – 10:00 مساءً.\n\n### نابلس — الفرع الثاني\nشارع رفيديا، نابلس. بنفس المواعيد، مع مواعيد خاصة خلال رمضان والعيد تُعلن في صفحة المواعيد.\n\n## تواصل معنا\n\nيسعدنا الرد على استفساراتك عبر صفحة التواصل أو الهاتف أو واتساب. تابع آخر أخبارنا ونصائح العناية في صفحة المدونة.",
                'body_en' => "## Our story\n\n**Qasah Studio** began with a simple idea: every person deserves a grooming experience that respects their time and their details. The name Qasah means both “story” and “a haircut” — the story you tell about yourself, and the cut that starts it.\n\nToday we run two branches: our main branch in Ramallah and our second branch in Nablus, with a team of barbers specialising in modern cuts, beard architecture, traditional hot-towel shaves and groom packages.\n\n## What sets us apart\n\n- **Easy online booking:** choose your branch, service, barber and time.\n- **Time dedicated to you:** we respect appointments and never rush a chair.\n- **Clean, sanitised tools:** clear hygiene standards after every guest.\n- **Transparent prices in ILS (₪):** you know the price and duration before booking.\n\n## Our branches\n\n### Ramallah — Main Branch\nAl-Masyoun Street, Ramallah. Sunday–Thursday and Saturday 10:00–22:00; Friday 14:00–22:00.\n\n### Nablus — Branch 2\nRafidia Street, Nablus. Same hours, with special Ramadan and Eid hours announced on the hours page.\n\n## Contact us\n\nWe are happy to answer your questions through the contact page, by phone or on WhatsApp. Follow our news and grooming tips on the blog.",
                'seo_title_ar' => 'عن قصّة ستوديو — صالون حلاقة في رام الله ونابلس',
                'seo_title_en' => 'About Qasah Studio — Barbershop in Ramallah & Nablus',
                'seo_description_ar' => 'تعرّف على قصّة ستوديو: فروعنا في رام الله ونابلس، فريق الحلّاقين، وطريقتنا في العناية بالتفاصيل.',
                'seo_description_en' => 'Meet Qasah Studio: our branches in Ramallah and Nablus, our barber team and our approach to grooming.',
            ],
            [
                'slug' => 'privacy',
                'title_ar' => 'سياسة الخصوصية',
                'title_en' => 'Privacy Policy',
                'excerpt_ar' => 'كيف نجمع بياناتك ونستخدمها ونحميها عند حجز موعد أو إرسال استفسار.',
                'excerpt_en' => 'How we collect, use and protect your information when you book or send an inquiry.',
                'body_ar' => "## نظرة عامة\n\nتحترم قصّة ستوديو خصوصيتك. توضّح هذه السياسة أنواع البيانات التي نجمعها عند استخدام الموقع، وكيفية استخدامها وحمايتها.\n\n## البيانات التي نجمعها\n\n- **بيانات الحجز:** الاسم، رقم الجوال، البريد الإلكتروني (اختياري)، الخدمة والفرع والحلّاق والوقت والملاحظات التي تضيفها.\n- **بيانات الاستفسارات:** الاسم ورقم الجوال والبريد والموضوع والرسالة.\n- **بيانات تقنية:** عنوان IP وبيانات أساسية عن المتصفح لحماية الموقع من الطلبات المكررة ومنع إساءة الاستخدام.\n\n## كيف نستخدم البيانات\n\nنستخدم بيانات الحجز لتأكيد موعدك وتنظيم جدول الفرع والتواصل معك بخصوص الحجز أو تعديله أو إلغائه. نستخدم بيانات الاستفسارات للرد على رسالتك فقط.\n\n## مشاركة البيانات\n\nلا نبيع بياناتك ولا نشاركها مع جهات خارجية لأغراض تسويقية. يمكن أن يطّلع عليها فقط موظفو قصّة ستوديو المخوّلون (المدير والمحرر وفريق الفرع) لأغراض التشغيل.\n\n## حماية البيانات\n\nنستخدم اتصالاً مشفّراً (HTTPS)، ونحفظ كلمات مرور الموظفين مشفّرة، ونقيّد الوصول إلى لوحة الإدارة على الحسابات المخوّلة فقط.\n\n## مدة الاحتفاظ\n\nنحتفظ ببيانات الحجز والاستفسار للمدة اللازمة لإدارة المواعيد وخدمة العملاء، ثم يمكن حذفها أو إخفاؤها من لوحة الإدارة.\n\n## حقوقك\n\nيمكنك طلب الاطلاع على بياناتك أو تصحيحها أو حذفها بالتواصل معنا عبر صفحة التواصل أو البريد الإلكتروني المعلن في الموقع.\n\n## ملفات تعريف الارتباط\n\nنستخدم ملفات تعريف ارتباط أساسية لإدارة جلسة الدخول إلى لوحة الإدارة وتذكّر تفضيل اللغة. لا نستخدم ملفات تتبّع إعلانية.\n\n## تحديثات السياسة\n\nقد نحدّث هذه السياسة من وقت لآخر، وسيظهر تاريخ آخر تحديث في أعلى الصفحة عند تطبيق التغييرات.",
                'body_en' => "## Overview\n\nQasah Studio respects your privacy. This policy explains what information we collect when you use the site and how we use and protect it.\n\n## What we collect\n\n- **Booking details:** name, mobile number, email (optional), service, branch, barber, time and any notes you add.\n- **Inquiry details:** name, mobile number, email, subject and message.\n- **Technical data:** IP address and basic browser details to protect the site from repeated or abusive requests.\n\n## How we use it\n\nWe use booking details to confirm your appointment, organise branch schedules and contact you about changes or cancellations. Inquiry details are used only to reply to your message.\n\n## Sharing\n\nWe do not sell your data or share it with third parties for marketing. Only authorised Qasah Studio staff (administrators, editors and branch team) can access it for operations.\n\n## Security\n\nWe use HTTPS, store staff passwords hashed and restrict admin access to authorised accounts only.\n\n## Retention\n\nBooking and inquiry records are kept as long as needed to manage appointments and customer service, and can be hidden or deleted from the admin dashboard.\n\n## Your rights\n\nYou can ask to view, correct or delete your data through the contact page or the email published on this site.\n\n## Cookies\n\nWe use essential cookies to manage the admin session and remember your language preference. We do not use advertising trackers.\n\n## Updates\n\nWe may update this policy from time to time, and any changes will be reflected on this page.",
                'seo_title_ar' => 'سياسة الخصوصية | قصّة ستوديو',
                'seo_title_en' => 'Privacy Policy | Qasah Studio',
                'seo_description_ar' => 'سياسة الخصوصية في قصّة ستوديو: البيانات التي نجمعها عند الحجز أو التواصل وكيف نحميها.',
                'seo_description_en' => 'Qasah Studio privacy policy: what data we collect for bookings and inquiries and how we protect it.',
            ],
            [
                'slug' => 'terms',
                'title_ar' => 'الشروط وسياسة الحجز والإلغاء',
                'title_en' => 'Terms & Booking Policy',
                'excerpt_ar' => 'شروط استخدام الموقع وسياسة الحجز والتأكيد والإلغاء والدفع.',
                'excerpt_en' => 'Terms of use and our booking, confirmation, cancellation and payment policy.',
                'body_ar' => "## استخدام الموقع\n\nباستخدامك موقع قصّة ستوديو وحجز المواعيد عبره فإنك توافق على هذه الشروط. يرجى تقديم بيانات صحيحة عند الحجز، وخصوصاً رقم الجوال، حتى نتمكن من تأكيد موعدك.\n\n## سياسة الحجز والتأكيد\n\n- يبدأ الحجز بحالة **قيد الانتظار**، ويحتفظ بالموعد لك حتى يؤكده الفريق هاتفياً أو عبر واتساب.\n- يُرجى الوصول قبل الموعد بخمس دقائق على الأقل. التأخر أكثر من 15 دقيقة قد يتطلب إعادة جدولة الموعد حسب توفر الحلّاق.\n- السعر والمدة المعروضان على الموقع هما السعر والمدة المعتمدان عند الحجز.\n\n## الإلغاء والتعديل\n\n- يُسمح بالإلغاء المجاني حتى **ساعتين** قبل الموعد.\n- للتعديل أو الإلغاء تواصل مع الفرع خلال ساعات العمل، وسنحرص على ترتيب موعد بديل مناسب.\n- في حال الإلغاء يتحرّر الموعد فوراً ويمكن لغيره الحجز فيه.\n\n## الأسعار والدفع\n\n- جميع الأسعار بالشيكل الإسرائيلي الجديد (₪).\n- الدفع نقداً في الفرع بعد الحصول على الخدمة.\n- تُدفع المنتجات عند الاستلام في الفرع.\n\n## مواعيد رمضان والعيد\n\nتتغير مواعيد العمل خلال رمضان والعيد وفق المواعيد المعلنة على الموقع وفي لوحة الحجز. يرجى مراجعة صفحة الخدمات أو التواصل مع الفرع للتأكد.\n\n## حدود المسؤولية\n\nنحرص على دقة المعلومات والمواعيد المعروضة، لكن قد تتغير المواعيد لأسباب تشغيلية، وسنبلغك بأقرب وقت ممكن عند حدوث ذلك.\n\n## التواصل\n\nلأي سؤال حول هذه الشروط تواصل معنا عبر صفحة التواصل أو الهاتف أو واتساب.",
                'body_en' => "## Using the site\n\nBy using the Qasah Studio website and booking online you agree to these terms. Please provide accurate details, especially your mobile number, so we can confirm your appointment.\n\n## Booking and confirmation\n\n- A booking starts as **Pending** and holds your slot until the team confirms it by phone or WhatsApp.\n- Please arrive at least five minutes before your appointment. Arriving more than 15 minutes late may require rescheduling depending on barber availability.\n- The price and duration shown at booking are the price and duration that apply.\n\n## Cancellation and changes\n\n- Free cancellation is available up to **two hours** before your appointment.\n- To change or cancel, contact the branch during opening hours and we will do our best to find you another slot.\n- When a booking is cancelled the slot is released immediately for others to book.\n\n## Prices and payment\n\n- All prices are in Israeli New Shekels (₪).\n- Payment is cash at the branch after your service.\n- Products are paid for on collection at the branch.\n\n## Ramadan and Eid hours\n\nOpening hours change during Ramadan and Eid according to the hours announced on the site and in the booking engine. Please check the services page or contact the branch to confirm.\n\n## Liability\n\nWe work to keep information and availability accurate, but appointment times can change for operational reasons and we will tell you as early as possible.\n\n## Contact\n\nFor any question about these terms, contact us through the contact page, by phone or on WhatsApp.",
                'seo_title_ar' => 'الشروط وسياسة الحجز والإلغاء | قصّة ستوديو',
                'seo_title_en' => 'Terms & Booking Policy | Qasah Studio',
                'seo_description_ar' => 'شروط استخدام موقع قصّة ستوديو وسياسة الحجز والتأكيد والإلغاء وطرق الدفع بالشيكل.',
                'seo_description_en' => 'Qasah Studio terms of use and booking, confirmation, cancellation and payment policy.',
            ],
        ];

        $now = now()->utc();

        foreach ($pages as $index => $page) {
            Page::query()->updateOrCreate(
                ['slug' => $page['slug']],
                array_merge($page, [
                    'featured_media_id' => null,
                    'status' => ContentStatus::Published->value,
                    'published_at' => $now->copy()->subDays(60 - $index),
                    'is_system' => true,
                    'created_by' => $adminId,
                    'updated_by' => $adminId,
                ])
            );
        }
    }
}
