# Qasah Studio — Phase 1.5b: Admin CMS API Reference

> Companion to `05-api-contract.md`. All paths are relative to **`/api/v1/admin`** unless stated. Every route here requires `auth:sanctum`, an active user (`EnsureUserIsActive`), a permitted role (table below), and the `admin` limiter (120 req/min/user) unless noted. Unauthorized → `401 UNAUTHENTICATED`; wrong role → `403 FORBIDDEN`; bad CSRF → `419 CSRF_TOKEN_MISMATCH`.

---

## 1. Route Access Matrix

| Route group | Admin | Editor | Notes |
|---|:---:|:---:|---|
| `GET /dashboard` | ✅ | ✅ | Editor response omits booking data |
| `/pages`, `/posts`, `/services`, `/categories` | ✅ | ✅ | Content CRUD + publish |
| `/media` (all methods) | ✅ | ✅ | Delete guarded server-side |
| `/bookings` (all methods) | ✅ | ❌ | Includes walk-in create + status |
| `/inquiries` (GET/PATCH) | ✅ | ✅ | No create/delete admin routes (public create only) |
| `/branches`, `/barbers`, `/schedule-periods`, working-hours routes | ✅ | ❌ | Full shop configuration |
| `/navigation-items` (all methods) | ✅ | ❌ | |
| `/settings` (GET/PUT) | ✅ | ❌ | |
| `/users` (all methods) | ✅ | ❌ | Additional last-admin/self guards |
| `POST /ai/generate`, `GET /ai/generations*` | ✅ | ✅ | Limiter `ai` on generate; Editor scoped to own history |

**Publishing rule (pages, posts, services):** any transition `draft → published` sets `published_at = now()` (UTC) and any `published → draft` sets `published_at = null`. While `status = published`, edits do not change `published_at`. No future scheduling in v1.

---

## 2. Dashboard — `GET /dashboard`

**Response data (Admin shown; Editor response contains `kpis` without booking keys and `recent` without booking arrays):**
```json
{
  "success": true,
  "data": {
    "kpis": {
      "posts_published": 3,
      "posts_draft": 1,
      "active_services": 8,
      "new_inquiries": 2,
      "today_bookings": 4,
      "pending_bookings": 3,
      "upcoming_confirmed_bookings": 6,
      "active_barbers": 4
    },
    "recent": {
      "posts": [
        { "id": 1, "slug": "winter-beard-care-guide", "title_ar": "دليل العناية باللحية في الشتاء", "title_en": "Winter Beard Care Guide", "status": "published", "published_at": "2026-12-10T08:00:00Z", "updated_at": "2026-12-10T08:00:00Z" }
      ],
      "inquiries": [
        { "id": 8, "name": "ليلى أحمد", "subject": "سؤال عن باقة العريس", "status": "new", "branch": { "id": 1, "name_ar": "الفرع الرئيسي — رام الله", "name_en": "Main Branch — Ramallah" }, "created_at": "2026-12-21T08:10:00Z" }
      ],
      "bookings": [
        { "id": 31, "reference": "QS-7K3M-9X2P", "customer_name": "ليلى أحمد", "service_name_ar": "فيد ناعم", "starts_at_local": "2026-12-24T18:00:00+02:00", "status": "pending" }
      ],
      "upcoming_bookings": [
        { "id": 30, "reference": "QS-2B9D-4HKA", "customer_name": "أحمد خالد", "barber_name_ar": "طارق الخطيب", "starts_at_local": "2026-12-21T17:00:00+02:00", "status": "confirmed" }
      ]
    }
  }
}
```
- `kpis.active_services` = published, non-deleted services + packages (bookable, excluding products).
- `today_bookings` uses branch business date `Asia/Hebron`; `pending_bookings` = all pending bookings; `upcoming_confirmed_bookings` = confirmed with `ends_at >= now`, limit not applied to count.
- Recent lists max 5 each, ordered newest/soonest (Editor: posts + inquiries only).

---

## 3. Content Resources

### 3.1 Pages

| Method | Path | Role | Purpose |
|---|---|---|---|
| GET | `/pages` | Admin, Editor | List (`q`, `status`, `per_page` default 15 max 100, `page`, `sort=newest\|oldest\|title`) |
| POST | `/pages` | Admin, Editor | Create |
| GET | `/pages/{page}` | Admin, Editor | Detail |
| PATCH | `/pages/{page}` | Admin, Editor | Update (partial) |
| DELETE | `/pages/{page}` | Admin, Editor | Soft delete; `409 SYSTEM_PAGE_PROTECTED` when `is_system = true` |

**Writable fields:** `slug` (required on create, unique, lowercase `[a-z0-9-]{3,120}`, reserved words blocked: `admin`, `api`, `new`, `edit`, `book`, `services`, `blog`, `contact`), `title_ar` (required max 200), `title_en`, `excerpt_ar`, `excerpt_en`, `body_ar`, `body_en` (Markdown, max 100,000 chars), `featured_media_id` (nullable exists media), `status` (`draft|published`), `seo_title_ar`, `seo_title_en` (max 255), `seo_description_ar`, `seo_description_en` (max 320).
**Read-only:** `id`, `is_system`, `published_at`, `created_by`, `updated_by`, timestamps.
**Response fields:** all columns + `featured_media` object|null.

