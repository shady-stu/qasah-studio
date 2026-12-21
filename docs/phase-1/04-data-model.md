# Qasah Studio — Phase 1.4: Relational Data Model (ERD Overview)

> **Status:** Draft for approval. **Engine:** MySQL 8.0+ (preferred) or MariaDB 10.6+ (both InnoDB, `utf8mb4`, strict SQL mode). All timestamps stored in **UTC**; business-day calculations use `Asia/Hebron`. Money is `DECIMAL(8,2)` in ILS. Full column tables are in `04a-data-dictionary-cms.md` and `04b-data-dictionary-booking-ai.md`.

---

## 1. Modeling Conventions

- **Primary keys:** `id BIGINT UNSIGNED AUTO_INCREMENT`.
- **Timestamps:** Laravel `created_at` / `updated_at` (`TIMESTAMP NULL`); business datetimes (`starts_at`, `ends_at`, `slot_at`, `published_at`, `confirmed_at`, etc.) are `DATETIME` or `TIMESTAMP` in UTC.
- **Bilingual content:** `*_ar` is required, `*_en` is nullable with Arabic fallback in the UI.
- **Slugs:** `VARCHAR(120) UNIQUE`, lowercase Latin `[a-z0-9-]`, editable by Admin/Editor.
- **Statuses/types:** native SQL `ENUM` mirrored by PHP backed enums and Laravel validation.
- **Soft deletes:** `pages`, `posts`, `services` carry `deleted_at` to preserve history and references; other entities are guarded or deactivated.
- **Table engine/charset:** `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci`.
- **Pivot tables:** `barber_service` (composite PK) and `media_attachments` (id + unique constraint, polymorphic).
- **No cross-layer shortcuts:** only Laravel migrations/Eloquent touch these tables.

Entity count: **19 domain tables** (including `users`, and the `barber_service` pivot) + **1 session table** (`sessions`, Laravel SPA session driver). Sanctum's `personal_access_tokens` table is not used by the cookie-based SPA flow (kept out of the domain model).

---

## 2. ERD — Catalog, Content & Configuration

```mermaid
erDiagram
  USERS ||--o{ POSTS : "author_id"
  USERS ||--o{ PAGES : "created_by / updated_by"
  USERS ||--o{ SERVICES : "created_by / updated_by"
  USERS ||--o{ MEDIA : "uploaded_by"
  USERS ||--o{ SITE_SETTINGS : "updated_by"
  USERS ||--o{ SESSIONS : "user_id"

  CATEGORIES ||--o{ POSTS : "category_id"
  CATEGORIES ||--o{ SERVICES : "category_id"

  MEDIA |o--o{ PAGES : "featured_media_id"
  MEDIA |o--o{ POSTS : "featured_media_id"
  MEDIA |o--o{ SERVICES : "featured_media_id"
  MEDIA |o--o{ BRANCHES : "photo_media_id"
  MEDIA |o--o{ BARBERS : "photo_media_id"
  MEDIA ||--o{ MEDIA_ATTACHMENTS : "media_id"
  SERVICES ||--o{ MEDIA_ATTACHMENTS : "gallery (polymorphic)"
  POSTS ||--o{ MEDIA_ATTACHMENTS : "inline gallery (polymorphic)"

  BRANCHES ||--o{ BARBERS : "branch_id"
  BARBERS }o--o{ SERVICES : "barber_service"

  USERS {
    bigint id PK
    varchar name
    varchar email UK
    varchar password
    enum role "admin | editor"
    boolean is_active
    timestamp last_login_at
  }
  SESSIONS {
    varchar id PK
    bigint user_id FK
    varchar ip_address
    text user_agent
    longtext payload
    int last_activity
  }
  MEDIA {
    bigint id PK
    varchar disk
    varchar path UK
    varchar original_name
    varchar mime_type
    int size_bytes
    smallint width
    smallint height
    varchar alt_ar
    varchar alt_en
    varchar title
    bigint uploaded_by FK
  }
  MEDIA_ATTACHMENTS {
    bigint id PK
    bigint media_id FK
    varchar mediable_type
    bigint mediable_id
    varchar collection
    smallint sort_order
  }
  CATEGORIES {
    bigint id PK
    enum type "service | post"
    varchar name_ar
    varchar name_en
    varchar slug UK
    smallint sort_order
  }
  PAGES {
    bigint id PK
    varchar slug UK
    varchar title_ar
    varchar title_en
    longtext body_ar
    longtext body_en
    bigint featured_media_id FK
    enum status "draft | published"
    datetime published_at
    boolean is_system
    bigint created_by FK
    bigint updated_by FK
    datetime deleted_at
  }
  POSTS {
    bigint id PK
    bigint category_id FK
    bigint author_id FK
    varchar slug UK
    varchar title_ar
    varchar title_en
    longtext body_ar
    longtext body_en
    bigint featured_media_id FK
    enum status "draft | published"
    datetime published_at
    boolean is_featured
    bigint reading_minutes
    datetime deleted_at
  }
  SERVICES {
    bigint id PK
    bigint category_id FK
    enum type "service | package | product"
    varchar slug UK
    varchar name_ar
    varchar name_en
    decimal price_ils
    smallint duration_minutes
    bigint featured_media_id FK
    enum status "draft | published"
    datetime published_at
    boolean is_featured
    smallint sort_order
    datetime deleted_at
  }
  BRANCHES {
    bigint id PK
    varchar slug UK
    varchar name_ar
    varchar name_en
    varchar city_ar
    varchar address_ar
    varchar phone
    varchar whatsapp
    bigint photo_media_id FK
    smallint slot_interval_minutes
    boolean is_active
    smallint sort_order
  }
  BARBERS {
    bigint id PK
    bigint branch_id FK
    varchar slug UK
    varchar name_ar
    varchar name_en
    varchar title_ar
    bigint photo_media_id FK
    boolean is_featured
    boolean is_active
    smallint sort_order
  }
  SITE_SETTINGS {
    bigint id PK
    varchar group
    varchar key UK
    json value
    bigint updated_by FK
  }
  NAVIGATION_ITEMS {
    bigint id PK
    enum location "header | footer_quick | footer_legal"
    bigint parent_id FK
    varchar label_ar
    varchar label_en
    varchar url
    enum target "self | blank"
    smallint sort_order
    boolean is_active
  }
```

