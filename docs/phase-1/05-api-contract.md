# Qasah Studio — Phase 1.5: REST API Contract (Public, Auth, Booking, Inquiries, AI)

> **Status:** Draft for approval. **Base URL (local):** `http://localhost:8000/api/v1` (paths below are relative to this base unless stated). **Auth cookie endpoint:** `GET http://localhost:8000/sanctum/csrf-cookie`.
> **Admin CMS reference:** `05b-api-admin-reference.md`.
> **Content negotiation:** `Accept: application/json`; request bodies JSON UTF-8 except media upload (`multipart/form-data`). Every response carries `X-Request-Id`. `Accept-Language: ar|en` localizes server messages and validation errors; content fields are always returned in both languages as flat `*_ar` / `*_en` keys.

---

## 1. Conventions

### 1.1 Data Formats
- **Naming:** `snake_case` JSON keys.
- **IDs:** positive integers (`BIGINT UNSIGNED`). Public booking lookup uses `reference`, not `id`.
- **Money:** decimal strings with two places, e.g. `"price_ils": "50.00"` (avoids float rounding).
- **Dates/times:** ISO-8601 UTC with `Z` for stored instants (`starts_at`, `ends_at`, `created_at`, `published_at`). Booking/availability responses also include local forms with offset, e.g. `starts_at_local: "2026-12-24T16:00:00+02:00"`. Plain business dates use `YYYY-MM-DD`.
- **Bilingual content:** both `*_ar` (required in storage) and `*_en` (nullable) are returned; clients choose with English → Arabic fallback.
- **Media objects** (embedded): `{ "id": 12, "url": "http://localhost:8000/storage/media/2026/12/abc.webp", "alt_ar": "…", "alt_en": "…", "width": 1600, "height": 1067 }` or `null`.
- **Soft-deleted content:** absent from all public endpoints and from admin lists unless `trashed=1` is explicitly supported (v1 admin lists hide trashed; optional `trashed=1` filter Admin only).

### 1.2 Success Envelope

Single resource / action:
```json
{
  "success": true,
  "message": "Optional localized message",
  "data": { }
}
```
Collections add pagination:
```json
{
  "success": true,
  "data": [ ],
  "meta": {
    "current_page": 1,
    "per_page": 12,
    "total": 11,
    "last_page": 1,
    "from": 1,
    "to": 11
  },
  "links": {
    "first": "http://localhost:8000/api/v1/services?page=1",
    "last": "http://localhost:8000/api/v1/services?page=1",
    "prev": null,
    "next": null
  }
}
```
Non-paginated contextual metadata (e.g., availability) is placed in `meta` (free-form object, no pagination keys). `204 No Content` has an empty body.

### 1.3 Error Envelope

```json
{
  "success": false,
  "message": "Human-readable localized message",
  "error": {
    "code": "VALIDATION_ERROR",
    "details": { }
  },
  "errors": {
    "customer_phone": ["The phone number must be a valid Palestinian mobile number."]
  },
  "meta": { "request_id": "req_01J..." }
}
```
- `error.code` is a stable machine code. `error.details` is optional (e.g., media usages, slot unbookable reason).
- `errors` is present only for field-level validation failures (422) and contains arrays of messages keyed by field.
- `meta.request_id` also equals the `X-Request-Id` response header.

### 1.4 Error Codes & HTTP Statuses

| HTTP | `error.code` | When |
|---:|---|---|
| 400 | `BAD_REQUEST` | Malformed JSON or invalid query structure |
| 401 | `UNAUTHENTICATED` | Missing/expired admin session |
| 403 | `FORBIDDEN` | Authenticated role lacks permission |
| 403 | `ACCOUNT_DISABLED` | Valid credentials but `is_active = false` |
| 404 | `NOT_FOUND` | Missing route/model, unpublished content, unknown booking reference |
| 405 | `METHOD_NOT_ALLOWED` | Wrong HTTP verb |
| 409 | `SLOT_UNAVAILABLE` | Race: requested slot block already locked (fixed barber) |
| 409 | `MEDIA_IN_USE` | Media deletion blocked; `error.details.usages[]` lists references |
| 409 | `DEPENDENCY_CONFLICT` | Category/branch/barber referenced by other records |
| 409 | `SYSTEM_PAGE_PROTECTED` | Deleting a seeded system page |
| 409 | `DEFAULT_PERIOD_PROTECTED` | Deleting/deactivating the default schedule period |
| 409 | `LAST_ADMIN_PROTECTED` / `SELF_ACTION_NOT_ALLOWED` | User-management guard |
| 415 | `UNSUPPORTED_MEDIA_TYPE` | Non-JSON body where JSON required, or invalid upload type |
| 419 | `CSRF_TOKEN_MISMATCH` | Missing/expired CSRF token on stateful admin request |
| 422 | `VALIDATION_ERROR` | Input validation; `errors` map present |
| 422 | `SLOT_NOT_BOOKABLE` | Requested booking fails deterministic rules; `error.details.reason` |
| 422 | `INVALID_STATUS_TRANSITION` | Booking/inquiry transition not allowed |
| 422 | `AI_REFUSED` | AI provider safety refusal |
| 422 | `SCHEDULE_INVALID` | Break outside shift / invalid hours combination not covered by field rules |
| 429 | `RATE_LIMITED` | Generic throttle exceeded (`Retry-After` header) |
| 429 | `AI_LIMIT_EXCEEDED` | Per-user hourly/daily AI limit; `meta.scope`, `meta.retry_after_seconds` |
| 500 | `SERVER_ERROR` | Unexpected failure; generic message + request ID only |
| 503 | `AI_GENERATION_FAILED` | AI provider timeout, upstream error, or invalid output |