### 3.2 Posts

| Method | Path | Role | Purpose |
|---|---|---|---|
| GET | `/posts` | Admin, Editor | List (`q` title/slug, `status`, `category_id`, `is_featured`, `per_page`, `page`, `sort=newest\|oldest\|title`) |
| POST | `/posts` | Admin, Editor | Create |
| GET | `/posts/{post}` | Admin, Editor | Detail incl. `gallery[]` |
| PATCH | `/posts/{post}` | Admin, Editor | Update (partial) |
| DELETE | `/posts/{post}` | Admin, Editor | Soft delete (`204`) |

**Writable fields:** `category_id` (required, must be `type=post`), `title_ar` (required max 200), `title_en`, `slug` (required on create, unique), `excerpt_ar`, `excerpt_en` (max 600), `body_ar` (required, Markdown max 100,000), `body_en`, `featured_media_id`, `gallery_media_ids` (array max 8 of existing media IDs; syncs `media_attachments` collection `gallery`), `status` (`draft|published`), `is_featured` (bool), `seo_title_ar/en`, `seo_description_ar/en`.
**Server-managed:** `author_id` = current user on create (unchanged on update), `reading_minutes` computed from `body_ar` or `body_en` (approx. 200 words/min, min 1), `published_at` per publishing rule.
**Response fields:** `id, category_id, author{id,name}|null, title_ar, title_en, slug, excerpt_ar, excerpt_en, body_ar, body_en, featured_media, gallery[], status, published_at, is_featured, reading_minutes, seo{title_ar,title_en,description_ar,description_en}, created_at, updated_at`.

**Sample — create draft**
```http
POST /api/v1/admin/posts
Content-Type: application/json
X-XSRF-TOKEN: <decoded cookie>

{
  "category_id": 5,
  "title_ar": "روتين العناية قبل العيد",
  "title_en": "Pre-Eid Grooming Routine",
  "slug": "pre-eid-grooming-routine",
  "excerpt_ar": "خطوات بسيطة قبل العيد لإطلالة مرتبة.",
  "excerpt_en": "Simple steps before Eid for a sharp look.",
  "body_ar": "## قبل العيد بأسبوع\n\nابدأ بترطيب اللحية…",
  "body_en": "## One week before Eid\n\nStart with beard hydration…",
  "featured_media_id": 33,
  "gallery_media_ids": [33, 34],
  "status": "draft",
  "is_featured": false,
  "seo_title_ar": "روتين العناية قبل العيد | قصّة ستوديو",
  "seo_title_en": "Pre-Eid Grooming Routine | Qasah Studio",
  "seo_description_ar": "خطوات عملية للعناية باللحية والشعر قبل العيد.",
  "seo_description_en": "Practical beard and hair care steps before Eid."
}
```
**201 Created (abridged)**
```json
{
  "success": true,
  "message": "تم حفظ المسودة.",
  "data": {
    "post": {
      "id": 5,
      "category_id": 5,
      "author": { "id": 2, "name": "محرر قصّة ستوديو" },
      "title_ar": "روتين العناية قبل العيد",
      "title_en": "Pre-Eid Grooming Routine",
      "slug": "pre-eid-grooming-routine",
      "excerpt_ar": "خطوات بسيطة قبل العيد لإطلالة مرتبة.",
      "excerpt_en": "Simple steps before Eid for a sharp look.",
      "body_ar": "## قبل العيد بأسبوع\n\nابدأ بترطيب اللحية…",
      "body_en": "## One week before Eid\n\nStart with beard hydration…",
      "featured_media": { "id": 33, "url": "http://localhost:8000/storage/media/seed/pre-eid.webp", "alt_ar": "…", "alt_en": "…", "width": 1200, "height": 800 },
      "gallery": [ { "id": 33, "url": "http://localhost:8000/storage/media/seed/pre-eid.webp", "alt_ar": "…", "alt_en": "…", "width": 1200, "height": 800 } ],
      "status": "draft",
      "published_at": null,
      "is_featured": false,
      "reading_minutes": 3,
      "seo": { "title_ar": "روتين العناية قبل العيد | قصّة ستوديو", "title_en": "Pre-Eid Grooming Routine | Qasah Studio", "description_ar": "خطوات عملية للعناية باللحية والشعر قبل العيد.", "description_en": "Practical beard and hair care steps before Eid." },
      "created_at": "2026-12-21T12:40:00Z",
      "updated_at": "2026-12-21T12:40:00Z"
    }
  }
}
```
**Publish — `PATCH /posts/5`**
```json
{ "status": "published" }
```
→ `200`, `"status": "published"`, `"published_at": "2026-12-21T12:45:00Z"`. Draft is never returned by public endpoints before this call.