> `NAVIGATION_ITEMS.parent_id` is a self-reference (`navigation_items.id`, nullable, `ON DELETE SET NULL`). `barber_service` is shown as M:N; its columns are `barber_id`, `service_id` (composite PK, both `ON DELETE CASCADE`).

---

## 3. ERD — Scheduling, Booking, Inquiries & AI

```mermaid
erDiagram
  BRANCHES ||--o{ BRANCH_HOURS : "scheduled at"
  SCHEDULE_PERIODS ||--o{ BRANCH_HOURS : "defines"
  BARBERS ||--o{ BARBER_SCHEDULES : "works"
  SCHEDULE_PERIODS ||--o{ BARBER_SCHEDULES : "override in"

  BRANCHES ||--o{ BOOKINGS : "receives"
  SERVICES ||--o{ BOOKINGS : "booked as"
  BARBERS ||--o{ BOOKINGS : "serves"
  BOOKINGS ||--|{ BOOKING_SLOTS : "locks"
  BARBERS ||--o{ BOOKING_SLOTS : "locked for"
  USERS |o--o{ BOOKINGS : "created_by / status_changed_by"

  BRANCHES |o--o{ CONTACT_INQUIRIES : "receives"
  USERS |o--o{ CONTACT_INQUIRIES : "handled_by"
  USERS |o--o{ AI_GENERATIONS : "requests"

  SCHEDULE_PERIODS {
    bigint id PK
    varchar slug UK
    varchar name_ar
    varchar name_en
    date starts_on
    date ends_on
    smallint priority
    boolean is_default
    boolean is_active
    tinyint default_guard UK "generated: 1 or NULL"
  }
  BRANCH_HOURS {
    bigint id PK
    bigint branch_id FK
    bigint schedule_period_id FK
    tinyint day_of_week "0=Sun .. 6=Sat"
    boolean is_closed
    time opens_at
    time closes_at
    boolean spans_next_day
  }
  BARBER_SCHEDULES {
    bigint id PK
    bigint barber_id FK
    bigint schedule_period_id FK
    tinyint day_of_week "0=Sun .. 6=Sat"
    boolean is_day_off
    time starts_at
    time ends_at
    boolean spans_next_day
    time break_start
    time break_end
  }
  BOOKINGS {
    bigint id PK
    varchar reference UK
    bigint branch_id FK
    bigint service_id FK
    bigint barber_id FK
    varchar customer_name
    varchar customer_phone
    varchar customer_email
    varchar notes
    enum status "pending | confirmed | completed | cancelled"
    enum source "web | admin"
    date booking_date
    datetime starts_at
    datetime ends_at
    smallint duration_minutes
    decimal price_ils
    varchar service_name_ar
    varchar branch_name_ar
    varchar barber_name_ar
    bigint created_by FK
    bigint status_changed_by FK
    datetime confirmed_at
    datetime completed_at
    datetime cancelled_at
  }
  BOOKING_SLOTS {
    bigint id PK
    bigint booking_id FK
    bigint barber_id FK
    datetime slot_at
  }
  CONTACT_INQUIRIES {
    bigint id PK
    bigint branch_id FK
    varchar name
    varchar phone
    varchar email
    varchar subject
    text message
    enum status "new | in_progress | resolved"
    text admin_notes
    bigint handled_by FK
    datetime resolved_at
  }
  AI_GENERATIONS {
    bigint id PK
    bigint user_id FK
    enum feature
    varchar provider
    varchar model
    enum status "success | failed | rejected"
    varchar error_code
    char input_hash
    json input_snapshot
    json output
    int prompt_tokens
    int completion_tokens
    int latency_ms
    timestamp created_at
  }
```

