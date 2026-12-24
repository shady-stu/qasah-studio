# قصّة ستوديو — Qasah Studio

منصة عربية أولاً لصالون حلاقة عصري: موقع عام ثنائي اللغة (عربي/إنجليزي)، محرّك حجز متعدد الفروع، لوحة إدارة (CMS) كاملة، ومساعد محتوى ذكي يعمل عبر الخادم فقط.

A bilingual, Arabic-first barbershop platform: public site, multi-branch booking engine, full CMS admin, and a Laravel-mediated AI content assistant.

- **Local demo:** `http://localhost:3000` · **API:** `http://localhost:8000/api/v1`
- **Design direction:** «دفتر الزيتون والقرمزي» — Olive & Vermilion Ledger
- **Timezone:** `Asia/Hebron` · **Currency:** ILS (`₪`) · **Default locale:** العربية (`ar`)

---

## 1. الميزات / Features

### الموقع العام
- الرئيسية ببيانات حقيقية (hero، إحصائيات، خدمات، باقات، فروع، آراء، مقالات).
- الخدمات والباقات والمنتجات مع تصفية حسب التصنيف وصفحة تفصيلية (سعر، مدّة، حلّاقون، ذات صلة).
- الحجز أونلاين في **6 خطوات**: الفرع → الخدمة/الباقة → الحلّاق أو أول متاح → التاريخ والوقت (من Laravel) → بيانات الزبون → المراجعة والتأكيد، مع رقم حجز وحالة، وتتبّع الحجز بالمرجع.
- المدوّنة والمقالات (Markdown آمن)، صفحات «من نحن»، «الخصوصية»، «الشروط»، 404 مخصّص.
- تبديل اللغة عبر كوكي `qs_locale` مع `lang/dir` صحيحين من الخادم، وبيانات SEO و`sitemap.xml` و`robots.txt`، وJSON-LD لصالون الحلاقة.
- تفاصيل إبداعية: شارة «مفتوح الآن/مغلق» محسوبة من ساعات الفرع، شريط تحريري متحرك، حركات ظهور تحترم تقليل الحركة، ختم EST. 2026، شريط حجز ثابت للجوال، واحتفال قصير عند نجاح الحجز.
- حالات تحميل/فراغ/خطأ واضحة، تصميم متجاوب وRTL، وألوان/خطوط مؤسّسية.

### لوحة الإدارة `/admin`
- تسجيل دخول Sanctum عبر كوكي الجلسة (بدون تخزين توكنات في المتصفح)، وأدوار `admin` / `editor`، وبحث سريع `Ctrl/Cmd+K` بتنقّل بلوحة المفاتيح.
- لوحة مؤشرات بترحيب حسب الوقت، صفحات/مقالات/خدمات (مسودة ↔ نشر)، تصنيفات، مكتبة وسائط مع حماية من حذف الصور المستخدمة.
- الحجوزات (قائمة، تفاصيل، إضافة حجز هاتفي، تأكيد/إكمال/إلغاء)، الاستفسارات (حالة + ملاحظات).
- الفروع، الحلّاقون، فترات الجدول (رمضان/العيد) وساعات الفروع وجداول الحلّاقين.
- التنقل (هيدر/تذييل + ترتيب + عناصر فرعية)، الإعدادات (6 مجموعات)، المستخدمون (حماية آخر مدير ومنع تعديل الذات).
- مساعد المحتوى: توليد اقتراحات قابلة للتعديل فقط، ثم «حفظ كمسودة» صريح — **لا نشر تلقائي**.

---

## 2. المعمارية / Architecture

```
frontend/  Next.js 16 + React 19 + JavaScript + Tailwind CSS 4 (App Router, src/)
backend/   Laravel 12 REST API فقط (Sanctum + MySQL)
docs/      Phase 1: النطاق، UX، المعمارية، نموذج البيانات، عقد API، مرجع الإدارة
```

- الواجهة لا تتصل بقاعدة البيانات ولا تحتفظ بأسرار الذكاء الاصطناعي؛ كل عمليات AI تمرّ عبر Laravel.
- المصادقة: Sanctum stateful SPA cookies + CSRF (`/sanctum/csrf-cookie` ثم `X-XSRF-TOKEN`).
- الاستجابة الموحّدة: `{ success, message?, data, meta? }` أو `{ success:false, message, error:{code, details?}, errors? }`.
- التوقيت في قاعدة البيانات UTC، والعرض بتوقيت `Asia/Hebron` مع `*_local`.

### المسارات العامة
`/` · `/about` · `/services` · `/services/[slug]` · `/book` · `/blog` · `/blog/[slug]` · `/contact` · `/privacy` · `/terms` · `404`

