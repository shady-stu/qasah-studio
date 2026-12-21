# Qasah Studio — Phase 1.2: UX Brief, Visual Direction & Wireframes

> **Status:** Draft for approval. Wireframes are structural (low-fidelity) and RTL-first. The visual direction below is the proposed creative contract; before any UI code is written, it will be recorded as `PRODUCT.md` + a direction contract and validated against the **Impeccable** skill workflow (audit, responsive captures, finish review).

---

## 1. Design Brief

| Field | Decision |
|---|---|
| **Modes** | Public site: **Persuade** (visitor chooses a barbershop and books). Admin: **Operate** (staff complete frequent content and booking tasks quickly). |
| **Primary public audience** | Men and parents in Ramallah and Nablus, roughly 16–45, browsing on a phone — often while out, in a hurry, comparing price/time/barber trust. Arabic-first readers; some prefer English. |
| **Primary admin audience** | Shop owner/manager (Admin) and content editor (Editor) working on desktop in daylight, plus occasional phone checks for bookings/inquiries. |
| **Job to be done** | "Show me the cut/package and price, prove the shop is legitimate, and let me reserve a real time at my branch in under two minutes." |
| **Primary action** | **"احجز قصّتك" / "Book Your Cut"** → `/book`. Secondary: browse services, explore packages, WhatsApp branch. |
| **Success looks like** | Guest reaches confirmation with a valid reference in minimal steps; staff can find, confirm, or cancel a booking in seconds; editor publishes content without touching code. |
| **Product truth** | Arabic-first bilingual studio, two real branches, four named barbers, ILS pricing, Palestinian phone formats, seasonal Ramadan/Eid scheduling, human-approved AI drafting. |
| **Anti-goals** | No generic "dark + gold luxury barber" template, no fake reviews or invented statistics, no countdown timers or false scarcity, no Western-default LTR layout, no hidden fees, no all-caps typographic noise, no decorative animation that delays booking. |

---

## 2. Proposed Visual Direction — **"Olive & Vermilion Ledger"** (دفتر الزيتون والقرمزي)

### 2.1 Physical Scene & World

Late afternoon on Al-Masyoun Street: limestone walls hold a deep bottle-green steel door, a strip of vermilion barber-pole ribbon turns slowly behind glass, and a paper appointment docket sits on the counter with the next three names handwritten in ink. The brand word **قصّة** means both *haircut* and *story* — the interface treats every appointment as a numbered entry in the shop's ledger.

The public site lives in this world: deep olive-forest fields, warm limestone-paper ground, vermilion reserved for the booking action and seals, olive-lime highlights, bold Kufi headlines. The admin area is the same ledger under bright daylight: calm limestone canvas, forest navigation spine, precise tables, vermilion only for primary actions and alerts.

### 2.2 Why It Fits (and Avoids the Category Rut)

- **Grounded in place and name:** olive/limestone/forest are Palestinian landscape and material truths; "ledger/docket" turns the قصّة/haircut wordplay into a usable interface system.
- **Not the default barbershop look:** no black-and-gold vintage Americana, no brown leather and diamond patterns, no cream + high-contrast serif + terracotta AI-default combination.
- **Built for conversion:** ticket/docket motifs make price, duration, barber, branch, and status legible at a glance — ornament that carries information.

### 2.3 Color System (Design Tokens)

| Token | Hex | Role |
|---|---|---|
| `--ink` | `#101A14` | Deep olive-black text and borders |
| `--forest-900` | `#123326` | Hero fields, admin sidebar, footer |
| `--forest-700` | `#1C4A36` | Secondary fields, hover on dark |
| `--olive-700` | `#55652D` | Small text accents, secondary marks (passes AA on limestone) |
| `--olive-400` | `#9BAA5B` | Decorative highlights, chart accents, active step markers |
| `--limestone-50` | `#F7F4EC` | Main page ground |
| `--limestone-100` | `#EFE9DB` | Alternate bands, cards |
| `--limestone-300` | `#D7CFBD` | Hairlines, dividers, input borders |
| `--vermilion-600` | `#C83824` | Primary CTA, destructive emphasis (white text passes AA) |
| `--vermilion-500` | `#E04A32` | Decorative fills, focus accents on dark, large text only |
| `--success` | `#1E6B4A` | Confirmed/completed accents |
| `--warning` | `#9A5B13` | Pending/in-progress labels |
| `--danger` | `#A3261B` | Errors, cancelled states |

**Commitment strategy:** committed palette — forest and limestone own whole regions; vermilion appears only where the visitor acts or where attention is required. Admin uses the same tokens in Operate restraint (limestone canvas, forest chrome, minimal decoration).

**Contrast rule:** never rely on color alone for status. Status chips always pair a label (`قيد الانتظار` / `Pending`) with icon/shape/stripe.

### 2.4 Typography