### 1.5 Pagination & Filtering
- Query params: `page` (≥1), `per_page` (bounded: public services 12 default / 50 max, public posts 9 / 50 max, admin lists 15 / 100 max, media 24 / 100 max).
- Invalid filters/sorts return `422 VALIDATION_ERROR`; unknown query params are ignored.
- Filtering/search/order are mapped through server allowlists; `q` is trimmed and max 80 chars.

### 1.6 Rate Limits (named Laravel limiters)

| Limiter | Applies to | Limit |
|---|---|---|
| `public-read` | Public GET endpoints (except availability/lookup) | 120 requests/min per IP |
| `availability` | `GET /bookings/availability` | 60 requests/min per IP |
| `booking-create` | `POST /bookings` | 10 requests/min per IP |
| `booking-lookup` | `GET /bookings/{reference}` | 20 requests/min per IP |
| `contact-submit` | `POST /contact-inquiries` | 5 requests/min per IP |
| `review-create` | `POST /reviews` | 10 requests/min per IP |
| `login` | `POST /auth/login` | 5 requests/min per email+IP |
| `admin` | All authenticated `/admin/*` routes | 120 requests/min per user |
| `ai` | `POST /admin/ai/generate` | `AI_RATE_LIMIT_PER_HOUR` (20/h) per user **plus** `AI_DAILY_LIMIT_PER_USER` (60/day) enforced in service |

Exceeded → HTTP 429, `error.code = RATE_LIMITED` (or `AI_LIMIT_EXCEEDED`), `Retry-After` header.

### 1.7 Permissions List (returned on auth endpoints)

| Permission | Admin | Editor |
|---|:---:|:---:|
| `dashboard.view` | ✅ | ✅ (content/inquiry widgets only) |
| `content.manage` (pages, posts, services, categories) | ✅ | ✅ |
| `media.manage` | ✅ | ✅ |
| `inquiries.manage` | ✅ | ✅ |
| `reviews.manage` | ✅ | ✅ |
| `ai.use` | ✅ | ✅ |
| `bookings.manage` | ✅ | — |
| `schedule.manage` (branches, barbers, periods, hours) | ✅ | — |
| `navigation.manage` | ✅ | — |
| `settings.manage` | ✅ | — |
| `users.manage` | ✅ | — |

Permissions are surfaced for UI affordances only; Laravel Policies remain the source of truth.

---

## 2. Authentication — Laravel Sanctum SPA Cookies

| Method | Path | Auth | Limiter | Purpose |
|---|---|---|---|---|
| GET | `/sanctum/csrf-cookie` *(server root, not `/api/v1`)* | Public | — | Issues `XSRF-TOKEN` + session cookies; returns `204` |
| POST | `/auth/login` | Guest | `login` | Authenticate staff session |
| POST | `/auth/logout` | Auth | `admin` | Invalidate session, regenerate CSRF |
| GET | `/auth/me` | Auth | `admin` | Current user + permissions |

**Flow details**
1. Browser calls `GET /sanctum/csrf-cookie` with `credentials: 'include'`.
2. Browser sends `POST /auth/login` with `credentials: 'include'` and header `X-XSRF-TOKEN: <URL-decoded XSRF-TOKEN cookie value>`. Laravel's stateful middleware validates CSRF and starts the session.
3. All browser mutations send `X-XSRF-TOKEN`; on `419`, client refreshes CSRF once and retries once.
4. Cookies: session cookie `HttpOnly`, `SameSite=Lax`, `Secure` in production; `XSRF-TOKEN` readable by JS only for header echo. No bearer tokens in browser storage.

### 2.1 Login

**Request**
```http
POST /api/v1/auth/login
Accept: application/json
Content-Type: application/json
X-XSRF-TOKEN: <decoded cookie>
Cookie: qasah_session=...; XSRF-TOKEN=...

{
  "email": "admin@qasahstudio.ps",
  "password": "<from local backend/.env DEMO_ADMIN_PASSWORD>",
  "remember": true
}
```
**200**
```json
{
  "success": true,
  "message": "تم تسجيل الدخول بنجاح.",
  "data": {
    "user": {
      "id": 1,
      "name": "مدير قصّة ستوديو",
      "email": "admin@qasahstudio.ps",
      "role": "admin",
      "is_active": true,
      "last_login_at": "2026-12-21T09:02:11Z",
      "permissions": [
        "dashboard.view", "content.manage", "media.manage", "inquiries.manage", "ai.use",
        "bookings.manage", "schedule.manage", "navigation.manage", "settings.manage", "users.manage"
      ]
    }
  }
}
```
**422 (wrong credentials — generic, no account enumeration)**
```json
{
  "success": false,
  "message": "بيانات الدخول غير صحيحة.",
  "error": { "code": "VALIDATION_ERROR" },
  "errors": { "email": ["بيانات الدخول غير صحيحة."] },
  "meta": { "request_id": "req_01J..." }
}
```
**403 (valid credentials, disabled account)** → `error.code = "ACCOUNT_DISABLED"`, message localized.

### 2.2 Current User (`GET /auth/me`)
Returns the same `data.user` object as login. `401 UNAUTHENTICATED` when session missing/expired or user became inactive (middleware invalidates session).

### 2.3 Logout (`POST /auth/logout`)
No body. `204 No Content`; session invalidated and CSRF regenerated.

---

## 3. Public Endpoints

