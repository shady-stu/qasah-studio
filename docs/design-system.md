# نظام التصميم — دفتر الزيتون والقرمزي

نظام بصري عربي أولاً مبني على دفتر حسابات ورقي: زيتوني عميق، قرمزي للتمييز، وورق كريمي، مع تفاصيل ذهبية وحدود رقيقة. التنفيذ في `frontend/src/app/globals.css` (Tailwind 4 `@theme` + مكوّنات CSS).

## الألوان / Tokens

| Token | القيمة | الاستخدام |
| --- | --- | --- |
| `--color-olive-950` | `#0b2118` | خلفيات داكنة، الشريط العلوي، تذييل |
| `--color-olive-900` | `#123326` | اللون الأساسي، الأزرار الرئيسية |
| `--color-olive-800/700` | `#1a4232 / #27513e` | حالات hover، شرائح |
| `--color-olive-300/200/100` | `#a8bcae / #cfdccf / #e6ecdf` | حدود ناعمة، خلفيات شرائح |
| `--color-vermilion` | `#c83824` | CTA، الأسعار، التمييز |
| `--color-vermilion-dark` | `#a52a19` | hover، أخطاء |
| `--color-vermilion-soft` | `#f6e2dc` | خلفيات الأخطاء |
| `--color-paper` | `#f6f1e6` | خلفية الصفحة |
| `--color-paper-2/3` | `#efe8d8 / #e7dfcb` | أسطح ثانوية، حدود |
| `--color-gold` | `#b99643` | تفاصيل، نجوم، شعار |
| `--color-gold-soft` | `#ecd9a8` | تدرّجات، شارات |
| `--color-ink` | `#14170f` | النص الأساسي |
| `--color-ink-soft` | `#3c4034` | نص ثانوي |
| `--color-line` | `#d8d0bd` | الحدود |

## الخطوط
- Sans: `IBM Plex Sans Arabic` ثم `Segoe UI`/Tahoma. العربية أولاً.
- Display: `Fraunces` للاتينية و`Amiri` للعربية عند التوفر، ثم Georgia.
- العربية: `line-height` أوسع (1.25 للعناوين و2 للنص) و`letter-spacing: 0`.

## المكوّنات
- `.btn` + `btn-primary | btn-accent | btn-ghost | btn-light | btn-danger` + `btn-sm`.
- `.card`, `.card-pad`, `.panel`, `.paper-texture` (نسيج ورقي دقيق).
- `.eyebrow` (خط + عنوان صغير)، `.display` (عناوين)، `.lede` (مقدمة).
- `.badge` variants: olive / vermilion / gold / neutral.
- `.chip` للفلاتر (مع `data-active`).
- `.input`, `.textarea`, `.select`, `.label`, `.hint`, `.field-error`.
- `.prose-qs` لمحتوى Markdown من CMS.
- إداري: `.admin-shell`, `.admin-sidebar`, `.admin-nav-link`, `.admin-card`, `.table`, `.stat-tile`.
- حركة: `.fade-up`, `.spin`, `.skeleton` مع احترام `prefers-reduced-motion`.
- تحريري/تفاعلي: `.reveal` (ظهور عند التمرير، يبقى مرئيًا بدون JS)، `.marquee` (شريط متحرك يتوقف عند التحويم)، `.seal` (ختم دائري)، `.nav-link` (خط سفلي ذهبي للنشط)، `.confetti` (احتفال نجاح الحجز).
- إدارة: `CommandPalette` (`Ctrl/Cmd+K`، تصفية حسب الصلاحيات، Arrow/Enter/Esc)، شارة حالة مفتوح/مغلق في الهيدر، شريط حجز ثابت لصفحة الخدمة على الجوال، وJSON-LD.

## قواعد UX
- RTL افتراضي مع `dir="ltr"` للحقول التقنية (هاتف، slug، مراجع).
- كل زر/رابط له حالة focus مرئية، والنماذج تعرض أخطاء الحقول بجانبها.
- الحالات: تحميل (skeleton/spinner)، فراغ (EmptyBlock)، خطأ (ErrorPanel مع إعادة المحاولة).
- الصور `<img loading="lazy">` من أصل Laravel مع `alt` عربي/إنجليزي.
- لا اعتماد على لون وحده للدلالة: الشارات تحمل نصاً واضحاً.