| Role | Arabic | Latin / Numerals | Notes |
|---|---|---|---|
| Display | **Reem Kufi** (500–700) | **Barlow Condensed** (600–700) | Geometric Kufi gives signage confidence; Barlow Condensed gives ticket/scoreboard numerals |
| Body & UI | **Almarai** (300, 400, 700, 800) | **Public Sans** (400, 500, 600, 700) or Almarai Latin fallback | Highly legible at 15–17 px; full RTL shaping |
| Data / codes | Almarai 700 tabular | Barlow Condensed 600, tabular numerals | Reference codes, prices, times |

- Fonts loaded with `next/font/google` (self-hosted, `display: swap`), subset `arabic` + `latin`.
- Headline scale (desktop → mobile): 72 → 40 px hero; 44 → 30 px section; 28 → 22 px card title. Body 16–18 px; small 13–14 px; minimum 12 px only for legal microcopy.
- Arabic line-height 1.5–1.65 for body; display 1.15–1.25. No letter-spacing on Arabic text. English overlines may use 0.08em tracking; never Arabic.

### 2.5 Signature Graphic Devices (Used with Restraint)

1. **Ledger rows:** service menu rows with dotted leaders between name and price/time, like a tailor's price ledger.
2. **Appointment docket:** the booking summary and confirmation render as a ticket with a punched notch, sequence/reference code, and a "status stamp" (rotated outline stamp for `confirmed` / `pending`). On mobile it collapses into a sticky bottom bar that expands.
3. **Barber-pole ribbon:** a thin diagonal-stripe strip (forest/limestone/vermilion) marks progress (booking steps) and section transitions; never behind body text.
4. **Oversized step numerals:** `٠١`–`٠٦` / `01`–`06` in Barlow Condensed as structural anchors in the booking flow and editorial sections.
5. **Limestone grain:** very subtle CSS/SVG paper noise on large forest/limestone fields only, disabled under `prefers-reduced-motion` if animated; static texture ≤ 4% opacity.

### 2.6 Imagery & Asset Plan

- **Needed:** hero image (barber at work / interior detail with hands and tools, landscape + portrait crop), 2 branch exteriors/interiors, 4 barber portraits (consistent crop, 4:5), 8 service/package images, 3 product shots, 3 blog covers, AI-generated optional editorial illustrations.
- **Handling:** during implementation, seed locally generated/photographed placeholder assets with recorded provenance (never hotlink random stock at runtime). README lists every synthetic/demo image and what the shop should replace with real photography.
- **Treatment:** photos sit in full-bleed fields with a forest/ink gradient scrim for text contrast; duotone olive only for editorial/blog covers, not for faces. No fake before/after claims.

### 2.7 Voice & Microcopy (Arabic-first, English parallel)

| Context | Arabic (primary) | English |
|---|---|---|
| Hero eyebrow | رام الله · نابلس | RAMALLAH · NABLUS |
| Hero headline | قصّتك تبدأ من هنا. | Your story starts here. |
| Hero subtitle | حلاقة عصرية، لحية مرتّبة، ومواعيد بلا انتظار. اختر فرعك ووقتك، والباقي علينا. | Modern cuts, sharp beards, and appointments without the wait. Pick your branch and time — we handle the rest. |
| Primary CTA | احجز قصّتك | Book Your Cut |
| Secondary CTA | تصفّح الخدمات | Explore services |
| Booking step labels | الفرع · الخدمة · الحلّاق · الموعد · بياناتك · التأكيد | Branch · Service · Barber · Time · Details · Confirm |
| First available | أول حلّاق متاح | First Available |
| Empty slots | لا توجد مواعيد متاحة في هذا اليوم. جرّب تاريخاً آخر أو اختر «أول متاح». | No times left on this day. Try another date or choose “First Available”. |
| Slot taken | سبقك أحدهم إلى هذا الموعد. اخترنا لك المواعيد المتاحة حديثاً. | Someone just took that time. Here are the latest available slots. |
| Booking success | تم استلام حجزك! احتفظ برقم الحجز. | Your booking is in! Keep your reference code. |
| Draft badge | مسودة | Draft |
| AI disclaimer | ملاحظة: هذه اقتراحات أولية فقط. راجعها وعدّلها ثم احفظها أو انشرها بنفسك. | AI suggestions are drafts only. Review, edit, then save or publish yourself. |

**Arabic number display:** prices and times use Western digits (`40 ₪`, `4:30 م`) for scanability across both languages; dates use `Intl.DateTimeFormat('ar-PS')` with Latin digits option for consistency. This is a documented choice, not mixed accidental formatting.

---

## 3. Information Architecture

### 3.1 Public Routes

```
/                         Home (hero, featured barbers, packages, top services, journal)
/about                    Story, mission, branches & hours, team
/services                 Catalog: search, category/type filters, sort, pagination
/services/[slug]          Detail: gallery, price/duration, eligible barbers, Book Now / WhatsApp
/book                     Six-step booking wizard
/book/[reference]         Booking confirmation & status lookup
/blog                     Journal listing + category filter + pagination
/blog/[slug]              Article detail + related posts
/contact                  Contact details + validated inquiry form
/privacy                  Privacy policy (CMS)
/terms                    Terms + booking/cancellation policy (CMS)
not-found                 Custom 404 (bilingual, links to Home / Services / Book)
```