| Method | Path | Limiter | Purpose |
|---|---|---|---|
| GET | `/site` | public-read | Public settings + navigation for layout |
| GET | `/home` | public-read | Home aggregate: hero, counts, featured packages/barbers, top services, latest posts |
| GET | `/pages/{slug}` | public-read | Published CMS page (`about`, `privacy`, `terms`, custom) |
| GET | `/categories?type=service\|post` | public-read | Categories of a type with published item counts, ordered |
| GET | `/services` | public-read | Published catalog listing with search/filter/sort/pagination |
| GET | `/services/{slug}` | public-read | Published service/package/product detail |
| GET | `/branches` | public-read | Active branches with resolved 7-day hours |
| GET | `/barbers` | public-read | Active barbers (optional `branch_id`, `service_id`, `featured=1`) |
| GET | `/posts` | public-read | Published posts with search/category/pagination |
| GET | `/posts/{slug}` | public-read | Published post detail + related |
| GET | `/bookings/availability` | availability | Date/time slots from `BookingAvailabilityService` |
| POST | `/bookings` | booking-create | Create booking (status `pending`) |
| GET | `/bookings/{reference}` | booking-lookup | Masked booking status lookup |
| POST | `/contact-inquiries` | contact-submit | Persist contact inquiry (write-only) |
| GET | `/sitemap` | public-read | Published URLs for Next.js `sitemap.xml` |

### 3.1 `GET /site` (abridged)
```json
{
  "success": true,
  "data": {
    "settings": {
      "brand": {
        "name_ar": "قصّة ستوديو",
        "name_en": "Qasah Studio",
        "tagline_ar": "قصّتك تبدأ من هنا.",
        "tagline_en": "Your story starts here.",
        "logo": { "id": 1, "url": "http://localhost:8000/storage/media/seed/logo.webp", "alt_ar": "شعار قصّة ستوديو", "alt_en": "Qasah Studio logo", "width": 512, "height": 512 },
        "primary_color": "#123326",
        "accent_color": "#C83824"
      },
      "contact": { "phone": "+970590000001", "whatsapp": "+970590000001", "email": "hello@qasahstudio.ps", "instagram_url": null, "facebook_url": null, "tiktok_url": null },
      "booking": { "min_notice_minutes": 60, "max_advance_days": 30, "cancellation_hours": 2 },
      "seo": { "default_title_ar": "قصّة ستوديو — حلاقة ومواعيد في رام الله ونابلس", "default_title_en": "Qasah Studio — Barbershop & Booking in Ramallah and Nablus", "default_description_ar": "…", "default_description_en": "…" },
      "footer": { "about_ar": "…", "about_en": "…", "copyright_ar": "© قصّة ستوديو", "copyright_en": "© Qasah Studio" }
    },
    "navigation": {
      "header": [
        { "id": 1, "parent_id": null, "label_ar": "الرئيسية", "label_en": "Home", "url": "/", "target": "self", "children": [] },
        { "id": 2, "parent_id": null, "label_ar": "الخدمات", "label_en": "Services", "url": "/services", "target": "self", "children": [] }
      ],
      "footer_quick": [ { "id": 6, "parent_id": null, "label_ar": "احجز موعدك", "label_en": "Book now", "url": "/book", "target": "self", "children": [] } ],
      "footer_legal": [ { "id": 12, "parent_id": null, "label_ar": "سياسة الخصوصية", "label_en": "Privacy Policy", "url": "/privacy", "target": "self", "children": [] } ]
    }
  }
}
```

### 3.2 `GET /home` (hero + aggregates; arrays abridged)
```json
{
  "success": true,
  "data": {
    "hero": {
      "is_active": true,
      "eyebrow_ar": "رام الله · نابلس",
      "eyebrow_en": "RAMALLAH · NABLUS",
      "title_ar": "قصّتك تبدأ من هنا.",
      "title_en": "Your story starts here.",
      "subtitle_ar": "حلاقة عصرية، لحية مرتّبة، ومواعيد بلا انتظار. اختر فرعك ووقتك، والباقي علينا.",
      "subtitle_en": "Modern cuts, sharp beards, and appointments without the wait. Pick your branch and time — we handle the rest.",
      "primary_cta_label_ar": "احجز قصّتك",
      "primary_cta_label_en": "Book Your Cut",
      "primary_cta_url": "/book",
      "secondary_cta_label_ar": "تصفّح الخدمات",
      "secondary_cta_label_en": "Explore services",
      "secondary_cta_url": "/services",
      "media": { "id": 2, "url": "http://localhost:8000/storage/media/seed/hero.webp", "alt_ar": "حلّاق يعمل في قصّة ستوديو", "alt_en": "Barber at work at Qasah Studio", "width": 1920, "height": 1280 }
    },
    "stats": { "branches_count": 2, "barbers_count": 4, "services_count": 8 },
    "featured_packages": [
      {
        "id": 11, "type": "package", "slug": "groom-vip-package",
        "name_ar": "باقة العريس VIP", "name_en": "Groom / VIP Wedding Package",
        "short_description_ar": "تجربة متكاملة للعريس…", "short_description_en": "A complete grooming session for the groom…",
        "price_ils": "250.00", "duration_minutes": 120, "is_bookable": true,
        "category": { "id": 3, "slug": "packages", "name_ar": "الباقات", "name_en": "Packages" },
        "featured_media": { "id": 21, "url": "http://localhost:8000/storage/media/seed/groom-vip.webp", "alt_ar": "باقة العريس", "alt_en": "Groom package", "width": 1200, "height": 800 }
      }
    ],
    "top_services": [ { "id": 2, "type": "service", "slug": "skin-fade", "name_ar": "فيد ناعم", "name_en": "Skin Fade", "price_ils": "50.00", "duration_minutes": 40, "is_bookable": true } ],
    "featured_barbers": [
      {
        "id": 1, "slug": "tariq-al-khatib", "name_ar": "طارق الخطيب", "name_en": "Tariq Al-Khatib",
        "title_ar": "حلّاق رئيسي وأخصائي فيد ناعم", "title_en": "Master Barber & Skin Fade Specialist",
        "photo": { "id": 5, "url": "http://localhost:8000/storage/media/seed/tariq.webp", "alt_ar": "طارق الخطيب", "alt_en": "Tariq Al-Khatib", "width": 800, "height": 1000 },
        "branch": { "id": 1, "slug": "ramallah-main", "name_ar": "الفرع الرئيسي — رام الله", "name_en": "Main Branch — Ramallah" }
      }
    ],
    "latest_posts": [
      {
        "id": 1, "slug": "winter-beard-care-guide",
        "title_ar": "دليل العناية باللحية في الشتاء", "title_en": "Winter Beard Care Guide",
        "excerpt_ar": "روتين بسيط يحمي لحيتك من الجفاف…", "excerpt_en": "A simple routine that protects your beard from dryness…",
        "category": { "id": 5, "slug": "beard-care", "name_ar": "العناية باللحية", "name_en": "Beard Care" },
        "featured_media": { "id": 30, "url": "http://localhost:8000/storage/media/seed/winter-beard.webp", "alt_ar": "…", "alt_en": "…", "width": 1200, "height": 800 },
        "published_at": "2026-12-10T08:00:00Z", "reading_minutes": 4, "is_featured": true
      }
    ]
  }
}
```
- `stats.services_count` counts published bookable services and packages (products excluded).
- If `hero.is_active` is false, `hero` is still returned with `is_active:false` and media/title empty or current values; the frontend falls back to brand tagline/default CTA copy.
- Featured packages: published `type=package` ordered `is_featured desc, sort_order asc`, limit 3. Top services: published bookable `type=service`, featured first, limit 4. Featured barbers: active + featured, limit 4. Latest posts: 3 published.