**Delete** → `204 No Content` (soft delete; media references still count for `MEDIA_IN_USE`).

### 3.3 Services / Packages / Products

| Method | Path | Role | Purpose |
|---|---|---|---|
| GET | `/services` | Admin, Editor | List (`q`, `status`, `type`, `category_id`, `is_featured`, `per_page`, `page`, `sort=newest\|oldest\|price_asc\|price_desc\|sort_order`) |
| POST | `/services` | Admin, Editor | Create |
| GET | `/services/{service}` | Admin, Editor | Detail incl. `barbers[]`, `gallery[]` |
| PATCH | `/services/{service}` | Admin, Editor | Update (partial) |
| DELETE | `/services/{service}` | Admin, Editor | Soft delete (`204`) |

**Writable fields:** `category_id` (required, `type=service`), `type` (`service|package|product`), `name_ar` (required max 200), `name_en`, `slug` (required on create, unique), `short_description_ar`, `short_description_en` (max 500), `description_ar`, `description_en` (Markdown max 100,000), `price_ils` (required numeric 0–999999.99), `duration_minutes` (required and multiple of 5 between 5 and 600 when `type` is `service|package`; must be null/omitted when `type=product`), `featured_media_id`, `gallery_media_ids` (array max 10), `barber_ids` (array of active barber IDs), `status`, `is_featured`, `sort_order` (0–9999), `seo_title_ar/en`, `seo_description_ar/en`.
**Cross-field rules**
- `type=product`: `barber_ids` must be empty/omitted; server detaches any existing barber assignments; products are never bookable.
- `type` in `service|package` and `status=published`: at least one active barber in `barber_ids` (or already attached on update) is required → 422 otherwise.
- `barber_ids` may only reference active barbers; services/packages only (`barber_service` rows).
- Price precision: numeric with up to 2 decimals; serialized as string `"50.00"`.
**Response fields:** `id, type, category{...}, name_ar, name_en, slug, short_description_ar, short_description_en, description_ar, description_en, price_ils, duration_minutes, is_bookable (type != product), featured_media, gallery[], barbers[], status, published_at, is_featured, sort_order, seo{...}, created_at, updated_at`.
**Sample create body (abridged):**
```json
{
  "category_id": 3,
  "type": "package",
  "name_ar": "باقة تجربة جديدة",
  "name_en": "New Experience Package",
  "slug": "new-experience-package",
  "short_description_ar": "وصف قصير للباقة.",
  "short_description_en": "A short package summary.",
  "description_ar": "## ما تتضمنه الباقة\n…",
  "description_en": "## What's included\n…",
  "price_ils": 150,
  "duration_minutes": 80,
  "featured_media_id": 25,
  "gallery_media_ids": [25, 26],
  "barber_ids": [1, 2, 3, 4],
  "status": "draft",
  "is_featured": false,
  "sort_order": 4,
  "seo_title_ar": "باقة تجربة جديدة | قصّة ستوديو",
  "seo_title_en": "New Experience Package | Qasah Studio",
  "seo_description_ar": "…",
  "seo_description_en": "…"
}
```

### 3.4 Categories

| Method | Path | Role | Purpose |
|---|---|---|---|
| GET | `/categories` | Admin, Editor | List (`type`, `q`, `page`, `per_page` default 50 max 100) with `items_count` |
| POST | `/categories` | Admin, Editor | Create |
| PATCH | `/categories/{category}` | Admin, Editor | Update |
| DELETE | `/categories/{category}` | Admin, Editor | Delete (`204`), or `409 DEPENDENCY_CONFLICT` if referenced |

**Writable fields:** `type` (`service|post`, required on create; immutable while referenced), `name_ar` (required max 100), `name_en`, `slug` (required on create, unique), `description_ar`, `description_en`, `sort_order` (0–9999).
**Response:** `id, type, slug, name_ar, name_en, description_ar, description_en, sort_order, items_count, created_at, updated_at`.
**Delete 409 example:**
```json
{
  "success": false,
  "message": "لا يمكن حذف التصنيف لارتباطه بعناصر حالية.",
  "error": { "code": "DEPENDENCY_CONFLICT", "details": { "reason": "CATEGORY_IN_USE", "posts_count": 2, "services_count": 0 } },
  "meta": { "request_id": "req_01J..." }
}
```

---

## 4. Media Library

| Method | Path | Role | Purpose |
|---|---|---|---|
| GET | `/media` | Admin, Editor | List (`q` filename/title/alt, `mime_type`, `sort=newest\|oldest`, `page`, `per_page` default 24 max 100) |
| POST | `/media` | Admin, Editor | Upload one image (`multipart/form-data`) |
| GET | `/media/{media}` | Admin, Editor | Detail incl. `usages[]` |
| PATCH | `/media/{media}` | Admin, Editor | Update `alt_ar`, `alt_en`, `title` |
| DELETE | `/media/{media}` | Admin, Editor | Delete unused media (`204`) or `409 MEDIA_IN_USE` |