### نموذج الحجز
- الحجز يبدأ `pending` ويحجز الموعد فوراً (أقفال 5 دقائق + `UNIQUE(barber_id, slot_at)`).
- الانتقالات: `pending → confirmed|cancelled`، `confirmed → completed|cancelled`، وما عداها `422 INVALID_STATUS_TRANSITION`.
- منع الحجز المزدوج نهائي على مستوى قاعدة البيانات؛ التعارض يعيد `409 SLOT_UNAVAILABLE` أو `422 SLOT_NOT_BOOKABLE` مع سبب.
- الدفع نقداً في الفرع؛ لا دفع إلكتروني في هذه النسخة.

### الجداول والمواسم
- فترة افتراضية دائمة + فترات موسمية (مثال: رمضان 16:00–00:30، العيد 10:00–23:00).
- أولوية الفترات، ساعات فروع لكل فترة، وتجاوزات اختيارية للحلّاقين (ورديات، إجازات، استراحات).

---

## 3. التشغيل المحلي / Local setup

### المتطلبات
- PHP 8.2+ مع `pdo_mysql`, `gd`, `intl` · Composer 2
- MySQL 8/9 أو MariaDB
- Node.js 20+ (مُختبَر على 24) وnpm

### 1) قاعدة البيانات
```sql
CREATE DATABASE qasah_studio CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE qasah_studio_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 2) الخادم (Laravel)
```powershell
cd backend
composer install
Copy-Item .env.example .env
# عدّل DB_* ثم:
php artisan key:generate
# حسابات العرض المحلية (لا تُرفع للريبو):
#   DEMO_ADMIN_PASSWORD=...  DEMO_EDITOR_PASSWORD=...
#   AI_PROVIDER=fake         (للعمل دون مفاتيح)
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8000
```
> بيانات العرض تُنشأ من `DatabaseSeeder`: فرعان (رام الله/نابلس)، 4 حلّاقين، 11 عنصر كتالوج، 4 مقالات (3 منشورة + مسودة)، وصفحات النظام. صور العرض تُولَّد محلياً بأداة GD، لذا لا حاجة لتنزيل أصول.

### 3) الواجهة (Next.js)
```powershell
cd frontend
npm install
# ملاحظة: إن لم يُثبَّت محرك SWC الأصلي تلقائياً على Windows:
npm install --no-save --force @next/swc-win32-x64-msvc@16.5.3
Copy-Item .env.example .env.local
npm run dev
# أو للإنتاج:
npm run build; npm run start
```
المتغيّرات: `NEXT_PUBLIC_API_URL=http://localhost:8000`، `API_BASE_URL=http://127.0.0.1:8000/api/v1`، `NEXT_PUBLIC_SITE_URL=http://localhost:3000`.

### 3.1) أدوات الاختبار (مرة واحدة)
```powershell
cd frontend
npx playwright install chromium
# E2E يقرأ DEMO_ADMIN_EMAIL/DEMO_ADMIN_PASSWORD من backend/.env
```

### 4) حسابات العرض
| الدور | البريد |
| --- | --- |
| مدير | `admin@qasahstudio.ps` |
| محرّر | `editor@qasahstudio.ps` |

كلمتا مرور الحسابات التجريبية الموثّقتان للعرض المحلي: المدير `QasahAdmin2026!` والمحرّر `QasahEditor2026!` (مضبوطتان في `.env.example` ويُزرع بهما `migrate:fresh --seed`؛ **غيّرهما أو عطّل الحسابين خارج العرض المحلي**). أرقام العرض: `+970590000001` و`+970590000002`.

---

## 4. الاختبارات والجودة / Testing & quality

### 4.1 الخادم (Laravel)
```powershell
cd backend
php artisan test          # 147 اختباراً / 1949 تأكيداً (MySQL: qasah_studio_test)
```
تغطّي الحزمة: الموقع العام، المصادقة، الحجز والتوافر (رمضان/العيد/الاستراحات/التعارض)، الإدارة (محتوى، وسائط، جداول، إعدادات، مستخدمون، استفسارات، AI)، الأذونات، وحدود المعدل، وأغلفة الأخطاء.

### 4.2 الواجهة (Vitest + Testing Library)
```powershell
cd frontend
npm test                  # 10 ملفات / 40 اختباراً
npm run test:watch
```
تغطّي: قاموس اللغتين، التنسيق وتوقيت Hebron، Markdown الآمن، بطاقة الخدمة، التواصل، معالج الحجز (6 خطوات، 422، البريد، سباق استجابات التوافر، الاختيار بعد 50 خدمة)، حالات 404/500، ومعرض الوسائط والحوارات.

