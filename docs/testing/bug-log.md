# Bug Log — أخطاء اكتُشفت وأُصلحت

كل بند يوضح العَرَض، السبب، الإصلاح، والدليل (اختبار/فحص).

| # | العَرَض | السبب | الإصلاح | الدليل |
| --- | --- | --- | --- | --- |
| 1 | استجابات 429 من Laravel لم تكن تحمل غلاف JSON موحّدًا ولا `Retry-After` في كل الحالات | `ThrottleRequestsException` كان يُعالج كاستثناء عام (500) لعدم استيراد الصنف الصحيح | استيراد `Illuminate\Http\Exceptions\ThrottleRequestsException` وإضافة Render موحّد يستخرج الهيدرز | `AuthTest`, `BookingFlowTest`, `ContactTest`, `ErrorEnvelopeTest` |
| 2 | حد AI اليومي/الساعي أعاد 429 لكن `error.details.scope` مفقود و`Retry-After` غير مضبوط | تمرير وسائط `ApiException`/`ApiResponse::error` بترتيب خاطئ (details بدل meta) | تصحيح الترتيب في `AiContentAssistantService` وlimiter `ai` | `AdminAiTest` (daily/hourly limits) |
| 3 | تجاوز حد AI الساعي أعاد 500 بدل 429 | `HttpResponseException` الناتج من limiter لم يكن له Render، فالتقطه معالج `Throwable` | إضافة Render يعيد `$e->getResponse()` قبل المعالج العام | `AdminAiTest` + فحص حي |
| 4 | تحديث استفسار بنفس الحالة لم يسجّل `handled_by` | الحفظ كان يتم فقط عند تغيّر الحالة/الملاحظات، مع أن `handled_by` تغيّر في الذاكرة | حفظ عند `isDirty()` مع تعطيل timestamps للحفاظ على «no-op» | `AdminInquiryTest` |
| 5 | طلبات المتصفح من `127.0.0.1:3000` قد تفشل CORS | `CORS_ALLOWED_ORIGINS` احتوى localhost فقط | إضافة `http://127.0.0.1:3000` إلى `.env`/`.env.example` | Preflight يدوي 204 + `Allow-Credentials: true` |
| 6 | تبديل اللغة يضبط الكوكي لكن الصفحة تبقى بلغتها القديمة | `router.refresh()` لم يعِد تركيب `<html lang/dir>` من الخادم في هذا البناء | إعادة تحميل كاملة بعد ضبط `qs_locale` | فحص حي: ar→en→ar |
| 7 | صفحات CMS المنشورة (غير about/privacy/terms) لم يكن لها مسار عام، فالمسار `/{slug}` يعطي 404 | لم يوجد Route ديناميكي للصفحات؛ الـcatch-all كان يعيد notFound دائمًا | تحويل `[...slug]` إلى resolver لصفحة منشورة من Laravel + metadata + 404 للمسودات | Playwright E2E (مسودة 404 → نشر → 200) |
| 8 | تسميات النماذج الإدارية غير مرتبطة برمجيًا بالحقول | `Field` كان يرسم `<label>` دون `htmlFor` ويعيد children كما هي | `Field` يولّد `id` ويستنسخ عنصر التحكم الواحد بـ`htmlFor`/`aria-describedby`، و`role=group` للحالات المركّبة | فحص DOM + Vitest ContactForm |
| 9 | اختبار بحث الحجوزات بالهاتف فشل | البحث يجرّد الأرقام ويطابق substring؛ رقم الاختبار لم يكن يحوي التسلسل | تصحيح بيانات الاختبار إلى الصيغة المحلية الكاملة | `AdminBookingTest` |
| 10 | اختبار عدّاد استخدام الوسائط فشل | اسم الحقل في الـPresenter هو `usages_count` وليس `usage_count` | تصحيح توقّع الاختبار | `AdminMediaTest` |
| 11 | فشل بناء Next: تعذّر تحميل SWC | الحزمة الأصلية `@next/swc-win32-x64-msvc` لم تُثبَّت مع optional deps | توثيق التثبيت اليدوي المتوافق مع إصدار Next | `npm run build` ناجح |
| 12 | أثناء الاختبار الآلي عبر PowerShell ظهرت علامات `؟` في شعار الموقع | ترميز الطرفية أرسل نصًا غير UTF-8 إلى API (أداة اختبار، ليس عيبًا في التطبيق) | استعادة القيمة UTF-8 مباشرة من قاعدة البيانات + التحقق | فحص DB/API للـtagline |
| 13 | مسار `/services` كان بلا بحث/ترقيم، والمدوّنة بلا ترقيم | نطاق واجهة غير مكتمل | إضافة GET search + pagination مع الحفاظ على التصنيف، مع Empty/Retry states | Playwright E2E + فحص حي |
| 14 | ظهور ErrorPanel متقطّع في SSR تحت الحمل (Next يجلب `/site` و`/home` و`/branches` بالتوازي وخادم PHP المدمج أحادي الخيط) | لا إعادة محاولة عند فشل الشبكة/5xx | `apiGet` يعيد المحاولة مرة واحدة بعد 300ms عند `status=0` أو `5xx` | 6/6 Playwright بعد الإصلاح |
| 15 | ESLint فحص ملفات تقارير Playwright وعدّها أخطاء Hooks | `playwright-report/` و`test-results/` غير مستثناة | إضافتها إلى `globalIgnores` | `npm run lint` نظيف |
| 16 | E2E يعطي 429 على القراءة العامة أثناء الجلسات الثقيلة | حد `public-read` 120/دقيقة + طلبات `/site` مكررة من metadata والـlayout | `PUBLIC_READ_RATE_LIMIT` (محليًا 600، الإنتاج 120) + `getSite` بـReact cache | 7/7 E2E، 0 أخطاء 429 |
| 17 | صفحة CMS مسودة تعيد 200 مع واجهة 404 | وجود `loading.js` عام يبدأ البث قبل `notFound()` | إزالة loading العام + استدعاء `notFound()` من `generateMetadata` للـcatch-all | فحص curl: 404 + E2E |
| 18 | اختبار Command Palette يفتح قبل اكتمال تحميل الهيكل | الضغط على `Ctrl+K` مباشرة بعد تغيير URL | انتظار ظهور العنوان/زر البحث ثم فتح اللوحة وملؤها | 7/7 E2E |

## قواعد وقائية
- أي Render جديد يجب أن يسبق معالج `Throwable` العام.
- كل استجابة خطأ تمر عبر `ApiResponse::error` بنفس الترتيب الموثّق.
- اختبرات الـAPI تُثبّت `Accept-Language` صراحةً لتجنّب توقّع لغة النظام.
- لا تُعدّل ملفات تحتوي عربيًا عبر PowerShell 5.1؛ استخدم أدوات UTF-8.