**Upload validation:** `file` required file, `mimes:jpg,jpeg,png,webp`, `mimetypes:image/jpeg,image/png,image/webp`, max `MEDIA_MAX_KB` (5120), image dimensions ≤ `MEDIA_MAX_DIMENSION` (4096) each; re-encoded, EXIF stripped, randomized filename, stored `media/YYYY/MM/`. `alt_ar`, `alt_en`, `title` nullable strings max 255.
**Response fields:** `id, url, path, disk, file_name, original_name, mime_type, extension, size_bytes, width, height, alt_ar, alt_en, title, uploaded_by{id,name}|null, usages_count, created_at, updated_at`; detail adds `usages[]`.
**Delete blocked sample:**
```json
{
  "success": false,
  "message": "لا يمكن حذف الصورة لأنها مستخدمة حالياً.",
  "error": {
    "code": "MEDIA_IN_USE",
    "details": {
      "usages": [
        { "type": "post", "id": 1, "title": "دليل العناية باللحية في الشتاء", "field": "featured_media" },
        { "type": "service", "id": 2, "title": "فيد ناعم", "field": "gallery" },
        { "type": "setting", "id": null, "title": "home_hero.media_id", "field": "setting" }
      ]
    }
  },
  "meta": { "request_id": "req_01J..." }
}
```
`usages[].type` ∈ `page | post | service | barber | branch | setting | gallery`; soft-deleted posts/pages/services (`withTrashed`) are included in usage detection.

---

## 5. Branches & Barbers (Admin only)

### 5.1 Branches

| Method | Path | Purpose |
|---|---|---|
| GET | `/branches` | List (`q`, `is_active`, `page`, `per_page` 15 max 100) ordered `sort_order, id` |
| POST | `/branches` | Create |
| GET | `/branches/{branch}` | Detail |
| PATCH | `/branches/{branch}` | Update |
| DELETE | `/branches/{branch}` | Delete (`204`) or `409 DEPENDENCY_CONFLICT` |

**Writable fields:** `slug` (required create, unique), `name_ar`, `name_en`, `city_ar`, `city_en`, `address_ar`, `address_en`, `phone` (required, normalized to `+9705[69]XXXXXXX`; accepts `059…`, `056…`, `+970…`, `00970…`), `whatsapp` (nullable same phone rule), `email` (nullable email), `map_url` (nullable `https` URL max 500), `photo_media_id`, `slot_interval_minutes` (`15|30|60`), `is_active` (bool), `sort_order`.
**Response fields:** all columns + `photo` + `barbers_count` + `bookings_count` + timestamps.
**Delete guards:** blocked with `DEPENDENCY_CONFLICT` when barbers or bookings exist (`details.reason = "BRANCH_IN_USE"`); `branch_hours` cascade only when deletion is permitted.

### 5.2 Barbers

| Method | Path | Purpose |
|---|---|---|
| GET | `/barbers` | List (`q`, `branch_id`, `is_active`, `service_id`, `page`, `per_page` 15 max 100) ordered by branch sort then barber sort |
| POST | `/barbers` | Create |
| GET | `/barbers/{barber}` | Detail |
| PATCH | `/barbers/{barber}` | Update |
| DELETE | `/barbers/{barber}` | Delete (`204`) or `409 DEPENDENCY_CONFLICT` if bookings exist |

**Writable fields:** `branch_id` (required, exists), `name_ar`, `name_en`, `slug` (required create, unique), `title_ar`, `title_en`, `bio_ar`, `bio_en`, `photo_media_id`, `is_featured`, `is_active`, `sort_order`, `service_ids[]` (active/published or draft services & packages; products rejected 422). **Response:** all fields + `branch{...}`, `photo`, `services[]`, `bookings_count`, timestamps. **Note:** deactivating a barber hides them from public endpoints and eligibility but does not cancel existing bookings.

---

## 6. Schedule Periods & Working Hours (Admin only)

### 6.1 Schedule Periods

| Method | Path | Purpose |
|---|---|---|
| GET | `/schedule-periods` | List all periods ordered `is_default desc, starts_on asc, priority desc` |
| POST | `/schedule-periods` | Create seasonal period |
| GET | `/schedule-periods/{period}` | Detail |
| PATCH | `/schedule-periods/{period}` | Update |
| DELETE | `/schedule-periods/{period}` | Delete (`204`) or `409 DEFAULT_PERIOD_PROTECTED` |