### 3.3 `GET /pages/{slug}`
Returns published page: `{ id, slug, title_ar, title_en, excerpt_ar, excerpt_en, body_ar, body_en, featured_media, seo: { title_ar, title_en, description_ar, description_en }, published_at, updated_at }`. Draft/unknown → `404 NOT_FOUND`. System pages `about`, `privacy`, `terms` are included.

### 3.4 `GET /categories?type=service|post`
`type` required (`service|post`). Returns non-paginated `data: [{ id, type, slug, name_ar, name_en, description_ar, description_en, sort_order, published_items_count }]` ordered by `sort_order, id`. `published_items_count` counts published posts for `post` categories and published services/packages/products for `service` categories (drafts and soft-deleted rows excluded). Empty categories may be hidden by the UI, but they remain in the response so admin-configured order is preserved.

### 3.5 `GET /services`

**Query parameters**

| Param | Rules | Notes |
|---|---|---|
| `q` | string, max 80 | Matches `name_ar`, `name_en`, `short_description_ar/en`, `slug` |
| `category` | category slug, exists with `type=service` | Filter by category |
| `type` | `service\|package\|product` | Optional |
| `featured` | `0\|1` (bool) | Optional |
| `sort` | `featured\|newest\|price_asc\|price_desc` (default `featured`) | `featured` = `is_featured desc, sort_order asc, id asc` |
| `page`, `per_page` | ints; `per_page` 1–50 (default 12) | |

Public scope always: published + due `published_at` + not deleted.

**Response item fields (list):** `id, type, slug, name_ar, name_en, short_description_ar, short_description_en, price_ils, duration_minutes, is_bookable, is_featured, sort_order, category{...}, featured_media{...}, published_at`.

**Sample — `GET /services?category=haircuts&type=service&sort=price_asc`**
```json
{
  "success": true,
  "data": [
    {
      "id": 3, "type": "service", "slug": "kids-haircut",
      "name_ar": "قصّة أطفال", "name_en": "Kids Haircut",
      "short_description_ar": "قصّة مريحة وسريعة للأطفال بأدوات لطيفة.",
      "short_description_en": "A calm, quick cut for kids with gentle tools.",
      "price_ils": "30.00", "duration_minutes": 25, "is_bookable": true,
      "is_featured": false, "sort_order": 3,
      "category": { "id": 1, "slug": "haircuts", "name_ar": "حلاقة الشعر", "name_en": "Haircuts" },
      "featured_media": { "id": 17, "url": "http://localhost:8000/storage/media/seed/kids-haircut.webp", "alt_ar": "قصّة أطفال", "alt_en": "Kids haircut", "width": 1200, "height": 800 },
      "published_at": "2026-12-01T09:00:00Z"
    }
  ],
  "meta": { "current_page": 1, "per_page": 12, "total": 3, "last_page": 1, "from": 1, "to": 3 },
  "links": { "first": "http://localhost:8000/api/v1/services?category=haircuts&type=service&sort=price_asc&page=1", "last": "http://localhost:8000/api/v1/services?category=haircuts&type=service&sort=price_asc&page=1", "prev": null, "next": null }
}
```