---

## 4. Integrity Invariants & Database Constraints

### 4.1 Uniqueness
| Constraint | Table | Purpose |
|---|---|---|
| `users.email` | users | One account per email |
| `*.slug` | pages, posts, services, categories, branches, barbers, schedule_periods | Clean, unique CMS URLs/keys |
| `site_settings.key` | site_settings | One row per setting key |
| `bookings.reference` | bookings | Public reference lookup |
| `booking_slots (barber_id, slot_at)` | booking_slots | **Prevents double booking / overlapping appointments for a barber** |
| `branch_hours (branch_id, schedule_period_id, day_of_week)` | branch_hours | One hours row per branch/period/day |
| `barber_schedules (barber_id, schedule_period_id, day_of_week)` | barber_schedules | One override row per barber/period/day |
| `barber_service (barber_id, service_id)` | barber_service | No duplicate assignment |
| `media_attachments (mediable_type, mediable_id, media_id, collection)` | media_attachments | No duplicate gallery attachment |
| `schedule_periods.default_guard` (generated `CASE WHEN is_default = 1 THEN 1 ELSE NULL END`, UNIQUE) | schedule_periods | At most one default period |

### 4.2 Check Constraints (MySQL 8.0.16+ / MariaDB 10.6+ enforce; Laravel validation mirrors with friendly messages)
- `services`: `(type = 'product' AND duration_minutes IS NULL)` **or** `(type IN ('service','package') AND duration_minutes IS NOT NULL AND duration_minutes > 0 AND MOD(duration_minutes, 5) = 0)`.
- `services.price_ils >= 0`, `bookings.price_ils >= 0`.
- `bookings.ends_at > bookings.starts_at`, `bookings.duration_minutes > 0 AND MOD(bookings.duration_minutes, 5) = 0`.
- `branches.slot_interval_minutes IN (15, 30, 60)`.
- `branch_hours`: if `is_closed = 1` then `opens_at IS NULL AND closes_at IS NULL`; if open then both non-null and `(spans_next_day = 0 AND closes_at > opens_at) OR (spans_next_day = 1 AND closes_at <= opens_at)`.
- `barber_schedules`: if `is_day_off = 1` then start/end/break times are null; otherwise `starts_at` and `ends_at` non-null with the same overnight rule; break fields both null or both non-null with `break_start < break_end`.
- `schedule_periods`: when `is_default = 0`, `starts_on` and `ends_on` are non-null and `ends_on >= starts_on`. Non-default active periods must not overlap — enforced by FormRequest validation inside a transaction (range exclusion cannot be expressed as a simple MySQL CHECK).

### 4.3 Booking Slot Integrity
- Every 5-minute block of a booking interval `[starts_at, ends_at)` becomes one `booking_slots` row at `slot_at = starts_at + n*5min` (UTC). A 40-minute service writes 8 rows.
- Unique `(barber_id, slot_at)` means any two intervals sharing even one 5-minute block collide at insert time, regardless of service duration or start alignment.
- `bookings` holds `pending`, `confirmed`, and `completed` rows; cancellation deletes the booking's `booking_slots` rows in the same transaction. Completed bookings keep locks (their blocks lie in the past and do not affect future availability).
- Booking creation recalculates eligibility and availability inside the transaction; client-provided price/duration are never accepted.
- InnoDB unique-index duplicate (`SQLSTATE 23000`) on `booking_slots_barber_id_slot_at_unique` is translated to `SlotUnavailableException`. For "First Available", the service loops to the next eligible barber; otherwise returns 409.