**Response fields:** `id, slug, name_ar, name_en, starts_on, ends_on, priority, is_default, is_active, status (default|upcoming|active|past|inactive), branch_hours_count, barber_schedule_rows_count, created_at, updated_at`.
**Create body:**
```json
{
  "slug": "ramadan-1448",
  "name_ar": "رمضان ١٤٤٨",
  "name_en": "Ramadan 1448",
  "starts_on": "2027-02-08",
  "ends_on": "2027-03-09",
  "priority": 10,
  "is_active": true
}
```
**Validation:** `slug` unique; `starts_on`, `ends_on` required for non-default with `ends_on >= starts_on`; no overlap with any other active non-default period → 422 on `starts_on`/`ends_on` (`errors.starts_on: ["… overlaps with Ramadan 1448…"]`); `priority` 0–65535. `is_default` is never accepted from clients (default created only by seeder). For the default period, PATCH allows only `name_ar`, `name_en`, `priority`; changing `slug`, `starts_on`, `ends_on`, `is_active`, or `is_default` returns 422.

### 6.2 Branch Hours Matrix

| Method | Path | Purpose |
|---|---|---|
| GET | `/schedule-periods/{period}/branch-hours?branch_id={id}` | Get 7-day effective matrix for editing |
| PUT | `/schedule-periods/{period}/branch-hours/{branch}` | Upsert all 7 days for this period |

**GET 200 (abridged; 7 entries days 0–6 always present):**
```json
{
  "success": true,
  "data": {
    "branch": { "id": 1, "slug": "ramallah-main", "name_ar": "الفرع الرئيسي — رام الله", "name_en": "Main Branch — Ramallah" },
    "period": { "id": 2, "slug": "ramadan-1448", "name_ar": "رمضان ١٤٤٨", "name_en": "Ramadan 1448", "is_default": false },
    "days": [
      { "day_of_week": 0, "is_inherited": true, "source_period_id": 1, "is_closed": false, "opens_at": "10:00", "closes_at": "22:00", "spans_next_day": false },
      { "day_of_week": 1, "is_inherited": true, "source_period_id": 1, "is_closed": false, "opens_at": "10:00", "closes_at": "22:00", "spans_next_day": false }
    ]
  }
}
```
- Days with no stored row for this period display the default-period fallback (`is_inherited: true`, `source_period_id: defaultPeriod.id`).
- For the default period, resolved rows are its own stored rows (`is_inherited: false`, `source_period_id: defaultPeriod.id`).

**PUT request (must contain exactly days 0–6, each once):**
```json
{
  "days": [
    { "day_of_week": 0, "is_closed": false, "opens_at": "16:00", "closes_at": "00:30", "spans_next_day": true },
    { "day_of_week": 1, "is_closed": false, "opens_at": "16:00", "closes_at": "00:30", "spans_next_day": true },
    { "day_of_week": 2, "is_closed": false, "opens_at": "16:00", "closes_at": "00:30", "spans_next_day": true },
    { "day_of_week": 3, "is_closed": false, "opens_at": "16:00", "closes_at": "00:30", "spans_next_day": true },
    { "day_of_week": 4, "is_closed": false, "opens_at": "16:00", "closes_at": "00:30", "spans_next_day": true },
    { "day_of_week": 5, "is_closed": false, "opens_at": "16:00", "closes_at": "00:30", "spans_next_day": true },
    { "day_of_week": 6, "is_closed": false, "opens_at": "16:00", "closes_at": "00:30", "spans_next_day": true }
  ]
}
```
- Validation per day: closed → times null/omitted and `spans_next_day=false`; open → both times required, `spans_next_day` consistent with `closes_at <= opens_at`; errors keyed like `days.0.closes_at`.
- PUT writes all 7 rows for the period (copy-on-write breaks fallback inheritance for that period). `200` returns the same matrix shape with `is_inherited:false` for written rows. `default` period PUT updates default rows directly.

### 6.3 Barber Schedule Overrides

| Method | Path | Purpose |
|---|---|---|
| GET | `/schedule-periods/{period}/barbers/{barber}/schedule` | 7-day matrix (explicit or inherited branch hours) |
| PUT | `/schedule-periods/{period}/barbers/{barber}/schedule` | Upsert/clear overrides for all 7 days |

**GET 200 (abridged):**
```json
{
  "success": true,
  "data": {
    "barber": { "id": 1, "slug": "tariq-al-khatib", "name_ar": "طارق الخطيب", "name_en": "Tariq Al-Khatib" },
    "branch": { "id": 1, "slug": "ramallah-main", "name_ar": "الفرع الرئيسي — رام الله", "name_en": "Main Branch — Ramallah" },
    "period": { "id": 2, "slug": "ramadan-1448", "is_default": false },
    "days": [
      { "day_of_week": 0, "inherit": true, "is_day_off": false, "starts_at": "16:00", "ends_at": "00:30", "spans_next_day": true, "break_start": null, "break_end": null },
      { "day_of_week": 1, "inherit": false, "is_day_off": false, "starts_at": "17:00", "ends_at": "00:30", "spans_next_day": true, "break_start": "20:00", "break_end": "20:30" }
    ]
  }
}
```
**PUT request (exactly days 0–6):**
```json
{
  "days": [
    { "day_of_week": 0, "inherit": true },
    { "day_of_week": 1, "inherit": false, "is_day_off": false, "starts_at": "17:00", "ends_at": "00:30", "spans_next_day": true, "break_start": "20:00", "break_end": "20:30" },
    { "day_of_week": 2, "inherit": false, "is_day_off": true },
    { "day_of_week": 3, "inherit": true },
    { "day_of_week": 4, "inherit": true },
    { "day_of_week": 5, "inherit": true },
    { "day_of_week": 6, "inherit": true }
  ]
}
```
- `inherit: true` deletes any override row for that day (barber inherits the resolved branch hours for the date).
- `inherit: false, is_day_off: true` stores an explicit day off (all times null).
- `inherit: false, is_day_off: false` requires starts/ends with overnight-consistent `spans_next_day`; break both null or both set with `break_start < break_end`, and the break must lie within the effective shift∩branch window; otherwise 422 on `break_start`/`break_end` or `days.N.*`.
- Validation failure leaves existing rows untouched (transaction). `200` returns the updated GET shape.