### 3.6 `GET /services/{slug}` (abridged detail)
```json
{
  "success": true,
  "data": {
    "id": 2, "type": "service", "slug": "skin-fade",
    "name_ar": "فيد ناعم", "name_en": "Skin Fade",
    "short_description_ar": "تدريج ناعم يبدأ من الجلد وينتهي بقصّة نظيفة.",
    "short_description_en": "A clean skin-to-length fade with a sharp finish.",
    "description_ar": "## لماذا الفيد الناعم؟\n…",
    "description_en": "## Why a skin fade?\n…",
    "price_ils": "50.00", "duration_minutes": 40, "is_bookable": true,
    "is_featured": true, "sort_order": 2,
    "category": { "id": 1, "slug": "haircuts", "name_ar": "حلاقة الشعر", "name_en": "Haircuts" },
    "featured_media": { "id": 15, "url": "http://localhost:8000/storage/media/seed/skin-fade.webp", "alt_ar": "فيد ناعم", "alt_en": "Skin fade", "width": 1200, "height": 800 },
    "gallery": [
      { "id": 15, "url": "http://localhost:8000/storage/media/seed/skin-fade.webp", "alt_ar": "فيد ناعم", "alt_en": "Skin fade", "width": 1200, "height": 800 }
    ],
    "barbers": [
      { "id": 1, "slug": "tariq-al-khatib", "name_ar": "طارق الخطيب", "name_en": "Tariq Al-Khatib", "title_ar": "حلّاق رئيسي وأخصائي فيد ناعم", "title_en": "Master Barber & Skin Fade Specialist", "photo": { "id": 5, "url": "http://localhost:8000/storage/media/seed/tariq.webp", "alt_ar": "طارق الخطيب", "alt_en": "Tariq Al-Khatib", "width": 800, "height": 1000 }, "branch": { "id": 1, "slug": "ramallah-main", "name_ar": "الفرع الرئيسي — رام الله", "name_en": "Main Branch — Ramallah" } }
    ],
    "seo": { "title_ar": "فيد ناعم في رام الله ونابلس | قصّة ستوديو", "title_en": "Skin Fade in Ramallah & Nablus | Qasah Studio", "description_ar": "…", "description_en": "…" },
    "related": [
      { "id": 1, "type": "service", "slug": "classic-haircut", "name_ar": "قصّة كلاسيكية", "name_en": "Classic Haircut", "price_ils": "40.00", "duration_minutes": 30, "is_bookable": true, "featured_media": null }
    ],
    "published_at": "2026-12-01T09:00:00Z"
  }
}
```
- `barbers` = active barbers at active branches that offer the service, ordered by branch `sort_order`, barber `sort_order`.
- `gallery` = attachments ordered `sort_order`, `id` (may be empty; frontend falls back to featured image).
- `related` = up to 4 published items in the same category, excluding current.

### 3.7 `GET /branches`
Returns active branches ordered by `sort_order, id`. Each includes:
`id, slug, name_ar, name_en, city_ar, city_en, address_ar, address_en, phone, whatsapp, email, map_url, photo, slot_interval_minutes, weekly_hours[7]`.
`weekly_hours` is resolved by `ScheduleResolver` for **today and the next 6 days** (`Asia/Hebron`); each entry:
```json
{ "date": "2027-02-08", "day_of_week": 1, "is_closed": false, "opens_at": "16:00", "closes_at": "00:30", "spans_next_day": true, "period_slug": "ramadan-1448", "period_name_ar": "رمضان ١٤٤٨ (تجريبي)", "period_name_en": "Ramadan 1448 (demo)" }
```
Closed entry: `is_closed: true, opens_at: null, closes_at: null, spans_next_day: false`.

### 3.8 `GET /barbers`
Query: `branch_id` (exists branches), `service_id` (exists published bookable service/package), `featured=0|1`.
Returns non-paginated active barbers whose branch is active, ordered by branch `sort_order`, barber `sort_order`, `id`. With `service_id`, only barbers offering that service. Fields: `id, slug, name_ar, name_en, title_ar, title_en, bio_ar, bio_en, is_featured, sort_order, photo, branch{id,slug,name_ar,name_en,city_ar,city_en}, services[{id,slug,name_ar,name_en,type,is_bookable}]`. Used by booking Step 3 (`branch_id` + `service_id`) and About page.

### 3.9 `GET /posts`
Query: `q` (max 80), `category` (post category slug), `featured=0|1`, `page`, `per_page` (default 9, max 50). Public list item fields: `id, slug, title_ar, title_en, excerpt_ar, excerpt_en, category{...}, featured_media, published_at, reading_minutes, is_featured`.
### 3.10 `GET /posts/{slug}`
Adds `body_ar`, `body_en`, `seo{title_ar,title_en,description_ar,description_en}`, `updated_at`, and `related` (up to 3 published posts in same category). Draft, unpublished, or unknown → 404.

### 3.11 `GET /bookings/availability`

**Query:** `branch_id` (required, active), `service_id` (required, published `service|package`), `date` (`YYYY-MM-DD`, required), `barber_id` (optional, active, at branch, offers service). Invalid/inactive IDs → 422 validation.