### 3.2 Admin Routes

```
/admin/login                       Sign in
/admin                             Dashboard KPIs + recent activity
/admin/pages  ·  /new  ·  /[id]    Pages CRUD
/admin/posts  ·  /new  ·  /[id]    Posts CRUD + AI assistant
/admin/services · /new · /[id]     Services/Products/Packages CRUD + AI assistant
/admin/categories                  Categories CRUD
/admin/media                       Media library (upload, preview, metadata, delete)
/admin/bookings · /[id]            Bookings list/detail/status/walk-in create
/admin/inquiries · /[id]           Inquiries list/detail/status
/admin/branches                    Branches CRUD (Admin)
/admin/barbers                     Barbers CRUD + services assignment (Admin)
/admin/schedule                    Periods + branch hours + barber schedules (Admin)
/admin/navigation                  Header/footer links ordering (Admin)
/admin/settings                    Branding, hero, contact, booking, SEO, footer (Admin)
/admin/users                       Users & roles (Admin)
/admin/ai-usage                    AI history (own for Editor; all for Admin)
```

### 3.3 Primary Public Journey

```
Land on / (Arabic RTL)
  → reads hero (قصّتك تبدأ من هنا) → taps "احجز قصّتك"
  → /book: Branch → Service/Package → Barber (or First Available)
  → Date & Time (live slots from Laravel)
  → Details (name, phone, notes) → Confirm
  → Confirmation docket (reference, pending status, WhatsApp link)
  → optional /book/[reference] status check
```

Secondary journeys: Home → Package highlight → Service detail → Book Now (preselects service); Blog article → Related service CTA → Book; Contact → inquiry → success panel.

---

## 4. Low-Fidelity Wireframes (RTL-first; mirror for LTR)

> In RTL, the first column in each wireframe is on the **right** side of the screen. Annotations call out mobile changes.

### 4.1 Home — Desktop (≥ 1024 px)

```
┌──────────────────────────────────────────────────────────────────────────────┐
│ [الشعار]   الرئيسية  الخدمات  الحلّاقون  المدوّنة  عنّا  اتصل بنا   [AR|EN] [احجز قصّتك] │
├──────────────────────────────────────────────────────────────────────────────┤
│  FOREST-900 FIELD                                       ┌──────────────────┐  │
│  رام الله · نابلس                                      │  [hero photo with │  │
│  قصّتك تبدأ من هنا.                                     │   olive scrim]   │  │
│  حلاقة عصرية، لحية مرتّبة، ومواعيد بلا انتظار.            │                  │  │
│  اختر فرعك ووقتك، والباقي علينا.                         │  {{barber pole}} │  │
│  [ احجز قصّتك ]  [ تصفّح الخدمات ]                        └──────────────────┘  │
│  ── ledger strip: عدد الفروع · عدد الحلّاقين · الخدمات والباقات (real DB counts) ── │
├──────────────────────────────────────────────────────────────────────────────┤
│  BARBER-POLE RIBBON divider                                                 │
│  "الأكثر طلباً"  (section title + "كل الخدمات ←")                             │
│  ┌────────────┐ ┌────────────┐ ┌────────────┐ ┌────────────┐               │
│  │ photo 4:3  │ │ photo      │ │ photo      │ │ photo      │               │
│  │ قصّة كلاسيك │ │ فيد ناعم    │ │ لحية + قصّة │ │ باقة العريس │               │
│  │ 40 ₪ · 30د │ │ 50 ₪ · 40د │ │ 65 ₪ · 50د │ │ 250 ₪ · 120د│               │
│  │   [احجز]   │ │   [احجز]   │ │   [احجز]   │ │   [التفاصيل]│               │
│  └────────────┘ └────────────┘ └────────────┘ └────────────┘               │
├──────────────────────────────────────────────────────────────────────────────┤
│  LIMESTONE-100 BAND — "تعرّف على الحلّاقين"                                    │
│  ┌───────────┐ ┌───────────┐ ┌───────────┐ ┌───────────┐                    │
│  │ portrait  │ │ portrait  │ │ portrait  │ │ portrait  │                    │
│  │ طارق الخطيب│ │ كريم منصور │ │ عمر درويش │ │ يوسف ناصر │                    │
│  │ رام الله   │ │ رام الله   │ │ نابلس     │ │ نابلس     │                    │
│  └───────────┘ └───────────┘ └───────────┘ └───────────┘                    │
├──────────────────────────────────────────────────────────────────────────────┤
│  FOREST-900 PACKAGE FEATURE — "باقات تستحق المناسبة"                           │
│  [large image 16:9]  │  باقة العريس VIP — 250 ₪ · 120 دقيقة                  │
│                      │  3–4 bullet inclusions (from service description)     │
│                      │  [ احجز الباقة ]                                     │
├──────────────────────────────────────────────────────────────────────────────┤
│  JOURNAL — "من دفتر قصّة"                                  [كل المقالات ←]   │
│  ┌─────────────────────┐ ┌─────────────────────┐ ┌─────────────────────┐    │
│  │ cover + category    │ │ cover + category    │ │ cover + category    │    │
│  │ title · 5 دقائق قراءة│ │ title · 5 دقائق قراءة│ │ title · 5 دقائق قراءة│    │
│  └─────────────────────┘ └─────────────────────┘ └─────────────────────┘    │
├──────────────────────────────────────────────────────────────────────────────┤
│  CTA BAND (vermilion accent on forest): "جاهز لقصّتك القادمة؟" [احجز الآن]      │
├──────────────────────────────────────────────────────────────────────────────┤
│  FOOTER (forest-900): brand + quick links + legal + branches + hours + WhatsApp│
└──────────────────────────────────────────────────────────────────────────────┘
```

