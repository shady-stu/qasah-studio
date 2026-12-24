# سجل المهام والقرارات — Project Board

آخر تحديث: 22 كانون الأول 2026.

## 1. لوحة المهام (Kanban)

### ✅ منجز — التحليل والتصميم
- [x] نطاق المنتج، الأدوار، مصفوفة الصلاحيات.
- [x] قصص المستخدم ومعايير القبول لكل ملحمة (Epic A/B/C).
- [x] Wireframes وتدفّقات UX للجوال/السطح.
- [x] معمارية النظام، مخططات Mermaid، ERD، قاموس البيانات.
- [x] عقد API العام والإداري، الأغلفة، الأخطاء، حدود المعدل.

### ✅ منجز — الباك إند (Laravel 12)
- [x] تهيئة المشروع، Sanctum، CORS، CSRF، التوقيت `Asia/Hebron`.
- [x] 19 جدول أعمال + `sessions` + migrations/constraints.
- [x] النماذج والعلاقات والـenums والـseeders الواقعية وصور GD.
- [x] خدمات الحجز/التوافر/الجداول/النشر/الوسائط/الإعدادات/الترجمة.
- [x] 22 متحكمًا + مسارات `/api/v1` العامة والإدارية.
- [x] ميزة AI عبر Laravel مع Gemini/OpenAI ومزوّد وهمي للاختبارات.
- [x] 147 اختبارًا / 1949 تأكيدًا — ناجحة.

### ✅ منجز — الواجهة (Next.js 16)
- [x] نظام تصميم «دفتر الزيتون والقرمزي» + RTL/LTR + كوكي اللغة.
- [x] الموقع العام: الرئيسية، الخدمات/التفاصيل، المدوّنة/التفاصيل، من نحن، الخصوصية، الشروط، التواصل، 404.
- [x] البحث والترقيم للخدمات والمدوّنة + مسار ديناميكي لصفحات CMS.
- [x] معالج الحجز 6 خطوات + تتبّع الحجز.
- [x] لوحة إدارة كاملة (محتوى، وسائط، حجوزات، استفسارات، فروع، حلّاقون، جداول، تنقّل، إعدادات، مستخدمون، AI).
- [x] SEO: metadata، sitemap، robots.
- [x] اختبارات Vitest/RTL + Playwright E2E.
- [x] البحث السريع `Ctrl/Cmd+K`، شارة مفتوح/مغلق، شريط تحريري، ختم EST. 2026، حركات ظهور، شريط حجز جوال، احتفال نجاح، JSON-LD، وحدود خطأ.
- [x] lint + production build ناجحان؛ 40 Vitest و18 Playwright E2E.
- [x] نظام تقييمات: إرسال ضيف (pending) ← اعتماد محرّر ← ظهور عام ← حذف مدير، مع متوسطات للخدمات والحلّاقين.
- [x] تدقيق المسارات والأمان: RBAC للمسارات، حماية الحجز من السباقات، 404/500، ترويسات، وتحديث الاعتماديات.

### ✅ منجز — التسليم
- [x] README شامل وخطة SDLC.
- [x] QA Checklist + Bug Log + Known Limitations.
- [x] دليل عرض Gemini + سكربت فيديو 8–12 دقيقة.
- [x] مستند PDF مجمّع.
- [x] مستودع Git محلي مع commits منطقية.

### 🔜 خارج نطاق التنفيذ الآلي (فردي)
- [ ] رفع المستودع إلى GitHub باسم المتدرّب (يتطلب حسابًا).
- [ ] تسجيل الفيديو بالتعليق الصوتي (السكربت جاهز).
- [ ] الدفاع التقني المباشر.

## 2. سجل القرارات (ADR مختصر)

| # | القرار | السبب |
| --- | --- | --- |
| D1 | عناوين عربية غير مسبوقة + كوكي `qs_locale` | SEO عربي أولًا دون تكرار المحتوى |
| D2 | Sanctum stateful cookies بدل Tokens في التخزين | تقليل XSS، توافق SPA |
| D3 | جدول `services` واحد لأنواع service/package/product | تجنّب جداول متوازية وتبسيط البحث |
| D4 | حجز الضيف `pending` يحجز الموعد حتى إجراء الموظف | لا دفع أونلاين، ومنع سباق الحجز عبر قيود DB |
| D5 | فترات موسمية `schedule_periods` + تجاوزات حلّاق | رمضان/العيد دون كسر الجدول الأساسي |
| D6 | حذف ناعم للمحتوى + حماية مراجع الوسائط | استرجاع آمن ومنع روابط مكسورة |
| D7 | هوية «Olive & Vermilion Ledger» | تمييز بصري عربي/معاصر متسق |
| D8 | `ApiPresenter` + غلاف موحّد بدل API Resources | عقد ثابت ومشترك للعام والإدارة |
| D9 | Validators داخل المتحكمات للأpayloadات المعقّدة | إبقاء القواعد قريبة من الحقول دون FormRequests مبعثرة |
| D10 | مسار `[...slug]` يحلّ صفحات CMS المنشورة | تحقيق قبول «أنشئ → انشر → اعرض» دون مسارات ثابتة |

## 3. سجل المشكلات المفتوحة/المغلقة
انظر `docs/testing/bug-log.md`.

## 4. خطة الـCommits
1. `docs: add phase-1 scope, UX, architecture, data model, and API contract`
2. `feat(backend): scaffold Laravel API, schema, models, seeders, and auth`
3. `feat(backend): booking engine, CMS, media, settings, and AI assistant`
4. `test(backend): cover public site, booking, admin CMS, and AI flows`
5. `feat(frontend): bilingual public site, booking wizard, and CMS pages`
6. `feat(frontend): admin dashboard, CMS editors, and media library`
7. `feat(frontend): public search, pagination, and accessibility polish`
8. `test(frontend): add component tests and Playwright acceptance flow`
9. `docs: add QA evidence, limitations, AI demo, video script, and PDF`

> تُنشأ الـcommits محليًا داخل مجلد المشروع فقط. لا يوجد remote ولا تُرفع أسرار.