**Sample request**
```http
GET /api/v1/bookings/availability?branch_id=1&service_id=2&date=2026-12-24&barber_id=
Accept: application/json
```
**200**
```json
{
  "success": true,
  "data": {
    "branch": { "id": 1, "slug": "ramallah-main", "name_ar": "الفرع الرئيسي — رام الله", "name_en": "Main Branch — Ramallah" },
    "service": { "id": 2, "slug": "skin-fade", "name_ar": "فيد ناعم", "name_en": "Skin Fade", "type": "service", "duration_minutes": 40, "price_ils": "50.00" },
    "requested_barber_id": null,
    "business_date": "2026-12-24",
    "timezone": "Asia/Hebron",
    "day_status": "open",
    "message_code": "OK",
    "slots": [
      {
        "starts_at": "2026-12-24T16:00:00Z",
        "starts_at_local": "2026-12-24T18:00:00+02:00",
        "ends_at_local": "2026-12-24T18:40:00+02:00",
        "barber_ids": [1, 2],
        "first_available_barber_id": 1
      },
      {
        "starts_at": "2026-12-24T16:30:00Z",
        "starts_at_local": "2026-12-24T18:30:00+02:00",
        "ends_at_local": "2026-12-24T19:10:00+02:00",
        "barber_ids": [2],
        "first_available_barber_id": 2
      }
    ]
  },
  "meta": {
    "previous_date": "2026-12-23",
    "next_date": "2026-12-25",
    "window": { "min_date": "2026-12-21", "max_date": "2027-01-20", "min_notice_minutes": 60, "slot_interval_minutes": 30 }
  }
}
```
- `day_status`: `open | fully_booked | closed | outside_window | no_barbers`.
- `message_code`: `OK | BRANCH_CLOSED | NO_ELIGIBLE_BARBERS | BARBER_DAY_OFF | OUTSIDE_BOOKING_WINDOW | FULLY_BOOKED`.
- Slots are sorted ascending. For overnight shifts, `starts_at_local` may be on `business_date + 1` (e.g., `2027-02-09T00:15:00+02:00` for business date `2027-02-08`); clients display the local value and add an "after midnight" note based on local date differing from `business_date`.
- `barber_ids` are those available for the entire service duration at that start; `first_available_barber_id` is the first by `sort_order, id`.

### 3.12 `POST /bookings`

**Request**
```json
{
  "branch_id": 1,
  "service_id": 2,
  "barber_id": null,
  "starts_at": "2026-12-24T16:00:00+02:00",
  "customer_name": "ليلى أحمد",
  "customer_phone": "0591234567",
  "customer_email": "layla@example.com",
  "notes": "أفضل فيد قصير من الجانب",
  "locale": "ar"
}
```
**Validation:** `branch_id` required integer exists; `service_id` required integer exists; `barber_id` nullable integer exists; `starts_at` required ISO-8601 with explicit offset or `Z`; `customer_name` 2–100; `customer_phone` Palestinian mobile accepted formats → normalized `+9705[69]XXXXXXX`; `customer_email` nullable email max 190; `notes` nullable max 500; `locale` in `ar,en`.

**201 Created** (header `Location: /api/v1/bookings/QS-7K3M-9X2P`)
```json
{
  "success": true,
  "message": "تم استلام حجزك. سنؤكد الحجز هاتفياً أو عبر واتساب.",
  "data": {
    "booking": {
      "reference": "QS-7K3M-9X2P",
      "status": "pending",
      "booking_date": "2026-12-24",
      "starts_at": "2026-12-24T16:00:00Z",
      "starts_at_local": "2026-12-24T18:00:00+02:00",
      "ends_at": "2026-12-24T16:40:00Z",
      "ends_at_local": "2026-12-24T18:40:00+02:00",
      "duration_minutes": 40,
      "price_ils": "50.00",
      "branch": { "id": 1, "slug": "ramallah-main", "name_ar": "الفرع الرئيسي — رام الله", "name_en": "Main Branch — Ramallah", "address_ar": "شارع الماصيون، رام الله، فلسطين", "address_en": "Al-Masyoun Street, Ramallah, Palestine", "phone": "+970590000001", "whatsapp": "+970590000001" },
      "service": { "id": 2, "slug": "skin-fade", "name_ar": "فيد ناعم", "name_en": "Skin Fade", "type": "service" },
      "barber": { "id": 1, "slug": "tariq-al-khatib", "name_ar": "طارق الخطيب", "name_en": "Tariq Al-Khatib" },
      "customer": { "name": "ليلى أحمد", "phone": "+970591234567", "email": "layla@example.com", "notes": "أفضل فيد قصير من الجانب" },
      "created_at": "2026-12-21T10:15:00Z"
    }
  }
}
```
- If `barber_id` was `null`, server picks the first available eligible barber; response contains the assigned barber.
- Price/duration are server snapshots; client cannot override.

**409 Conflict — race on fixed barber**
```json
{
  "success": false,
  "message": "سبقك أحدهم إلى هذا الموعد. اختر وقتاً آخر.",
  "error": { "code": "SLOT_UNAVAILABLE" },
  "meta": { "request_id": "req_01J..." }
}
```
**422 — deterministic rule failure**
```json
{
  "success": false,
  "message": "هذا الموعد غير متاح للحجز.",
  "error": { "code": "SLOT_NOT_BOOKABLE", "details": { "reason": "BARBER_DAY_OFF" } },
  "meta": { "request_id": "req_01J..." }
}
```
`reason` values: `SERVICE_NOT_BOOKABLE`, `BRANCH_INACTIVE`, `BARBER_NOT_ELIGIBLE`, `BARBER_DAY_OFF`, `BRANCH_CLOSED`, `OUTSIDE_SHIFT`, `INSIDE_BREAK`, `OUTSIDE_BOOKING_WINDOW`, `TOO_SOON`, `OFF_GRID`, `SLOT_TAKEN`.

**422 validation example**
```json
{
  "success": false,
  "message": "يرجى تصحيح الحقول المحددة.",
  "error": { "code": "VALIDATION_ERROR" },
  "errors": {
    "customer_phone": ["يجب إدخال رقم جوال فلسطيني صحيح مثل 0591234567 أو +970591234567."],
    "starts_at": ["يجب أن يتضمن الوقت المنطقة الزمنية، مثل 2026-12-24T18:00:00+02:00."]
  },
  "meta": { "request_id": "req_01J..." }
}
```