**Mobile (< 768 px):** header collapses to logo + language toggle + hamburger (booking CTA remains visible as button). Hero stacks: text first, photo below with a barber-pole ribbon; CTAs full-width stacked or 2-up if labels fit (44 px min height). Horizontal scroll-snap rails for services/barbers with visible next peeking; packages and articles stack single column. Sticky bottom mobile action bar (`احجز قصّتك`) appears after the hero and opens `/book`.

### 4.2 Services Listing — Desktop

```
┌──────────────────────────────────────────────────────────────────────────────┐
│ Header                                                                        │
├──────────────────────────────────────────────────────────────────────────────┤
│ H1 "الخدمات والمنتجات"  + subtitle                                            │
│ [بحث.........................]  [كل الفئات ▾]  [النوع ▾]  [الترتيب ▾]          │
│ Category chips (RTL scroll): الكل · حلاقة · لحية وحلاقة · باقات · منتجات عناية   │
├──────────────────────────────────────────────────────────────────────────────┤
│  ┌──────────────┐ ┌──────────────┐ ┌──────────────┐                          │
│  │ image 4:3    │ │ image        │ │ image        │                          │
│  │ [فئة]        │ │ [فئة]        │ │ [فئة]        │                          │
│  │ اسم الخدمة    │ │ اسم الخدمة    │ │ اسم الخدمة    │                          │
│  │ وصف قصير سطران│ │ وصف قصير     │ │ وصف قصير     │                          │
│  │ 50 ₪ · 40 د  │ │ 45 ₪ · 35 د  │ │ 60 ₪ (منتج)  │                          │
│  │ [احجز الآن]  │ │ [احجز الآن]  │ │ [تواصل واتساب]│                          │
│  └──────────────┘ └──────────────┘ └──────────────┘                          │
│  [empty state when no matches: "لا توجد نتائج…" + "مسح الفلاتر"]               │
│  Pagination: [السابق] 1 2 3 [التالي]                                          │
└──────────────────────────────────────────────────────────────────────────────┘
```

**States:** initial loading = 6 skeleton cards; empty search = illustration-free type-led empty panel with clear-filters button; API error = inline retry panel preserving filters; URL always reflects filters for shareable/back-button state. Mobile: filters open in a bottom sheet; chips scroll horizontally; cards single column.

### 4.3 Service Detail — Desktop

```
┌──────────────────────────────────────────────────────────────────────────────┐
│ Breadcrumb: الرئيسية / الخدمات / فيد ناعم                                      │
├───────────────────────────────────────┬──────────────────────────────────────┤
│ GALLERY: large 4:3 image + 3 thumbs   │ STICKY BOOKING DOCKET (ticket)       │
│                                       │ [فئة: حلاقة]                          │
│ H1 "فيد ناعم — Skin Fade"              │ 50 ₪                                  │
│ description (Markdown, 3–5 lines)     │ 40 دقيقة                              │
│ "متوفر في:" [رام الله] [نابلس]         │ متاح مع: طارق الخطيب، كريم منصور        │
│                                       │ [ احجز الآن ]  (vermilion, full width) │
│ "تفاصيل الخدمة" bullet list            │ [ استفسر عبر واتساب ]                   │
│ Related services strip                 │ valid at 2 branches · free reschedule? │
│                                       │ (no invented claims — only real policy)│
└───────────────────────────────────────┴──────────────────────────────────────┘
```

Drafts and unknown slugs → 404. For products, the docket shows price, "متوفر في الفرعين" and WhatsApp CTA; no Book button. Mobile: gallery swipe carousel; booking docket becomes a sticky bottom bar showing price + "احجز الآن" (tap expands full details sheet).

### 4.4 Booking Wizard — Desktop (6 steps)