---

## 7. Bookings (Admin only)

| Method | Path | Purpose |
|---|---|---|
| GET | `/bookings` | Paginated list with filters |
| POST | `/bookings` | Create walk-in/phone booking (`source=admin`) |
| GET | `/bookings/{booking}` | Detail |
| PATCH | `/bookings/{booking}/status` | Transition status |

**List query params:** `q` (reference, customer name, phone digits), `status`, `branch_id`, `barber_id`, `service_id`, `booking_date` (`YYYY-MM-DD`), `date_from`, `date_to` (max span 366 days, `date_to >= date_from`), `sort=newest|appointment_asc|appointment_desc` (default `newest`), `page`, `per_page` (default 15, max 100).
**List item fields:** `id, reference, status, source, booking_date, starts_at, starts_at_local, duration_minutes, price_ils, customer_name, customer_phone, service{id,slug,name_ar,name_en}, branch{id,slug,name_ar,name_en}, barber{id,slug,name_ar,name_en}, created_at`.
**Detail adds:** `ends_at`, `ends_at_local`, `customer{name,phone,email,notes}`, `branch{...,address_ar,address_en,phone,whatsapp}`, `admin_notes`, `created_by{id,name}|null`, `status_changed_by{id,name}|null`, `confirmed_at`, `completed_at`, `cancelled_at`, `updated_at`, `allowed_transitions[]`.

**Create walk-in — request**
```json
{
  "branch_id": 1,
  "service_id": 1,
  "barber_id": 1,
  "starts_at": "2026-12-24T18:30:00+02:00",
  "customer_name": "أحمد خالد",
  "customer_phone": "0569123456",
  "customer_email": null,
  "notes": "حجز هاتفي",
  "locale": "ar",
  "status": "confirmed",
  "admin_notes": "اتصل صباحاً وأكد الموعد"
}
```
- `status` allowed on create: `pending|confirmed` (default `confirmed`). `barber_id` required (no first-available for walk-ins). Service/conflict rules identical to public create. **201** returns booking detail; conflicts `409 SLOT_UNAVAILABLE` / `422 SLOT_NOT_BOOKABLE`.

**Status transition — `PATCH /bookings/31/status`**
```json
{ "status": "cancelled", "admin_notes": "أبلغ العميل بعدم التمكن من الحضور." }
```
- `status` required in `pending|confirmed|completed|cancelled`, must be allowed from current status (appendix table in `04b`). `admin_notes` optional string max 2000.
- Cancellation deletes slot locks inside the transaction → slots immediately bookable again.
- `422 INVALID_STATUS_TRANSITION` example:
```json
{
  "success": false,
  "message": "لا يمكن تغيير حالة الحجز من «مكتمل» إلى «ملغي».",
  "error": { "code": "INVALID_STATUS_TRANSITION", "details": { "from": "completed", "to": "cancelled", "allowed": [] } },
  "meta": { "request_id": "req_01J..." }
}
```
- No `DELETE /bookings/{booking}` route exists.

---

## 8. Contact Inquiries (Admin & Editor)

| Method | Path | Purpose |
|---|---|---|
| GET | `/inquiries` | Paginated list (`q` name/phone/email/subject/message, `status`, `branch_id`, `date_from`, `date_to`, `sort=newest\|oldest`, `page`, `per_page` 15 max 100) |
| GET | `/inquiries/{inquiry}` | Detail incl. message, `admin_notes`, handler |
| PATCH | `/inquiries/{inquiry}` | Update `status` and/or `admin_notes` |

**Response fields:** `id, name, phone, email, subject, status, message, admin_notes, locale, branch{id,slug,name_ar,name_en}|null, handled_by{id,name}|null, resolved_at, created_at, updated_at`.
**PATCH body (at least one field):** `{ "status": "in_progress", "admin_notes": "تم الاتصال، بانتظار تأكيد الموعد." }`.
- Allowed transitions: `new → in_progress`, `new → resolved`, `in_progress → resolved`, `in_progress → new`, `resolved → in_progress`, `resolved → new`; same status is a no-op (200) except timestamps unchanged. Invalid → `422 INVALID_STATUS_TRANSITION`.
- Server sets `handled_by = current user`; `resolved_at = now()` when status becomes `resolved`, cleared (`null`) otherwise.
- No admin create/delete routes; inquiries are never exposed via public endpoints.