### 3.13 `GET /bookings/{reference}`
Reference format `QS-[A-Z0-9]{4}-[A-Z0-9]{4}` (case-insensitive input, uppercase lookup). Returns masked public status:
```json
{
  "success": true,
  "data": {
    "reference": "QS-7K3M-9X2P",
    "status": "confirmed",
    "booking_date": "2026-12-24",
    "starts_at_local": "2026-12-24T18:00:00+02:00",
    "ends_at_local": "2026-12-24T18:40:00+02:00",
    "duration_minutes": 40,
    "price_ils": "50.00",
    "service": { "slug": "skin-fade", "name_ar": "فيد ناعم", "name_en": "Skin Fade" },
    "branch": { "slug": "ramallah-main", "name_ar": "الفرع الرئيسي — رام الله", "name_en": "Main Branch — Ramallah", "address_ar": "…", "address_en": "…", "phone": "+970590000001", "whatsapp": "+970590000001" },
    "barber": { "slug": "tariq-al-khatib", "name_ar": "طارق الخطيب", "name_en": "Tariq Al-Khatib" },
    "customer": { "name": "ليلى أ.", "phone": "+97059*****67" },
    "confirmed_at": "2026-12-21T11:00:00Z",
    "completed_at": null,
    "cancelled_at": null,
    "created_at": "2026-12-21T10:15:00Z"
  }
}
```
Never returns email, notes, admin notes, internal IDs, `created_by`, or staff info. Unknown → `404 NOT_FOUND`. Rate-limited; reference has ≥40 bits entropy.

### 3.14 `POST /contact-inquiries`

**Request**
```json
{
  "name": "ليلى أحمد",
  "phone": "0591234567",
  "email": "layla@example.com",
  "branch_id": 1,
  "subject": "سؤال عن باقة العريس",
  "message": "هل تتوفر باقة العريس يوم الخميس بعد العصر؟",
  "locale": "ar",
  "website": ""
}
```
**Validation:** name 2–100; phone Palestinian mobile; email nullable; `branch_id` nullable exists in branches; subject 3–150; message 10–2000; locale `ar|en`; `website` nullable string (honeypot — must be empty for real users).
**201** (same generic response for honeypot-triggered silent discard):
```json
{ "success": true, "message": "وصلتنا رسالتك. سنتواصل معك في أقرب وقت.", "data": { "received": true } }
```
- No public endpoint lists or reads inquiries.
- Throttle: 5/min per IP; validation 422 with field errors.

### 3.15 `GET /reviews` + `POST /reviews`

Customer reviews are **moderated**: submissions start as `pending` and only `approved` reviews are ever public.

- `GET /reviews?service_id=&barber_id=&page=&per_page=` (max 50) — approved only, newest first. Item: `{ id, rating, title, comment, customer_name, locale, service{id,slug,name_ar,name_en}, barber{...}|null, created_at }`.
- `POST /reviews` — `{ service_id, barber_id?, customer_name, rating, title?, comment, locale?, website? }`. Validation: published service required; optional barber must be active and offer that service; name 2–100; rating integer 1–5; comment 10–1000; `website` is a honeypot (non-empty → silent 201 discard, nothing stored). Throttle `review-create` 10/min/IP.
- **201**: `{ success, message, data: { received: true } }` — the review stays invisible until an editor/admin approves it in `/admin/reviews` (see 05b §8.1).
- Aggregates: published services and barbers expose `rating_average` (1 decimal, approved only) and `reviews_count` in list/detail payloads.

### 3.16 `GET /sitemap`
Returns `data: { pages: [{ slug, updated_at }], posts: [{ slug, updated_at }], services: [{ slug, updated_at }] }` for published/due content only. Used by Next.js `sitemap.js`; no drafts or admin URLs.

---

## 4. AI Content & SEO Assistant Endpoint

### 4.1 `POST /admin/ai/generate`
**Auth:** `auth:sanctum` + active + role `admin|editor` + `ai.use` + limiter `ai` + per-user hourly/daily limits in service.
**Contract rule:** this endpoint only returns suggestions. It never creates or updates pages, posts, or services. Saving happens exclusively through normal CMS endpoints after explicit human action.

**Request**
```json
{
  "feature": "article_draft",
  "content_type": "post",
  "subject": "العناية باللحية في الشتاء",
  "category_id": 5,
  "branch_id": null,
  "tone": "warm",
  "audience": "رجال من رام الله ونابلس يهتمون بمظهر لحيتهم",
  "keywords": ["العناية باللحية", "زيت الأرغان", "الشتاء"],
  "locale": "ar",
  "length": "medium",
  "existing_text": null,
  "instructions": "اذكر خطوات عملية قصيرة دون وعود طبية."
}
```

**Validation rules**

| Field | Rules |
|---|---|
| `feature` | required, in `service_description, article_draft, summary, seo_metadata, improve_text` |
| `content_type` | nullable, in `post, service, page` (default `post` for article, `service` for service_description; UI always sends) |
| `subject` | required unless `existing_text` present; string 3–200 |
| `category_id` | nullable, exists categories; if present must match content domain |
| `branch_id` | nullable, exists branches |
| `tone` | required, in `professional, warm, playful, premium, concise` |
| `audience` | nullable string max 200 |
| `keywords` | nullable array max 10; each string max 40 |
| `locale` | required, in `ar, en, both` |
| `length` | required, in `short, medium, long` |
| `existing_text` | required when `feature=improve_text`; nullable otherwise; string max 5000 |
| `instructions` | nullable string max 300 |