```
┌──────────────────────────────────────────────────────────────────────────────┐
│ Header (minimal)                                                             │
├──────────────────────────────────────────────────────────────────────────────┤
│ ① الفرع ─── ② الخدمة ─── ③ الحلّاق ─── ④ الموعد ─── ⑤ بياناتك ─── ⑥ التأكيد    │
│ [barber-pole progress ribbon under active steps]                             │
├──────────────────────────────────────────────┬───────────────────────────────┤
│ STEP CONTENT (main column)                    │ APPOINTMENT DOCKET (sticky)    │
│                                               │ ┌───────────────────────────┐ │
│ Step 1: two large branch selection cards     │ │ الفرع: رام الله            │ │
│ ┌─────────────────┐ ┌─────────────────┐      │ │ الخدمة: فيد ناعم           │ │
│ │ [photo] رام الله │ │ [photo] نابلس    │      │ │ الحلّاق: أول متاح          │ │
│ │ الماصيون، رام الله│ │ رفيديا، نابلس    │      │ │ الموعد: —                  │ │
│ │ مفتوح اليوم حتى 10│ │ ...             │      │ │ ─────────────────────────  │ │
│ │ [اختيار]         │ │ [اختيار]         │      │ │ المدة: 40 د · السعر: 50 ₪  │ │
│ └─────────────────┘ └─────────────────┘      │ └───────────────────────────┘ │
│                                               │  [رجوع]   [متابعة →]          │
└──────────────────────────────────────────────┴───────────────────────────────┘
```

**Step 2 — Service:** group by type tabs (خدمات / باقات); selectable rows with duration & price; selected row gets forest border + check; products excluded. Pre-selects service from `?service=slug`, validates it is available at the chosen branch.

**Step 3 — Barber:** card grid: "أول حلّاق متاح" (first, highlighted, explains "نختار لك أول حلّاق متاح في هذا الموعد") + active barbers at branch with portrait, specialty, and count of services offered. Barbers not offering the service are not listed.

**Step 4 — Date & time:**
```
┌───────────────────────────────────────────────────────────────┐
│  [< الشهر السابق]   ديسمبر ٢٠٢٦   [الشهر التالي >]              │
│  Calendar grid (Sunday–Saturday, disabled days muted, today marked)│
│  (or horizontal date strip on mobile: 7 days, swipe)           │
│  Selected date: الخميس 24 ديسمبر                                │
│  ┌─────────┐ ┌─────────┐ ┌─────────┐ ┌─────────┐              │
│  │ 4:00 م  │ │ 4:30 م  │ │ 5:00 م  │ │ 5:30 م  │              │
│  └─────────┘ └─────────┘ └─────────┘ └─────────┘              │
│  (with first-available: slot may show "متاح مع 2 حلّاقين")       │
│  closed day panel / no slots panel / error retry panel         │
└───────────────────────────────────────────────────────────────┘
```
Slots load only after date selection; stale responses are aborted/ignored; while refreshing, skeleton chips replace buttons. Selecting a slot auto-advances or enables "متابعة".

**Step 5 — Details:** full name, phone/WhatsApp (with helper "مثال: 0591234567 أو +970591234567"), optional email, optional notes (character counter 0/500), link to cancellation policy, summary of appointment. Inline validation on blur and on submit; error summary `role="alert"`.

**Step 6 — Review & Confirm:** final review of every choice; checkbox-free explicit button **"تأكيد الحجز"** (this creates the booking, not payment). On success, replace wizard with confirmation docket:
```
┌───────────────────────────────────────────────┐
│  ✓ تم استلام حجزك                             │
│  رقم الحجز: QS-7K3M-9X2P   [status: pending]  │
│  فيد ناعم · طارق الخطيب · رام الله             │
│  الخميس 24 ديسمبر · 5:30 م · 40 دقيقة · 50 ₪   │
│  [أرسل التفاصيل عبر واتساب]  [إضافة للتقويم]    │
│  "سنؤكد حجزك هاتفياً أو عبر واتساب."            │
│  [العودة للرئيسية]                             │
└───────────────────────────────────────────────┘
```

**Mobile booking:** single column; stepper compresses to `الخطوة 4 من 6` + progress ribbon; sticky bottom bar shows total + primary CTA; summary opens as a bottom sheet. Date strip replaces calendar grid; time slots 2-column grid with 44 px min height.

### 4.5 Blog Listing & Article

```
BLOG LIST (/blog)                              ARTICLE (/blog/[slug])
┌──────────────────────────────┐               ┌────────────────────────────────────┐
│ H1 "من دفتر قصّة"             │               │ Breadcrumb                         │
│ category chips: الكل · لحية ·  │               │ [category] · 12 نوفمبر · 5 دقائق    │
│   موضة · مناسبات             │               │ H1 article title                   │
│ ┌──────────────────────────┐ │               │ [cover image 16:9, full content width]│
│ │ [cover 16:9] [category]  │ │               │ Markdown body (max 68ch, RTL)      │
│ │ title · excerpt · meta   │ │               │ pull quote, H2/H3, lists           │
│ └──────────────────────────┘ │               │ ── related service CTA docket ──    │
│ (repeated, 9 per page)       │               │ Related posts (3 cards)            │
│ pagination                   │               │                                    │
└──────────────────────────────┘               └────────────────────────────────────┘
```

### 4.6 Contact — Desktop