---

### 8.1 Reviews Moderation (Admin & Editor, `reviews.manage`)

| Method | Path | Purpose |
|---|---|---|
| GET | `/reviews` | Paginated list (`q` name/title/comment, `status`, `service_id`, `barber_id`, `sort=newest\|oldest`, `page`, `per_page` 15 max 100) |
| GET | `/reviews/{review}` | Detail incl. status, moderator |
| PATCH | `/reviews/{review}/status` | `{ "status": "approved" }` or `"rejected"` |
| DELETE | `/reviews/{review}` | Soft delete (204) |

**Response fields:** `id, rating, title, comment, customer_name, locale, status, service{...}, barber{...}|null, moderated_by{id,name}|null, moderated_at, created_at, updated_at`.
- Allowed transitions: `pending → approved`, `pending → rejected`, `approved → rejected`, `rejected → approved`. Anything else → `422 INVALID_STATUS_TRANSITION` with `error.details{from,to,allowed}`.
- Server sets `moderated_by`/`moderated_at` on every successful transition. Public `GET /reviews` only ever returns `approved` rows.

---

## 9. Navigation (Admin only)

| Method | Path | Purpose |
|---|---|---|
| GET | `/navigation-items` | List (`location` optional) ordered `location, sort_order, id` |
| POST | `/navigation-items` | Create item |
| PATCH | `/navigation-items/{item}` | Update (partial) |
| DELETE | `/navigation-items/{item}` | Delete (`204`; children `parent_id` set null) |
| PUT | `/navigation-items/reorder` | Transactional reorder/parent update for a location |

**Writable fields:** `location` (`header|footer_quick|footer_legal`), `parent_id` (nullable; only allowed when `location=header`; parent must also be `header` and top-level; no self/cycles; one level max), `label_ar` (required max 80), `label_en`, `url` (required; internal path starting `/` or `https://` URL; no `javascript:`, `data:`, `//`), `target` (`self|blank`), `sort_order` (0–9999), `is_active` (bool).
**Response item:** `id, location, parent_id, label_ar, label_en, url, target, sort_order, is_active, children[]` (nested only for header convenience).
**Reorder request:** `{ "location": "header", "items": [ { "id": 1, "parent_id": null, "sort_order": 0 }, { "id": 2, "parent_id": null, "sort_order": 1 } ] }` — must include every item of that location exactly once, valid parent rules, else 422. Returns the updated location list.

---

## 10. Site Settings (Admin only)

| Method | Path | Purpose |
|---|---|---|
| GET | `/settings` | All groups with current values |
| PUT | `/settings/{group}` | Update one group (`brand`, `home_hero`, `contact`, `booking`, `seo`, `footer`) |

- Admin representation uses **flat short keys** (e.g., `logo_media_id`, `media_id`, `og_media_id` are integer IDs, not objects). Public `/site` and `/home` convert media IDs to media objects and filter by the public allowlist.
- Allowlisted keys and rules live in `config/qasah.php`; any unknown key → 422. Partial updates per group are allowed; response returns the full updated group.
- Validation examples: hex color `^#[0-9A-Fa-f]{6}$`; media IDs must exist in `media`; URLs must be `https://` or valid internal `/path`; `booking.min_notice_minutes` 0–1440; `max_advance_days` 1–180; `cancellation_hours` 0–72; email valid.

**GET `/settings` (abridged)**
```json
{
  "success": true,
  "data": {
    "groups": {
      "brand": { "name_ar": "قصّة ستوديو", "name_en": "Qasah Studio", "tagline_ar": "قصّتك تبدأ من هنا.", "tagline_en": "Your story starts here.", "logo_media_id": 1, "primary_color": "#123326", "accent_color": "#C83824", "contact_email": "hello@qasahstudio.ps" },
      "home_hero": { "is_active": true, "eyebrow_ar": "رام الله · نابلس", "eyebrow_en": "RAMALLAH · NABLUS", "title_ar": "قصّتك تبدأ من هنا.", "title_en": "Your story starts here.", "subtitle_ar": "…", "subtitle_en": "…", "primary_cta_label_ar": "احجز قصّتك", "primary_cta_label_en": "Book Your Cut", "primary_cta_url": "/book", "secondary_cta_label_ar": "تصفّح الخدمات", "secondary_cta_label_en": "Explore services", "secondary_cta_url": "/services", "media_id": 2 },
      "contact": { "phone": "+970590000001", "whatsapp": "+970590000001", "email": "hello@qasahstudio.ps", "instagram_url": null, "facebook_url": null, "tiktok_url": null },
      "booking": { "min_notice_minutes": 60, "max_advance_days": 30, "cancellation_hours": 2, "policy_ar": "…", "policy_en": "…" },
      "seo": { "default_title_ar": "…", "default_title_en": "…", "default_description_ar": "…", "default_description_en": "…", "og_media_id": 2 },
      "footer": { "about_ar": "…", "about_en": "…", "copyright_ar": "© قصّة ستوديو", "copyright_en": "© Qasah Studio" }
    }
  }
}
```
**PUT `/settings/home_hero` (abridged)**
```json
{ "settings": { "title_ar": "قصّتك تبدأ من هنا.", "media_id": 2, "primary_cta_url": "/book" } }
```
→ `200` returns the full updated `home_hero` group. Changing hero content is visible on `/` immediately (public pages are dynamic).