### 4.3 قبول من الطرف للطرف (Playwright)
```powershell
cd frontend
npm run test:e2e          # 17 اختبارًا
```
1. إنشاء/نشر/عرض CMS، والبحث والترقيم، وCommand Palette، والاستجابة وقائمة الجوال والترويسات.
2. حجز ضيف حقيقي حتى المرجع والتتبّع المقنّع، ورسالة تواصل حتى معالجتها في الإدارة.
3. منع مسارات المحرّر المحظورة قبل طلباتها، وفلاتر Dashboard، وانتهاء الجلسة.
4. الحفاظ على مدخلات الإدارة عند تغيير اللغة، وتحذير discard في الموقع العام.
5. حماية تحديث الاستفسار من الاستجابات القديمة، ومسودة AI إنجليزية بحقول عربية صريحة.

المتطلبات: قاعدة بيانات مبذورة، `php artisan serve` و`npm run start`/`dev` (أو يبدأهما Playwright تلقائيًا)، و`DEMO_ADMIN_PASSWORD` و`DEMO_EDITOR_PASSWORD` في `backend/.env`. ينظّف `backend/scripts/cleanup-e2e.php` صفحات/حجوزات/استفسارات/عمليات AI الاختبارية.

### 4.4 الجودة العامة
```powershell
cd frontend
npm run lint
npm run build
npm run docs:pdf          # يولّد مستند الكابستون PDF من مستندات المشروع
```
- ESLint (Next core-web-vitals) + بناء إنتاجي ناجح لكل المسارات.
- أدلة QA الكاملة: `docs/testing/qa-checklist.md` وتدقيق المسارات `docs/testing/route-audit.md` وسجل الأخطاء `docs/testing/bug-log.md`.

---

## 5. الذكاء الاصطناعي / AI guardrails
- `AI_PROVIDER=fake|gemini|openai` (الافتراضي في الإنتاج: gemini). المزوّد يُستدعى من Laravel فقط، والمفتاح على الخادم حصرًا.
- المهلة 25 ثانية، حد 20/ساعة و60/يوم لكل مستخدم، وأكواد أخطاء واضحة: `503 AI_GENERATION_FAILED`، `422 AI_REFUSED`، `429 AI_LIMIT_EXCEEDED`.
- كل عملية تُسجَّل في `ai_generations` (مدخلات، مخرجات، حالة، استهلاك). المساعد يُرجع اقتراحات قابلة للتعديل فقط، والحفظ يتم صراحةً كمسودة ثم يراجعها الإنسان وينشرها.
- دليل العرض الحقيقي بمفتاح Gemini: `docs/ai-demo-gemini.md`. الاختبارات الآلية تستخدم المزوّد الوهمي كما هو مطلوب.

---

## 6. دورة التطوير / SDLC
1. **التحليل والنطاق** — `docs/phase-1/01-scope-and-requirements.md` (أدوار، قصص مستخدم، معايير قبول).
2. **UX والتصميم** — `docs/phase-1/02-ux-and-wireframes.md` + `docs/design-system.md`.
3. **المعمارية ونموذج البيانات** — `docs/phase-1/03-architecture.md`, `04-data-model.md` (+ قواميس البيانات، مخططات Mermaid/ERD).
4. **عقد API** — `docs/phase-1/05-api-contract.md` ومرجع الإدارة `05b-api-admin-reference.md`.
5. **التنفيذ** — Laravel أولاً (خدمات/قيود/اختبارات)، ثم Next.js (RSC للعام + عملاء للإدارة)، مع مستودع Git وcommits منطقية.
6. **التحقق** — PHPUnit + Vitest + Playwright + lint/build، وفحص حي عبر المتصفح (RTL/LTR، CSRF، الحجز، الإدارة، AI).
7. **التوثيق والتسليم** — QA/Bug Log، القيود، دليل AI، سكربت الفيديو، ومستند PDF.
8. **قرارات أساسية** — D1–D10 في `docs/PROJECT_BOARD.md`.

### نقاط قوة التصميم
- فصل صارم: لا أسرار/قواعد عمل في الواجهة، وكل الطفرات عبر API محمي بـCSRF.
- قيود سلامة في قاعدة البيانات (أقفال المواعيد، مفاتيح فريدة، قيود تحقق).
- نصوص مزدوجة اللغة مع fallback، وتجربة RTL/LTR كاملة.
- اختبارات تجعل التغييرات آمنة، وسجل تدقيق للذكاء الاصطناعي.

### تحسينات مستقبلية
- دفع إلكتروني وتذكيرات SMS/WhatsApp، إلغاء ذاتي للزبون، إشعارات فورية، تعدد اللغات أكثر من لغتين، ومراقبة/تحليلات. التفاصيل في `docs/known-limitations.md`.

---

