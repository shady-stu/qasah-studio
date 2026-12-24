# عرض AI الحقيقي (Gemini) — Responsible Demo

الميزة تُنفّذ فعليًا عبر Laravel → Gemini API. المزوّد الوهمي (`AI_PROVIDER=fake`) مخصّص للاختبارات والعمل دون إنترنت فقط، ولا يُستخدم كدليل على التكامل الحقيقي.

## 1. الضبط المحلي (لا تضع المفتاح في المستودع)

في `backend/.env`:

```dotenv
AI_PROVIDER=gemini
AI_MODEL=gemini-2.5-flash
AI_API_KEY=ضع-مفتاحك-هنا
AI_TIMEOUT_SECONDS=25
AI_RATE_LIMIT_PER_HOUR=20
AI_DAILY_LIMIT_PER_USER=60
AI_MAX_OUTPUT_TOKENS=2000
```

ثم:

```powershell
cd backend
php artisan config:clear
php artisan serve --host=127.0.0.1 --port=8000
```

المفتاح يُقرأ على الخادم فقط (`config/qasah.php` → `GeminiProvider`)، ولا يصل إلى JavaScript في المتصفح. `.env` مستثنى من Git.

## 2. سيناريو العرض (5 دقائق)

1. سجّل الدخول كمدير/محرر → **مساعد المحتوى**.
2. اختر «وصف خدمة»، الموضوع: «باقة العريس»، النبرة: «فاخرة»، اللغة: «عربي»، الطول: «متوسط»، كلمات: «عرس، حلاقة، رام الله».
3. اضغط **توليد الاقتراح** → لاحظ مؤشر التحميل، ثم الظهور الفوري للنسخة القابلة للتعديل (ملخّص/عنوان SEO/وصف/نص/كلمات).
4. عدّل جملة في النص لإثبات أن المحرّر يتحكم.
5. اضغط **حفظ كمسودة** → اختر التصنيف والـslug → «إنشاء المسودة الآن» → «فتح المحرّر».
6. أضف حلّاقًا (للخدمات) ثم **نشر** → افتح الموقع العام وتحقّق من الظهور.
7. اذهب إلى **سجل التوليد** وافتح السجل → provider/model/tokens/hash/المدخلات/المخرجات.

## 3. ما يجب إظهاره في التقييم
- أن الطلب يمر عبر Laravel (Network tab: `/api/v1/admin/ai/generate`) وليس مباشرة إلى Google.
- أن المفتاح غير موجود في حزمة المتصفح (ابحث في Sources عن `AIza` — لن تجده).
- أن «الحفظ» يتطلب ضغط زر صريح، وأن المحتوى يُنشأ كمسودة (`status=draft`) ولا يُنشر تلقائيًا.
- سجل `ai_generations` كدليل تدقيق (نجاح/فشل/رفض + زمن الاستجابة).

## 4. معالجة الأخطاء والحدود
- مفتاح خاطئ/انقطاع → `503 AI_GENERATION_FAILED` مع رسالة آمنة، وسجل فشل.
- رفض المزوّد → `422 AI_REFUSED`، وسجل `rejected`.
- تجاوز الحد → `429 AI_LIMIT_EXCEEDED` مع `details.scope=daily|hourly` و`Retry-After`.
- المهلة 25 ثانية عبر `Http::timeout(...)`.
- الاختبارات الآلية تستخدم المزوّد الوهمي حصرًا (`AI_PROVIDER=fake` في `phpunit.xml`) — مطابق لمتطلب «mocked provider responses».
- `AiProvidersHttpTest` يختبر عقد HTTP الحقيقي للمزوّدين عبر `Http::fake`: شكل الطلب إلى `generativelanguage.googleapis.com` / `api.openai.com`، ترويسات المصادقة، فهم الاستجابة والرموز، وخرائط الأخطاء (`NOT_CONFIGURED` / `RATE_LIMITED` / `REFUSED` / `INVALID_OUTPUT`) دون أي مفتاح حقيقي أو اتصال حي.

## 5. ملاحظة خصوصية
لا تُرسل بيانات زبائن أو حجوزات إلى المزوّد؛ المدخلات هي موضوع/نص تحريري فقط. راجع سياسة المزوّد قبل الإنتاج، وفعّل تقييد الاستخدام والتكلفة.

## 6. OpenRouter (الموصى به للعرض)

OpenRouter يوفّر واجهة OpenAI-compatible؛ لذلك يستخدم Laravel نفس ناقل
`OpenAiProvider` (Bearer + `/chat/completions` + وضع JSON) مع Base URL ونموذج
OpenRouter. للتشغيل الفعلي ضع مفتاحك في `backend/.env` المحلي فقط (لا يُرفع أبداً):

```dotenv
AI_PROVIDER=openrouter
OPENROUTER_API_KEY=sk-or-v1-...ضع-مفتاحك-هنا
AI_MODEL=openai/gpt-4o-mini
AI_TIMEOUT_SECONDS=25
```

اختيارياً غيّر `AI_MODEL` لأي نموذج يدعم JSON Mode لدى OpenRouter
(مثلاً `google/gemini-2.5-flash`)، ثم:

```powershell
cd backend
php artisan config:clear
php artisan serve --host=127.0.0.1 --port=8000
```

بعدها جرّب من الواجهة: **مساعد المحتوى** ← املأ الموضوع ← «توليد الاقتراح».
ستظهر الترويسة في سجل التوليد باسم المزود `openrouter` والنموذج المختار.
العقد مغطّى في `AiProvidersHttpTest::test_openrouter_binding_uses_openai_compatible_endpoint`
(محاكاة HTTP فقط، بلا مفتاح حقيقي). بدون مفتاح صالح يُرجع النظام
`503 AI_GENERATION_FAILED` آمناً ولا ينهار ولا ينشر شيئاً تلقائياً.

> **Windows/WAMP SSL (cURL error 60):** إن ظهر في سجل التدقيق `UPSTREAM_ERROR`
> رغم صحة المفتاح، فغالباً `openssl.cafile` فارغ في PHP. حمّل
> `https://curl.se/ca/cacert.pem` وضع مساره في `php.ini`:
> `openssl.cafile="C:/path/cacert.pem"` ثم أعد تشغيل خادم Laravel.
> تحقق آلياً في أي وقت: `node frontend/scripts/verify-ai-live.mjs`
> (يكتب `docs/demo/ai-live-proof.png`).