### 4.4 Foreign-Key Delete Behavior
| Child column | References | On delete | Rationale |
|---|---|---|---|
| `posts.category_id`, `services.category_id` | categories | `RESTRICT` | Reassign content before deleting a category |
| `barbers.branch_id`, `branch_hours.branch_id` | branches | `RESTRICT` / `CASCADE` | A branch with barbers cannot be deleted; hours cascade when branch has no barbers/bookings |
| `bookings.branch_id`, `bookings.service_id`, `bookings.barber_id` | branches, services, barbers | `RESTRICT` | Preserve booking history; services are soft-deleted; branches/barbers with history cannot be hard-deleted |
| `booking_slots.booking_id` | bookings | `CASCADE` | Slots belong to booking |
| `booking_slots.barber_id` | barbers | `RESTRICT` | Never orphan locks |
| `barber_schedules.barber_id`, `barber_service.barber_id` | barbers | `CASCADE` | Safe child configuration |
| `branch_hours.schedule_period_id`, `barber_schedules.schedule_period_id` | schedule_periods | `CASCADE` | Removing a period removes its override rows |
| `media_attachments.media_id` | media | `RESTRICT` | Prevent broken gallery references |
| `pages/post/services.featured_media_id`, `barbers/branches.photo_media_id` | media | `RESTRICT` | Prevent broken featured images |
| `*.author_id`, `*.created_by`, `*.updated_by`, `*.handled_by`, `*.uploaded_by`, `*.status_changed_by`, `contact_inquiries.branch_id` | users, branches | `SET NULL` | Preserve records if operator account/branch is removed |
| `ai_generations.user_id` | users | `SET NULL` | Keep usage history |
| `navigation_items.parent_id` | navigation_items | `SET NULL` | Children become top-level if parent removed |
| `sessions.user_id` | users | `CASCADE` | Session cleanup |
| `media_attachments` (`mediable_type`, `mediable_id`) | logical (Service/Post) | Application-managed | Polymorphic; validated allowlist of attachable model types |

### 4.5 Media Reference Coverage (for `409 MEDIA_IN_USE`)
`MediaService::usage()` must check **all** of:
1. `pages.featured_media_id` — including trashed (`withTrashed`).
2. `posts.featured_media_id` — including trashed.
3. `services.featured_media_id` — including trashed.
4. `barbers.photo_media_id`.
5. `branches.photo_media_id`.
6. `media_attachments.media_id` with any mediable type/collection.
7. `site_settings` JSON values whose schema type is `media_id` (e.g. `home_hero.media_id`, `brand.logo_media_id`, `seo.og_media_id`) — recursive value scan for matching integer IDs.

### 4.6 Content Visibility Scopes
- `Post::published()`: `status = 'published' AND published_at IS NOT NULL AND published_at <= NOW() AND deleted_at IS NULL`.
- `Page::published()` and `Service::published()`: same; services add `bookable()` = `type IN ('service','package')`.
- `Branch::active()` / `Barber::active()`: `is_active = 1`; barber branch must be active.
- Public queries must never bypass these scopes; admin queries include drafts/trashed per explicit filters.

---

## 5. Seed Dataset (Summary — exact column values belong in seeders)

### 5.1 Branches
| Slug | Names (AR / EN) | Address | Demo phone / WhatsApp |
|---|---|---|---|
| `ramallah-main` | الفرع الرئيسي — رام الله / Main Branch — Ramallah | شارع الماصيون، رام الله، فلسطين / Al-Masyoun Street, Ramallah, Palestine | `+970590000001` |
| `nablus-rafidia` | الفرع الثاني — نابلس / Branch 2 — Nablus | شارع رفيديا، نابلس، فلسطين / Rafidia Street, Nablus, Palestine | `+970590000002` |

> Phone/email/WhatsApp seed values are **obviously demo placeholders** (`+97059000000x`, `*@qasahstudio.ps`) and are documented as replace-before-launch. Emails: `ramallah@qasahstudio.ps`, `nablus@qasahstudio.ps`. `slot_interval_minutes = 30`.

