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
| 19 | تحذير أمني متوسط في `league/commonmark` 2.10.15 | GHSA-3jp3-hwvj-8g9p: Markdown قد يستنزف الذاكرة | تحديث lock إلى 2.11.1 | `composer audit` بلا تحذيرات + 133 اختبار Laravel |
| 20 | البريد غير الصالح يمنع متابعة الحجز بلا رسالة؛ أخطاء 422 الأخرى غير ظاهرة | مفاتيح `email` مقابل `customer_email` و`customer_name/phone` مقابل `name/phone`، والرسالة العامة في خطوة لاحقة | توحيد المفاتيح وربط الأخطاء بالحقول وإظهار الملخص في خطوة البيانات | Vitest للبريد و422 + E2E حجز حقيقي |
| 21 | مواعيد يوم قديم قد تظهر بعد اختيار يوم جديد | لا حماية من استجابات availability خارج الترتيب | تسلسل request ID ومنع تحديث state من الاستجابات القديمة | Vitest deferred responses |
| 22 | المحرّر يفتح مسارات محظورة وترسل الصفحة طلباتها قبل 403 | RBAC كان على الروابط وGates فقط، بلا حاجز مسار في الواجهة | خريطة صلاحيات في `AdminShell` وشاشة denied قبل `children` | E2E يثبت عدم إرسال أي طلب للقسم |
| 23 | تحديث استفسار قد يكتب حالة/ملاحظات قديمة أثناء التحميل | زر التحديث مفعّل وطلبات التفاصيل بلا تسلسل | تعطيل الحفظ حتى اكتمال التفاصيل وإلغاء الاستجابات القديمة | E2E delayed A/B + PATCH payload |
| 24 | فشل API يتحول إلى 404 للتفاصيل أو 200 للقوائم | معالجة كل `!result.ok` كأنه محتوى مفقود/ErrorPanel | `requireApiData`: 404 فقط `notFound`، وباقي الأخطاء Error Boundary | Unit tests + curl أثناء إيقاف API: 500 |
| 25 | رابط Dashboard `?status=pending` لا يفلتر الحجوزات | الصفحة لا تقرأ query string | `useSearchParams` داخل Suspense وتطبيع الحالة | E2E select + outgoing API query |
| 26 | الحجز اليدوي يتغير حسب منطقة جهاز المدير | `new Date(datetime-local)` يستخدم توقيت المتصفح | `hebronLocalToIso` مع Intl وDST | Vitest شتاء/صيف + build |
| 27 | SEO الرئيسية وصورة OG لا يتبعان إعدادات الإدارة | dictionary overrides + إخفاء الوسائط وعدم إخراج images | قراءة `getSite` وإظهار `og_media` العام دون ID + metadata images | `PublicSiteTest` + فحص metadata |
| 28 | هاتف الهيدر ثابت وروابط target/الفرع لا تتبع CMS | قيم hardcoded وخصائص غير ممررة | contact phone + target/rel + branch query + active filtering | E2E المسارات + build |
| 29 | نقل أب تنقل خارج الهيدر يترك أبناء معزولين | التحقق يمنع nesting فقط ولا يفحص location عند وجود children | رفض 422 حتى نقل/حذف الأبناء | `AdminNavigationTest` |
| 30 | Cancel في معرض الوسائط يحتفظ بالاختيار داخليًا | state مؤقت يستخدم خارج الحوار ولا يعاد عند الإغلاق | فتح من `value` وإعادة الضبط عند Cancel وعدم commit إلا Confirm | `AdminUi.test.jsx` |
| 31 | تحذيرات وصول في الحوارات والحقول والترقيم والجداول | حوار بلا اسم/Focus، أخطاء غير مرتبطة، روابط معطلة تعمل بلوحة المفاتيح، أزرار متداخلة | Focus trap + ARIA + PaginationLink + إعادة هيكلة الفترات | Vitest + E2E + DOM |
| 32 | تبديل اللغة يمسح نماذج الإدارة وقد يضيع إدخالًا عامًا | إعادة auth مع unmount للإدارة وreload بلا تحذير للعام | auth خلفي يحافظ على children + تأكيد discard للبيانات غير المحفوظة | E2E للحالتين |
| 33 | ترويسات المتصفح الأساسية مفقودة و`X-Powered-By` ظاهر | لا إعداد headers في Next/Laravel | SecurityHeaders middleware + next.config + HSTS اختياري خلف HTTPS | E2E ترويسات + `PublicSiteTest` |
| 34 | `AdminPageTest` يفشل حسب ساعة تشغيله | تجميد إنشاء الصفحة 09:00 قد يسبق timestamps البذر | وقت الاختبار `now()->addMinute()` بعد البذر | الاختبار المستهدف ثم 133/133 |