## 7. ملاحظات أمنية وتشغيلية
- لا ترفع `.env` أو مفاتيح AI. ملفات `.env.example` فقط.
- الإنتاج: HTTPS، `SESSION_SECURE_COOKIE=true`، `APP_DEBUG=false`، `ENABLE_HSTS=true`، نسخ احتياطي دوري، و`config:cache`/`route:cache`.
- ترويسات أمان افتراضية (`nosniff`, `DENY`, Referrer/Permissions Policy, COOP) وإزالة `X-Powered-By` من Next.js وLaravel.
- تخزين الوسائط على قرص `public` مع تحقق حقيقي من الصور (نوع، أبعاد، حجم) وحماية المراجع قبل الحذف.
- حدود المعدل: دخول 5/دقيقة، حجز 10/دقيقة، تتبّع 20/دقيقة، تواصل 5/دقيقة، عام 120/دقيقة (محليًا 600 عبر `PUBLIC_READ_RATE_LIMIT` للاختبارات الثقيلة)، إدارة 120/دقيقة، AI 20/ساعة + 60/يوم.
- القيود المعروفة وخطة التحسين: `docs/known-limitations.md`.

---

## 8. المراجع
- **مستند الكابستون (PDF):** `docs/Qasah-Studio-Capstone-Documentation.pdf` — يُولَّد عبر `npm run docs:pdf`.
- عقد API: `docs/phase-1/05-api-contract.md`
- مرجع الإدارة: `docs/phase-1/05b-api-admin-reference.md`
- نموذج البيانات والقواميس: `docs/phase-1/04-*.md`
- خطة الواجهة: `docs/phase-1/02-ux-and-wireframes.md`
- QA ونتائج الاختبار: `docs/testing/qa-checklist.md`
- تدقيق المسارات والأمان: `docs/testing/route-audit.md`
- سجل الأخطاء: `docs/testing/bug-log.md`
- القيود وخطة التحسين: `docs/known-limitations.md`
- عرض AI الحقيقي: `docs/ai-demo-gemini.md`
- سكربت الفيديو: `docs/demo-video-script.md`
- لوحة المهام والقرارات: `docs/PROJECT_BOARD.md`
- نظام التصميم: `docs/design-system.md`

---

## 9. مطابقة معايير الكابستون

| المعيار | الحالة | الدليل |
| --- | --- | --- |
| المعمارية (Next/React/JS + Laravel API + MySQL + AI عبر Laravel) | ✅ | `frontend/`, `backend/`, هذا المستند |
| الصفحات العامة + البحث/الترقيم + صفحات CMS الديناميكية | ✅ | الموقع + E2E |
| لوحة الإدارة/RBAC/CRUD/النشر/الوسائط/الاستفسارات | ✅ | `/admin` + اختبارات Laravel |
| جودة الواجهة وSEO وحالات التحميل/الخطأ | ✅ | lint/build + QA |
| Laravel: API موحّد، تحقق، قيود DB، CORS/CSRF/Throttle | ✅ | 147 اختبارًا |
| AI: تدفّق كامل، معاينة/تعديل/حفظ صريح، حدود/مهلة/سجل | ✅ (يتطلب مفتاح Gemini للعرض) | `docs/ai-demo-gemini.md` |
| قبول: إنشاء→نشر→عرض عام + AI | ✅ | Playwright E2E |
| الاختبارات: Laravel + واجهة + E2E | ✅ | 147 + 37 + 17 |
| Git/SDLC/خطط/QA | ✅ | مستودع محلي + `PROJECT_BOARD.md` + QA/Bug Log |
| مستند PDF | ✅ | `docs/Qasah-Studio-Capstone-Documentation.pdf` |
| فيديو 8–12 دقيقة | ⏳ فردي | السكربت جاهز: `docs/demo-video-script.md` |
| GitHub remote | ⏳ فردي | يلزم حساب المتدرّب (الأوامر أدناه) |

> الفيديو والدفاع التقني ورفع المستودع إلى حساب GitHub الخاص بك عناصر فردية لا يمكن إنجازها نيابةً عنك؛ كل ما يلزمها جاهز.

---

## 10. Git والدفع إلى GitHub

المستودع مهيأ داخل `grids  app final project/` (وليس في مجلد سطح المكتب) مع commits منطقية. للدفع إلى حسابك:

```powershell
# من داخل مجلد المشروع
git remote add origin https://github.com/<your-username>/qasah-studio.git
git branch -M main
git push -u origin main
```

قبل الدفع:
- تأكد أن `.env` و`.env.local` و`node_modules` و`vendor` غير متتبعة (`git status`).
- أضف Issues/Projects على GitHub من `docs/PROJECT_BOARD.md` كدليل متابعة إن رغبت.
- لا تُضف مفاتيح AI أو كلمات مرور حقيقية؛ استخدم `.env.example` وقيمًا محلية.