```
┌──────────────────────────────────────────────────────────────────────────────┐
│ H1 "تواصل معنا"  + short lead                                                │
├────────────────────────────────────┬─────────────────────────────────────────┤
│ FORM (60%)                          │ BRANCH CARDS (40%)                      │
│ الاسم الكامل *                      │ ┌ رام الله — الماصيون ──────────────┐  │
│ رقم الهاتف / واتساب *               │ │ address · opened today 10:00–22:00 │  │
│ البريد الإلكتروني (اختياري)          │ │ [اتصال]  [واتساب]  [الاتجاهات]      │  │
│ الفرع (اختياري) ▾                   │ └───────────────────────────────────┘  │
│ الموضوع *                           │ ┌ نابلس — رفيديا ───────────────────┐  │
│ الرسالة * (textarea + counter)      │ │ ...                                 │  │
│ [إرسال الرسالة]                     │ └───────────────────────────────────┘  │
│ success panel / field errors        │ Weekly hours table (dynamic periods)    │
└────────────────────────────────────┴─────────────────────────────────────────┘
```

Honeypot field hidden from users and assistive tech. After success, form is replaced by a confirmation panel with "إرسال رسالة أخرى". Mobile stacks branch cards above or below the form (branch info first for quick calls; form follows).

### 4.7 Admin — Operate Mode

The admin uses the same palette with lower ornament: **forest-900 sidebar**, **limestone-50 canvas**, white/limestone cards with 1 px `limestone-300` borders, 8 px radius, dense but breathable tables. No barber-pole ribbons, no display Kufi inside forms (use Reem Kufi only for page titles, Almarai/Public Sans for UI).

**Login (`/admin/login`):** split screen — forest-900 brand panel with logo, tagline, and branch names (hidden on mobile); limestone form card with email, password, show/hide, inline errors, loading button, throttling message, link back to public site. No demo credentials printed on the page.

**Shell:**
```
┌───────────────┬──────────────────────────────────────────────────────────────┐
│ FOREST SIDEBAR│ Topbar: page title · branch-time clock · [AR|EN] · user menu  │
│ [logo]        ├──────────────────────────────────────────────────────────────┤
│ الرئيسية       │                                                              │
│ المحتوى       │  Page content                                                │
│  الصفحات      │                                                              │
│  المقالات     │                                                              │
│  الخدمات      │                                                              │
│  التصنيفات    │                                                              │
│ الوسائط       │                                                              │
│ الحجوزات (Admin)│                                                            │
│ الاستفسارات   │                                                              │
│ الإعدادات     │                                                              │
│  الفروع      │                                                              │
│  الحلّاقون    │                                                              │
│  المواعيد     │                                                              │
│  التنقل       │                                                              │
│  المستخدمون   │                                                              │
│ المساعد الذكي │                                                              │
│ [تصغير القائمة]│                                                              │
└───────────────┴──────────────────────────────────────────────────────────────┘
```
Mobile admin: top bar with hamburger opening a drawer sidebar; tables become stacked cards or horizontally scrollable with sticky first column; destructive actions remain in overflow menus.

**Dashboard:**
```
┌──────────────────────────────────────────────────────────────────────────────┐
│ "صباح الخير، [الاسم]" + quick actions: [+ مقال] [+ خدمة] [+ حجز هاتفي]         │
├──────────────┬──────────────┬──────────────┬──────────────┬─────────────────┤
│ مقالات منشورة │ مسودات       │ خدمات نشطة   │ استفسارات جديدة│ حجوزات اليوم     │
│     12       │     3        │     8        │      5        │       4         │
├──────────────┴──────────────┴──────────────┴──────────────┴─────────────────┤
│ حجوزات قادمة / قيد الانتظار (table: reference, customer, service, time, status, [عرض]) │
│ أحدث المقالات (list, status, edit link)   │ أحدث الاستفسارات (status, name, branch, time) │
└──────────────────────────────────────────────────────────────────────────────┘
```
Editor dashboard omits booking widgets and shows a note only if they lack Admin access — never fake zero-count cards.

**Content Editor (Post / Service / Page):**
```
┌──────────────────────────────────────────────────────────────┬───────────────┐
│ Top bar: [رجوع]  إنشاء مقال جديد       [حفظ كمسودة] [نشر]     │  AI ASSISTANT │
├──────────────────────────────────────────────┬───────────────┤  (sheet/panel)│
│ MAIN COLUMN (70%)                            │ SIDEBAR (30%) │  ┌──────────┐ │
│ العنوان (عربي) *                             │ الحالة: مسودة  │  │نوع المحتوى│ │
│ Title (English)                              │ Slug [.....]   │  │الموضوع   │ │
│ Slug (auto from title, editable)             │ التصنيف ▾      │  │الفرع ▾   │ │
│ المقتطف / Excerpt                            │ صورة بارزة     │  │النبرة ▾  │ │
│ المحتوى (Markdown editor + toolbar + preview)│ SEO title      │  │الجمهور   │ │
│   ────────────────────────────────────────   │ SEO description│  │كلمات مفتاحية│ │
│   [كتابة] [معاينة]                           │ [عدّاد 0/160]  │  │اللغة ▾   │ │
│ SEO (collapsible or sidebar)                 │ تاريخ النشر     │  │[توليد اقتراح]│ │
│                                              │ [حذف]          │  └──────────┘ │
│                                              │               │  (preview stage│
│                                              │               │   editable     │
│                                              │               │   fields +     │
│                                              │               │   "إدراج"      │
│                                              │               │   "تجاهل")     │
└──────────────────────────────────────────────┴───────────────┴───────────────┘
```