| 35 | صورة هيرو الرئيسية مكسورة رغم أن رابط Laravel الأصلي يعيد 200 | مُحسِّن Next.js 16 يرفض صور الشبكة المحلية (`400 "url" parameter is not allowed`) ولا يحترم `remotePatterns` وحده لعناوين localhost | `unoptimized` لصور `localhost/127.0.0.1` فقط (تبقى الصور المحلية وUnsplash محسّنة) + `remotePatterns` + تقديم صورة رجل حقيقية محلية للهيرو | curl للمحسِّن/الأصل + لقطة متصفح: broken=0 |
| 36 | الصفحة الرئيسية تفشل وقت التشغيل: `React is not defined` | `Stagger` في `Reveal.jsx` يستخدم `React.cloneElement` دون استيراد React | استيراد `cloneElement` من react | بناء إنتاجي + لقطة متصفح 200 |

| 37 | لا يوجد مزوّد OpenRouter رغم الطلب باستخدامه كمزوّد AI حي | الربط كان Gemini/OpenAI/Fake فقط | فرع `openrouter` في `AppServiceProvider` يعيد استخدام ناقل OpenAI المتوافق مع Base URL ونموذج OpenRouter، ومفتاح `OPENROUTER_API_KEY` يقدَّم على `AI_API_KEY`، مع اختبار عقد HTTP (`Http::fake`) بلا مفتاح حقيقي | `AiProvidersHttpTest` (9) + `AdminAiTest` (11) |
| 38 | اختبار `AdminBarberTest` يفشل بعد 2026-12-23 بـ422 `OUTSIDE_BOOKING_WINDOW` | حجز بتاريخ ثابت دون تجميد وقت، وأصبح ماضياً مع مرور الأيام | `$this->freezeLocal('2026-12-22 09:00:00')` قبل الحجز الثابت | إعادة تشغيل الملف ثم الحزمة الكاملة 142/1885 |

| 39 | التوليد الحي عبر OpenRouter يفشل 503 رغم صحة المفتاح | سببان محليان: `AI_MODEL=fake-qasah-v1` المتبقي من المزود الوهمي، و`openssl.cafile` فارغ في PHP (‏cURL error 60) | ضبط `AI_MODEL=openai/gpt-4o-mini` وتثبيت حزمة CA حديثة (`cacert.pem` من curl.se) في `openssl.cafile` محلياً | فحص مباشر للمزود OK + تحقق واجهة حي: `generation_id=25, provider=openrouter, models 200` ولقطة `docs/demo/ai-live-proof.png` |

## قواعد وقائية
- أي Render جديد يجب أن يسبق معالج `Throwable` العام.
- كل استجابة خطأ تمر عبر `ApiResponse::error` بنفس الترتيب الموثّق.
- اختبرات الـAPI تُثبّت `Accept-Language` صراحةً لتجنّب توقّع لغة النظام.
- لا تُعدّل ملفات تحتوي عربيًا عبر PowerShell 5.1؛ استخدم أدوات UTF-8.