---

## 11. Users (Admin only)

| Method | Path | Purpose |
|---|---|---|
| GET | `/users` | List (`q` name/email, `role`, `is_active`, `page`, `per_page` 15 max 100) |
| POST | `/users` | Create staff user |
| GET | `/users/{user}` | Detail |
| PATCH | `/users/{user}` | Update profile/role/active/password |
| DELETE | `/users/{user}` | Delete (`204`) or guard error |

**Writable fields:** `name` (required max 100), `email` (required, email, unique, lowercased), `password` (required on create; optional on update only with `password_confirmation`, min 12 chars with letters and numbers), `password_confirmation`, `role` (`admin|editor`), `is_active` (bool).
**Guards**
- Actor cannot change own `role` or `is_active` → `409 SELF_ACTION_NOT_ALLOWED`; actor cannot delete self → `409 SELF_ACTION_NOT_ALLOWED`.
- Last active Admin cannot be demoted, deactivated, or deleted → `409 LAST_ADMIN_PROTECTED`.
- Password change invalidates other sessions of that user (if feasible via session table; otherwise documented future item).
**Response:** `id, name, email, role, is_active, last_login_at, created_at, updated_at` (never password/remember_token).

**Guard error example:**
```json
{
  "success": false,
  "message": "لا يمكن تعطيل آخر مدير نشط.",
  "error": { "code": "LAST_ADMIN_PROTECTED" },
  "meta": { "request_id": "req_01J..." }
}
```

---

## 12. AI Usage History (Admin & Editor)

| Method | Path | Role | Purpose |
|---|---|---|---|
| GET | `/ai/generations` | Admin, Editor | Paginated history (`feature`, `status`, `user_id` Admin only, `date_from`, `date_to`, `page`, `per_page` 15 max 100) default newest |
| GET | `/ai/generations/{generation}` | Admin, Editor | Detail incl. `input_snapshot`, `output`, usage |

- **Editor:** results are always scoped to `user_id = auth()->id()`. Passing another `user_id` returns `403 FORBIDDEN`; requesting another user's generation returns `404 NOT_FOUND` (no existence leak).
- **Admin:** sees all rows with `user{id,name}|null`.
- **Response item:** `id, user{id,name}|null, feature, provider, model, tone, locale, content_type, status, error_code, prompt_tokens, completion_tokens, latency_ms, created_at`; detail adds `input_snapshot`, `output`.
- Generation itself is documented in `05-api-contract.md` §4 (`POST /ai/generate`, limiter `ai`).

---

## 13. Admin Error Code Quick Reference

| Code | HTTP | Typical trigger |
|---|---:|---|
| `UNAUTHENTICATED` | 401 | No/expired admin session |
| `FORBIDDEN` | 403 | Editor calls `/bookings`, `/settings`, `/users`, etc.; Editor passes another `user_id` to AI history |
| `NOT_FOUND` | 404 | Missing ID or resource outside Editor AI scope |
| `CSRF_TOKEN_MISMATCH` | 419 | Missing/stale `X-XSRF-TOKEN` |
| `VALIDATION_ERROR` | 422 | FormRequest failures (unique slug, bad hours, invalid media, etc.) |
| `DEPENDENCY_CONFLICT` | 409 | Delete/retype category, branch, barber blocked by references |
| `SYSTEM_PAGE_PROTECTED` | 409 | Delete `about`, `privacy`, `terms` |
| `DEFAULT_PERIOD_PROTECTED` | 409 | Delete or mutate immutable default period fields |
| `MEDIA_IN_USE` | 409 | Delete attached media |
| `SLOT_UNAVAILABLE` / `SLOT_NOT_BOOKABLE` | 409 / 422 | Walk-in booking conflicts / rules |
| `INVALID_STATUS_TRANSITION` | 422 | Illegal booking or inquiry status change |
| `LAST_ADMIN_PROTECTED` / `SELF_ACTION_NOT_ALLOWED` | 409 | User management guards |
| `AI_LIMIT_EXCEEDED` | 429 | Hourly/daily AI cap |
| `AI_GENERATION_FAILED` / `AI_REFUSED` | 503 / 422 | Provider failure / safety refusal |

*End of Phase 1 API contract.*