**AI Assistant interaction (Post, Service, Page editors):**
1. Editor opens the "المساعد الذكي" side sheet, fills the brief inputs, clicks **"أنشئ اقتراحاً"**.
2. Loading state shows progress text ("جارٍ كتابة الاقتراح…") and keeps the form usable; Cancel aborts the request.
3. Result appears in an editable preview: summary, meta title, meta description, body (Markdown preview + raw textarea toggle), suggested keywords. A visible banner states: **"اقتراحات ذكاء اصطناعي — راجعها وعدّلها قبل الحفظ. لا يتم حفظ أو نشر أي شيء تلقائياً."**
4. Editor edits fields in the preview, then per-field or all at once clicks **"إدراج في النموذج"**, which merges values into the form fields (overwriting a non-empty field requires inline confirmation). Nothing is persisted until **حفظ كمسودة** or **نشر**.
5. Errors (timeout, limit, provider failure) show a calm inline alert with Retry and "المتابعة يدوياً"; previous form content is never lost.

**Services editor specifics:** type switcher (`خدمة / باقة / منتج`) dynamically toggles duration; price input with `₪` suffix; category select; "الحلّاقون المؤهلون" multi-select chips; gallery picker from Media Library.

**Media Library:** top dropzone + "اختيار ملفات"; grid of 4:5 thumbnails with filename, dimensions, size; side drawer for preview, alt AR/EN, title, copy URL, usage list ("مستخدم في: مقال …") and Delete (disabled with tooltip when in use; server returns 409 as final guard). Upload progress per file; failures listed with reason (type/size).

**Bookings (Admin):**
```
┌──────────────────────────────────────────────────────────────────────────────┐
│ H1 "الحجوزات"  [+ حجز هاتفي / حضور]                                           │
│ [بحث بالرقم/الاسم/الهاتف.....] [الحالة ▾] [الفرع ▾] [الحلّاق ▾] [التاريخ ▾]    │
├──────────┬─────────┬───────────┬──────────┬──────────────┬─────────┬────────┤
│ المرجع   │ العميل   │ الخدمة     │ الفرع    │ الموعد        │ الحالة   │ إجراء  │
│ QS-7K3M  │ ليلى أحمد│ فيد ناعم   │ رام الله │ 24/12 5:30 م  │ ● pending│ [عرض]  │
└──────────┴─────────┴───────────┴──────────┴──────────────┴─────────┴────────┘
```
Detail drawer/page shows customer contacts, notes, snapshot price/duration, timestamps, admin notes, and only valid next-status buttons (`تأكيد`, `إكمال`, `إلغاء`); cancellation requires typed/confirm dialog explaining slot release.

**Schedules editor:**
```
┌──────────────────────────────────────────────────────────────────────────────┐
│ "المواعيد الموسمية"  [+ فترة جديدة]   الفترة النشطة: [رمضان ١٤٤٨ ▾]             │
│ الفترات: عادية (افتراضية) · رمضان ١٤٤٨ · عيد الفطر                            │
├──────────────────────────────────────────────────────────────────────────────┤
│ تبويبات: ساعات الفروع | جداول الحلّاقين                                        │
│ جدول أسبوعي (الأحد → السبت): [مفتوح/مغلق] [من] [إلى] [يمتد لليوم التالي ☐]     │
│ [نسخ من الفترة الافتراضية]  [حفظ التغييرات]                                    │
└──────────────────────────────────────────────────────────────────────────────┘
```
Admin can set a period's date range and priority; overlap validation error appears at the top and next to date fields.

---

## 5. Component Inventory (Reusable)

**Public UI primitives:** `Button` (primary/secondary/ghost/whatsapp/danger, sizes, loading), `IconButton`, `Badge`/`StatusChip`, `Input`, `Textarea`, `Select`, `Checkbox`, `PhoneInput`, `FormField` (label, hint, error, `aria-describedby`), `Card`, `ServiceCard`, `BarberCard`, `PackageFeature`, `PostCard`, `CategoryChips`, `Pagination`, `EmptyState`, `ErrorState`, `Skeleton` variants, `SectionHeading`, `Breadcrumbs`, `Modal`/`Dialog`, `Sheet` (bottom sheet mobile / side sheet desktop), `Toast`, `Accordion`, `Tabs`, `Stepper`, `BookingDocket`, `DateStrip`, `SlotGrid`, `TimeSlotButton`, `WhatsAppLink`, `MarkdownContent`, `LanguageToggle`, `MobileNav`.