### 5.2 Team (Barbers)
| Slug | Name AR / EN | Title AR / EN | Branch |
|---|---|---|---|
| `tariq-al-khatib` | طارق الخطيب / Tariq Al-Khatib | حلّاق رئيسي وأخصائي فيد ناعم / Master Barber & Skin Fade Specialist | Ramallah |
| `kareem-mansour` | كريم منصور / Kareem Mansour | قصّات كلاسيكية وهندسة اللحية / Classic Cuts & Beard Architecture | Ramallah |
| `omar-darwish` | عمر درويش / Omar Darwish | أخصائي باقات العريس والمنشفة الساخنة / Groom Packages & Hot Towel Shave Specialist | Nablus |
| `yousef-nasser` | يوسف ناصر / Yousef Nasser | تصفيف عصري وقصّات الأطفال / Modern Styling & Kids Haircuts | Nablus |

### 5.3 Categories
- **Service:** `haircuts` (حلاقة الشعر / Haircuts), `beard-shave` (اللحية والحلاقة / Beard & Shave), `packages` (الباقات / Packages), `grooming-products` (منتجات العناية / Grooming Products).
- **Post:** `beard-care` (العناية باللحية / Beard Care), `hair-trends` (صيحات الشعر / Hair Trends), `seasonal-hours` (المواسم والمواعيد / Seasonal & Hours), `grooming-tips` (نصائح العناية / Grooming Tips).

### 5.4 Services, Packages & Products (ILS)
| Slug | Name AR / EN | Type | Category | Price | Duration |
|---|---|---|---|---:|---:|
| `classic-haircut` | قصّة كلاسيكية / Classic Haircut | service | haircuts | 40.00 | 30 |
| `skin-fade` | فيد ناعم / Skin Fade | service | haircuts | 50.00 | 40 |
| `kids-haircut` | قصّة أطفال / Kids Haircut | service | haircuts | 30.00 | 25 |
| `beard-trim-shape` | تهذيب وتحديد اللحية / Beard Trim & Shape | service | beard-shave | 25.00 | 20 |
| `hot-towel-shave` | حلاقة تقليدية بالمنشفة الساخنة / Hot Towel Traditional Shave | service | beard-shave | 45.00 | 35 |
| `haircut-beard-combo` | قصّة + لحية / Haircut + Beard Combo | package | packages | 65.00 | 50 |
| `groom-vip-package` | باقة العريس VIP / Groom / VIP Wedding Package | package | packages | 250.00 | 120 |
| `eid-glow-up-package` | باقة إشراقة العيد / Eid Glow-Up Package | package | packages | 120.00 | 75 |
| `matte-hair-clay` | طين الشعر مات / Matte Hair Clay | product | grooming-products | 60.00 | — |
| `argan-beard-oil` | زيت اللحية بالأرغان / Argan Beard Oil | product | grooming-products | 55.00 | — |
| `charcoal-facial-scrub` | مقشّر الوجه بالفحم / Charcoal Facial Scrub | product | grooming-products | 70.00 | — |

Featured: `groom-vip-package`, `eid-glow-up-package`, `skin-fade`, `haircut-beard-combo`. Published status for all seeded catalog items.

**Barber-service eligibility (many-to-many)**
| Barber | Services |
|---|---|
| Tariq (Ramallah) | classic-haircut, skin-fade, beard-trim-shape, haircut-beard-combo, groom-vip-package, eid-glow-up-package |
| Kareem (Ramallah) | classic-haircut, skin-fade, beard-trim-shape, hot-towel-shave, haircut-beard-combo, groom-vip-package, eid-glow-up-package |
| Omar (Nablus) | classic-haircut, beard-trim-shape, hot-towel-shave, haircut-beard-combo, groom-vip-package, eid-glow-up-package |
| Yousef (Nablus) | classic-haircut, skin-fade, kids-haircut, haircut-beard-combo, eid-glow-up-package |

### 5.5 Schedule Seeds
- **Default period** (`regular`, is_default = true, priority 0):
  - Both branches: Sunday–Thursday `10:00–22:00`; Friday `14:00–22:00`; Saturday `10:00–22:00`; no overnight spans.
  - Regular barber schedules for all four barbers mirror branch hours with a break `14:00–15:00` on open days (demonstrates explicit barber rows and breaks).