**200 OK — Arabic article draft (abridged)**
```json
{
  "success": true,
  "message": "تم إنشاء اقتراحات. راجعها وعدّلها قبل الحفظ — لا يتم حفظ أو نشر أي محتوى تلقائياً.",
  "data": {
    "generation_id": 42,
    "feature": "article_draft",
    "content_type": "post",
    "provider": "gemini",
    "model": "gemini-2.5-flash",
    "variants": [
      {
        "locale": "ar",
        "summary": "دليل عملي قصير لحماية اللحية من الجفاف والتقصف في الشتاء، مع خطوات عناية يومية وأسبوعية.",
        "meta_title": "العناية باللحية في الشتاء: دليل عملي بسيط",
        "meta_description": "خطوات يومية وأسبوعية لحماية اللحية من الجفاف في الشتاء، من قصّة ستوديو في رام الله ونابلس.",
        "body": "## لماذا تجف اللحية في الشتاء؟\n\nالهواء البارد والاستحمام بالماء الساخن…\n\n## روتين يومي من ثلاث خطوات\n\n1. …\n2. …\n3. …",
        "suggested_keywords": ["العناية باللحية", "زيت الأرغان", "ترطيب اللحية", "الشتاء"]
      }
    ],
    "usage": { "prompt_tokens": 312, "completion_tokens": 548, "latency_ms": 2140 },
    "created_at": "2026-12-21T12:10:00Z"
  }
}
```
- `locale: "both"` returns two variants ordered `ar`, then `en`.
- Feature output expectations (fields may be `null` when not applicable, keys always present):

| Feature | `summary` | `meta_title` | `meta_description` | `body` | `suggested_keywords` |
|---|:---:|:---:|:---:|:---:|:---:|
| `service_description` | ✅ | ✅ | ✅ | ✅ | ✅ |
| `article_draft` | ✅ | ✅ | ✅ | ✅ | ✅ |
| `summary` | ✅ | — | — | — | ✅ |
| `seo_metadata` | — | ✅ | ✅ | — | ✅ |
| `improve_text` | ✅ | — | — | ✅ | — |

- Output validation limits: `meta_title` ≤ 60 chars, `meta_description` ≤ 160 chars, body ≤ 12,000 chars, summary ≤ 600 chars, ≤ 10 keywords each ≤ 40 chars. At least one substantive field must be non-empty or the call is treated as `INVALID_OUTPUT` (503).
- The response is **not** persisted anywhere; the UI must present an editable preview and insert buttons. Saving/publishing uses `POST/PATCH /admin/posts|services|pages` explicitly afterward.
- AI usage log row is persisted by Laravel (`ai_generations`), including failures.

**429 — hourly/daily limit**
```json
{
  "success": false,
  "message": "وصلت إلى الحد الأقصى لاستخدام المساعد الذكي. حاول لاحقاً.",
  "error": { "code": "AI_LIMIT_EXCEEDED" },
  "meta": { "request_id": "req_01J...", "scope": "hourly", "limit": 20, "retry_after_seconds": 1432 }
}
```
**503 — upstream failure / timeout / invalid output**
```json
{
  "success": false,
  "message": "المساعد الذكي غير متاح مؤقتاً. حاول مرة أخرى أو تابع الكتابة يدوياً.",
  "error": { "code": "AI_GENERATION_FAILED" },
  "meta": { "request_id": "req_01J..." }
}
```
**422 — provider refusal**
```json
{
  "success": false,
  "message": "تعذّر إنشاء اقتراح لهذا الطلب. عدّل المدخلات وحاول مرة أخرى.",
  "error": { "code": "AI_REFUSED" },
  "meta": { "request_id": "req_01J..." }
}
```
All provider details (HTTP body, API key, raw error) are logged safely without secrets; the client sees only stable codes and safe messages.

---

## 5. Public Resource Reference (Quick)

| Resource | Key fields (public) |
|---|---|
| Media (embedded) | `id, url, alt_ar, alt_en, width, height` |
| Category | `id, slug, name_ar, name_en, description_ar, description_en` (+ `published_items_count` on `/categories`) |
| Service (list) | `id, type, slug, name_ar, name_en, short_description_ar, short_description_en, price_ils, duration_minutes, is_bookable, is_featured, sort_order, category, featured_media, published_at` |
| Service (detail) | list fields + `description_ar, description_en, gallery[], barbers[], seo{title_ar,title_en,description_ar,description_en}, related[]` |
| Post (list) | `id, slug, title_ar, title_en, excerpt_ar, excerpt_en, category, featured_media, published_at, reading_minutes, is_featured` |
| Post (detail) | list fields + `body_ar, body_en, seo{...}, related[], updated_at` |
| Branch | `id, slug, name_ar, name_en, city_ar, city_en, address_ar, address_en, phone, whatsapp, email, map_url, photo, slot_interval_minutes, weekly_hours[]` |
| Barber | `id, slug, name_ar, name_en, title_ar, title_en, bio_ar, bio_en, is_featured, sort_order, photo, branch, services[]` |
| Booking (created) | `reference, status, booking_date, starts_at, starts_at_local, ends_at, ends_at_local, duration_minutes, price_ils, branch, service, barber, customer{name, phone, email, notes}, created_at` |
| Booking (lookup) | `reference, status, booking_date, starts_at_local, ends_at_local, duration_minutes, price_ils, service, branch, barber, customer{name(masked), phone(masked)}, confirmed_at, completed_at, cancelled_at, created_at` |

*Continue to `05b-api-admin-reference.md` for all admin CMS endpoints.*