**Admin UI:** `AdminShell`, `Sidebar`, `Topbar`, `DataTable` (sort, selection-free, empty/loading/error), `FilterBar`, `KpiCard`, `StatusBadge`, `SlugField`, `MediaPicker`, `MediaGrid`, `UploadDropzone`, `MarkdownEditor`, `SeoFields`, `PublishBox`, `AiAssistantPanel`, `AiSuggestionPreview`, `ConfirmDialog`, `DrawerForm`, `WeeklyHoursEditor`, `BarberScheduleEditor`, `BookingStatusActions`, `InquiryStatusActions`, `ToastProvider`.

Every data-bound component supports `loading`, `empty`, `error`, and success states explicitly.

---

## 6. Interaction, Motion & Accessibility

### Motion Grammar
- One orchestrated entrance per public page: hero text and docket reveal with a 450 ms stagger; below-fold sections reveal once on intersection (subtle 12 px rise + fade), never re-trigger.
- Booking step changes slide/fade 180 ms in the reading direction (RTL mirrors sign). Slot refresh crossfades; active selection uses a 140 ms fill.
- Status stamp on booking confirmation presses in once (scale 1.08 → 1, 220 ms) with a subtle ring; no confetti, no looping motion.
- `prefers-reduced-motion: reduce` removes transforms/parallax and uses opacity-only or instant changes. Content is always visible without JS animation.

### Layout & Spacing
- 12-column grid, max content width 1200 px, admin max 1440 px. Spacing scale 4/8/12/16/24/32/48/64/96/128. Section rhythm: 96–128 px desktop, 64–80 px mobile; more space above a heading than below.
- Radii: 2 px for ticket/docket edges and inputs (crisp ledger feel), 8 px for admin cards, 999 px only for pills/chips. Borders carry structure (1–2 px ink/limestone) before shadows.
- Touch targets ≥ 44×44 px; sticky mobile CTA accounts for safe-area insets.

### Accessibility Checklist (Design-Level)
- Landmarks: `header`, `nav`, `main`, `footer`; one `h1` per page; logical heading order.
- Focus: visible 2 px focus ring (`vermilion-500` on light, `limestone-50` on dark) with 2 px offset; skip-to-content link first in tab order.
- Forms: persistent visible labels; hints and errors connected via `aria-describedby`; errors announced; invalid fields keep user input.
- Booking stepper: `aria-current="step"`, step changes move focus to the step heading; slots are real buttons with full accessible names (`"5:30 مساءً، متاح مع طارق وكريم"`).
- Color contrast checked for every token pair; status never color-only; photos have meaningful localized `alt` (from media alt fields, fallback decorative `alt=""`).
- Dialogs/sheets trap focus, close on Escape, restore focus to trigger; body scroll locked.
- Language toggle updates `<html lang dir>` and page metadata; Arabic screen-reader labels checked against mixed Latin (prices, codes wrapped with `dir="ltr"` where needed).

### Empty / Error / Loading Copy Direction
- Always say what happened, why if known, and the next action. Example: "تعذّر تحميل المواعيد. تحقّق من اتصالك وحاول مرة أخرى." [إعادة المحاولة].
- Never expose HTTP codes or stack traces to visitors; admin sees a friendly message plus request ID for support.

---

## 7. UX Risks & Mitigations

| Risk | Mitigation |
|---|---|
| Arabic RTL layout bugs in third-party widgets | Build primitives in-house with logical CSS properties (`margin-inline`, `inset-inline`, `text-align: start`); test RTL by default and LTR as the variant. |
| Overnight Ramadan slots confuse date labels | Slots carry explicit local time + "(بعد منتصف الليل)" note when past midnight; summary always shows full weekday/date and time. |
| Sticky booking docket crowds small screens | Collapses to a 56 px bottom bar + expandable sheet; never covers form fields or the mobile keyboard. |
| First Available ambiguity | Explain the rule inline; after creation show the assigned barber clearly; if auto-pick changes due to conflict, user gets the next available barber only when "First Available" was chosen. |
| Admin data density on mobile | Admin primary use is desktop; mobile supports lists + status changes, while complex editing shows a "best on desktop" hint without blocking. |
| AI output mistaken for final copy | Persistent draft disclaimer, editable preview, explicit insert step, no auto-save; generated text is never shown publicly until a human publishes. |
| Slow hero photography on 3G | Responsive `next/image` sizes, AVIF/WebP, LCP preload for hero, strict width/height; fonts subset and `display: swap`. |

---

## 8. How the Impeccable Skill Is Applied

- **Now (planning):** this UX brief follows the skill's `shape`/`new-work` principles — audience scene, product truth, world grounded in place, anti-goal list against category defaults, explicit states/ranges, accessibility contract.
- **Before UI code (Phase 4):** write `PRODUCT.md` (confirmed product truth), record the chosen visual direction and surface brief/`DESIGN.md` tokens, implement with the committed world, then run screenshot capture at desktop/mobile, RTL/LTR, and interactive states, detector checks, and finish review. If the chosen direction changes, the visual contract is replaced before building rather than patched.
- **Admin (Operate mode):** ambition shows as precision — clear hierarchy, fast forms, calm surfaces — not decorative motifs.

*End of Phase 1.2 — proceed to `03-architecture.md`.*