- **Demo seasonal periods (dates are illustrative and editable in CMS; verify against local moon sighting):**
  - `ramadan-1448` — "رمضان ١٤٤٨ (تجريبي)" / "Ramadan 1448 (demo)", `2027-02-08` → `2027-03-09`, priority 10, active. Both branches every day `16:00–00:30`, `spans_next_day = true`. No barber schedule rows for this period → barbers inherit resolved branch hours automatically.
  - `eid-al-fitr-1448` — "عيد الفطر ١٤٤٨ (تجريبي)" / "Eid Al-Fitr 1448 (demo)", `2027-03-10` → `2027-03-13`, priority 20, active. Both branches every day `10:00–23:00`.

### 5.6 Pages, Posts, Navigation, Settings, Users
- **Pages (published, `is_system = true`):** `about`, `privacy`, `terms`. Terms body includes booking/cancellation policy; all bodies written in Arabic with English translations.
- **Posts:** 3 published (`winter-beard-care-guide`, `summer-haircut-trends`, `ramadan-eid-hours`) + 1 draft (`eid-grooming-routine`) to demonstrate draft invisibility. Author = Editor/Admin accounts.
- **Navigation:** header (`/`, `/services`, `/about`, `/blog`, `/contact`); footer quick (`/book`, `/services`, `/about`, `/blog`, `/contact`); footer legal (`/privacy`, `/terms`). Arabic + English labels.
- **Settings keys (seeded in `site_settings`):**
  - `brand.*`: `name_ar`, `name_en`, `tagline_ar`, `tagline_en`, `logo_media_id`, `primary_color`, `accent_color`, `contact_email`
  - `home_hero.*`: `is_active`, `eyebrow_ar/en`, `title_ar/en`, `subtitle_ar/en`, `primary_cta_label_ar/en`, `primary_cta_url`, `secondary_cta_label_ar/en`, `secondary_cta_url`, `media_id`
  - `contact.*`: `phone`, `whatsapp`, `email`, `instagram_url`, `facebook_url`, `tiktok_url`
  - `booking.*`: `min_notice_minutes` (60), `max_advance_days` (30), `cancellation_hours` (2), `policy_ar`, `policy_en`
  - `seo.*`: `default_title_ar/en`, `default_description_ar/en`, `og_media_id`
  - `footer.*`: `about_ar/en`, `copyright_ar/en`
- **Demo users:** `admin@qasahstudio.ps` (role `admin`), `editor@qasahstudio.ps` (role `editor`); names and **passwords come from `DEMO_ADMIN_PASSWORD` / `DEMO_EDITOR_PASSWORD` env variables**; seeder warns and skips when blank. No credentials in source or docs.
- **Initial media:** generated/owned seed images for hero, 4 barbers, 11 catalog items (reuse where sensible), 3 published post covers, branches; seeded via `MediaSeeder` with stored files in `storage/app/public/media/seed/`. Provenance list maintained in README.

---

## 6. Query & Index Notes

| Query pattern | Index used |
|---|---|
| Public posts by status/date, category filter | `posts(status, published_at)`, `posts(category_id, status, published_at)` |
| Public services by status/type/category | `services(status, type, category_id)`, `services(is_featured, status)` |
| Home featured queries | `services(is_featured, status)`, `barbers(is_featured, is_active)`, `posts(is_featured, status)` |
| Availability lookup | `booking_slots` unique `(barber_id, slot_at)` covers range scans per barber; `bookings(barber_id, starts_at)` for admin |
| Booking lists/filters | `bookings(branch_id, booking_date, status)`, `bookings(booking_date, status)`, `bookings(status, starts_at)` |
| Today's/pending KPIs | `bookings(booking_date, status)`, `bookings(status, starts_at)` |
| Inquiry queue | `contact_inquiries(status, created_at)` |
| AI limits/history | `ai_generations(user_id, created_at)` |
| Schedule resolution | unique `(barber_id, schedule_period_id, day_of_week)`, `(branch_id, schedule_period_id, day_of_week)` |

**Search filters (`q`)** use parameterized `LIKE '%term%'` on bounded indexed/selected text columns (name/title/slug/phone/reference) and are limited to Admin/Editor endpoints or public catalog search. No user-supplied column names or raw SQL ordering.

*Continue to `04a-data-dictionary-cms.md` for full columns.*
