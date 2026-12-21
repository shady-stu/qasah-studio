# Qasah Studio — Phase 1.4a: Data Dictionary — Users, Media, CMS & Catalog

> Companion to `04-data-model.md`. Types are MySQL/MariaDB. `PK` primary key, `FK` foreign key, `UK` unique, `NN` not null. Unless stated, `created_at`/`updated_at` are nullable `TIMESTAMP` managed by Laravel.

---

## 1. `users`

| Column | Type | Constraints | Notes |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | |
| `name` | VARCHAR(100) | NN | Staff display name |
| `email` | VARCHAR(190) | NN, UK | Login identifier (lowercased) |
| `password` | VARCHAR(255) | NN | Hashed via Laravel Hash (bcrypt) |
| `role` | ENUM('admin','editor') | NN, default `editor` | Backed enum `UserRole` |
| `is_active` | TINYINT(1) | NN, default 1 | Inactive users cannot authenticate |
| `last_login_at` | TIMESTAMP | NULL | Updated on successful login |
| `remember_token` | VARCHAR(100) | NULL | Laravel session helper |
| `created_at`, `updated_at` | TIMESTAMP | NULL | |

**Indexes:** `UK(email)`, `INDEX(role, is_active)`.

**Rules:** never expose `password`/`remember_token`; deleting/demoting/deactivating the last active Admin is blocked; self-delete blocked. References from content/audit columns are `ON DELETE SET NULL`.

---

## 2. `sessions` (Laravel database session driver)

| Column | Type | Constraints | Notes |
|---|---|---|---|
| `id` | VARCHAR(255) | PK | Session ID |
| `user_id` | BIGINT UNSIGNED | NULL, FK → users.id `ON DELETE CASCADE`, INDEX | Null for guests (CSRF cookie flow) |
| `ip_address` | VARCHAR(45) | NULL | IPv4/IPv6 |
| `user_agent` | TEXT | NULL | Truncated by Laravel |
| `payload` | LONGTEXT | NN | Serialized session data |
| `last_activity` | INT | NN, INDEX | Unix timestamp |

---

## 3. `media`

| Column | Type | Constraints | Notes |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | |
| `disk` | VARCHAR(30) | NN, default `public` | Filesystem disk from `MEDIA_DISK` |
| `path` | VARCHAR(500) | NN, UK | Relative path, e.g. `media/2026/12/abc123.webp` |
| `file_name` | VARCHAR(255) | NN | Stored generated filename |
| `original_name` | VARCHAR(255) | NN | Client filename (metadata only, sanitized) |
| `mime_type` | VARCHAR(100) | NN | Detected MIME (`image/jpeg`, `image/png`, `image/webp`) |
| `extension` | VARCHAR(10) | NN | `jpg`, `png`, `webp` |
| `size_bytes` | INT UNSIGNED | NN | Stored file size |
| `width` | SMALLINT UNSIGNED | NULL | Pixels |
| `height` | SMALLINT UNSIGNED | NULL | Pixels |
| `alt_ar` | VARCHAR(255) | NULL | Arabic alt text |
| `alt_en` | VARCHAR(255) | NULL | English alt text |
| `title` | VARCHAR(255) | NULL | Optional display/caption title |
| `uploaded_by` | BIGINT UNSIGNED | NULL, FK → users.id `ON DELETE SET NULL`, INDEX | |
| `created_at`, `updated_at` | TIMESTAMP | NULL | |

**Indexes:** `UK(path)`, `INDEX(uploaded_by)`, `INDEX(created_at)`.
**Rules:** hard delete only through `MediaService::delete()` after usage inspection; SVG/GIF/PDF rejected; DB FKs from content tables use `RESTRICT`.

---

## 4. `media_attachments` (polymorphic gallery links)

| Column | Type | Constraints | Notes |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | |
| `media_id` | BIGINT UNSIGNED | NN, FK → media.id `ON DELETE RESTRICT`, INDEX | |
| `mediable_type` | VARCHAR(100) | NN | Allowed morph types: `service`, `post` (Laravel morph map) |
| `mediable_id` | BIGINT UNSIGNED | NN | Owner ID |
| `collection` | VARCHAR(40) | NN, default `gallery` | Future collections supported |
| `sort_order` | SMALLINT UNSIGNED | NN, default 0 | Gallery ordering |
| `created_at` | TIMESTAMP | NULL | |

**Indexes:** `UK(mediable_type, mediable_id, media_id, collection)`, `INDEX(media_id)`, `INDEX(mediable_type, mediable_id)`.
**Rules:** attaching validates owner exists and media exists; deleting an owner (post/service hard delete) cascades attachments at application level or via `MediaService::detachAll()`; posts/services normally soft-delete, so attachments remain and still count as media usage.

---

## 5. `categories`

| Column | Type | Constraints | Notes |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | |
| `type` | ENUM('service','post') | NN, INDEX | Category domain |
| `name_ar` | VARCHAR(100) | NN | |
| `name_en` | VARCHAR(100) | NULL | |
| `slug` | VARCHAR(120) | NN, UK | Global unique slug |
| `description_ar` | TEXT | NULL | |
| `description_en` | TEXT | NULL | |
| `sort_order` | SMALLINT UNSIGNED | NN, default 0 | |
| `created_at`, `updated_at` | TIMESTAMP | NULL | |

**Indexes:** `UK(slug)`, `INDEX(type, sort_order)`.
**Rules:** delete blocked with 409 while any post/service references it (`RESTRICT`); changing `type` blocked while referenced.

---

## 6. `pages`

| Column | Type | Constraints | Notes |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | |
| `slug` | VARCHAR(120) | NN, UK | e.g. `about`, `privacy`, `terms` |
| `title_ar` | VARCHAR(200) | NN | |
| `title_en` | VARCHAR(200) | NULL | |
| `excerpt_ar` | TEXT | NULL | Short summary |
| `excerpt_en` | TEXT | NULL | |
| `body_ar` | LONGTEXT | NULL | Markdown (no raw HTML) |
| `body_en` | LONGTEXT | NULL | Markdown |
| `featured_media_id` | BIGINT UNSIGNED | NULL, FK → media.id `ON DELETE RESTRICT` | Cover for About/custom pages |
| `status` | ENUM('draft','published') | NN, default `draft` | |
| `published_at` | DATETIME | NULL | Set to now (UTC) on draft→published; cleared on unpublish |
| `seo_title_ar` | VARCHAR(255) | NULL | |
| `seo_title_en` | VARCHAR(255) | NULL | |
| `seo_description_ar` | VARCHAR(320) | NULL | |
| `seo_description_en` | VARCHAR(320) | NULL | |
| `is_system` | TINYINT(1) | NN, default 0 | Seeded system pages (`about`, `privacy`, `terms`) |
| `created_by` | BIGINT UNSIGNED | NULL, FK → users.id `ON DELETE SET NULL` | |
| `updated_by` | BIGINT UNSIGNED | NULL, FK → users.id `ON DELETE SET NULL` | |
| `created_at`, `updated_at` | TIMESTAMP | NULL | |
| `deleted_at` | DATETIME | NULL, INDEX | Soft delete |

**Indexes:** `UK(slug)`, `INDEX(status, published_at)`, `INDEX(featured_media_id)`, `INDEX(deleted_at)`.
**Rules:** system pages cannot be deleted (`409 SYSTEM_PAGE_PROTECTED`); custom pages soft-delete; public scope: `status='published' AND published_at IS NOT NULL AND published_at <= UTC_TIMESTAMP() AND deleted_at IS NULL`.

---

## 7. `posts`

| Column | Type | Constraints | Notes |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | |
| `category_id` | BIGINT UNSIGNED | NN, FK → categories.id `ON DELETE RESTRICT`, INDEX | Must be a `post` category (app validation) |
| `author_id` | BIGINT UNSIGNED | NULL, FK → users.id `ON DELETE SET NULL`, INDEX | |
| `title_ar` | VARCHAR(200) | NN | |
| `title_en` | VARCHAR(200) | NULL | |
| `slug` | VARCHAR(120) | NN, UK | |
| `excerpt_ar` | TEXT | NULL | |
| `excerpt_en` | TEXT | NULL | |
| `body_ar` | LONGTEXT | NN | Markdown |
| `body_en` | LONGTEXT | NULL | Markdown |
| `featured_media_id` | BIGINT UNSIGNED | NULL, FK → media.id `ON DELETE RESTRICT`, INDEX | |
| `status` | ENUM('draft','published') | NN, default `draft` | |
| `published_at` | DATETIME | NULL | UTC; set on draft→published, cleared on unpublish (no future scheduling in v1) |
| `is_featured` | TINYINT(1) | NN, default 0 | Homepage "latest" uses latest 3 published regardless; featured can prioritize curated |
| `reading_minutes` | TINYINT UNSIGNED | NULL | Computed from body word count on save |
| `seo_title_ar` / `seo_title_en` | VARCHAR(255) | NULL | |
| `seo_description_ar` / `seo_description_en` | VARCHAR(320) | NULL | |
| `created_at`, `updated_at` | TIMESTAMP | NULL | |
| `deleted_at` | DATETIME | NULL, INDEX | Soft delete |

**Indexes:** `UK(slug)`, `INDEX(status, published_at)`, `INDEX(category_id, status, published_at)`, `INDEX(is_featured, status, published_at)`, `INDEX(author_id)`, `INDEX(featured_media_id)`, `INDEX(deleted_at)`.

---

## 8. `services` (services, packages & products in one catalog)

| Column | Type | Constraints | Notes |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | |
| `category_id` | BIGINT UNSIGNED | NN, FK → categories.id `ON DELETE RESTRICT`, INDEX | Must be a `service` category |
| `type` | ENUM('service','package','product') | NN, default `service`, INDEX | Only `service`/`package` are bookable |
| `name_ar` | VARCHAR(200) | NN | |
| `name_en` | VARCHAR(200) | NULL | |
| `slug` | VARCHAR(120) | NN, UK | |
| `short_description_ar` | VARCHAR(500) | NULL | Cards/list snippets |
| `short_description_en` | VARCHAR(500) | NULL | |
| `description_ar` | LONGTEXT | NULL | Markdown detail |
| `description_en` | LONGTEXT | NULL | |
| `price_ils` | DECIMAL(8,2) | NN, CHECK `>= 0` | ILS |
| `duration_minutes` | SMALLINT UNSIGNED | NULL | Required for service/package; NULL for product |
| `featured_media_id` | BIGINT UNSIGNED | NULL, FK → media.id `ON DELETE RESTRICT`, INDEX | |
| `status` | ENUM('draft','published') | NN, default `draft` | |
| `published_at` | DATETIME | NULL | UTC |
| `is_featured` | TINYINT(1) | NN, default 0 | Home packages/top services |
| `sort_order` | SMALLINT UNSIGNED | NN, default 0 | |
| `seo_title_ar` / `seo_title_en` | VARCHAR(255) | NULL | |
| `seo_description_ar` / `seo_description_en` | VARCHAR(320) | NULL | |
| `created_by` | BIGINT UNSIGNED | NULL, FK → users.id `ON DELETE SET NULL` | |
| `updated_by` | BIGINT UNSIGNED | NULL, FK → users.id `ON DELETE SET NULL` | |
| `created_at`, `updated_at` | TIMESTAMP | NULL | |
| `deleted_at` | DATETIME | NULL, INDEX | Soft delete |

**Table CHECK (name `chk_services_duration`):**
```sql
(type = 'product' AND duration_minutes IS NULL)
OR (type IN ('service','package') AND duration_minutes IS NOT NULL
    AND duration_minutes > 0 AND MOD(duration_minutes, 5) = 0)
```
**Indexes:** `UK(slug)`, `INDEX(status, type, category_id)`, `INDEX(is_featured, status)`, `INDEX(sort_order)`, `INDEX(featured_media_id)`, `INDEX(deleted_at)`.
**Rules:** soft-deleted services keep their slug reserved; bookings reference the row (`RESTRICT`); no hard delete while bookings exist.

---

## 9. `branches`

| Column | Type | Constraints | Notes |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | |
| `slug` | VARCHAR(120) | NN, UK | `ramallah-main`, `nablus-rafidia` |
| `name_ar` | VARCHAR(120) | NN | |
| `name_en` | VARCHAR(120) | NULL | |
| `city_ar` | VARCHAR(100) | NN | |
| `city_en` | VARCHAR(100) | NULL | |
| `address_ar` | VARCHAR(255) | NN | |
| `address_en` | VARCHAR(255) | NULL | |
| `phone` | VARCHAR(20) | NN | Normalized E.164 `+9705[69]XXXXXXX` |
| `whatsapp` | VARCHAR(20) | NULL | Normalized E.164 |
| `email` | VARCHAR(190) | NULL | Contact email |
| `map_url` | VARCHAR(500) | NULL | HTTPS external map link |
| `photo_media_id` | BIGINT UNSIGNED | NULL, FK → media.id `ON DELETE RESTRICT`, INDEX | |
| `slot_interval_minutes` | SMALLINT UNSIGNED | NN, default 30, CHECK `IN (15,30,60)` | Candidate start-time grid |
| `is_active` | TINYINT(1) | NN, default 1, INDEX | Inactive branches hidden publicly |
| `sort_order` | SMALLINT UNSIGNED | NN, default 0 | |
| `created_at`, `updated_at` | TIMESTAMP | NULL | |

**Indexes:** `UK(slug)`, `INDEX(is_active, sort_order)`, `INDEX(photo_media_id)`.
**Rules:** delete blocked while barbers or bookings reference it (`RESTRICT`, 409 `BRANCH_IN_USE`); deactivate instead. `contact_inquiries.branch_id` uses `SET NULL`.

---

## 10. `barbers`

| Column | Type | Constraints | Notes |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | |
| `branch_id` | BIGINT UNSIGNED | NN, FK → branches.id `ON DELETE RESTRICT`, INDEX | Primary branch |
| `name_ar` | VARCHAR(120) | NN | |
| `name_en` | VARCHAR(120) | NULL | |
| `slug` | VARCHAR(120) | NN, UK | |
| `title_ar` | VARCHAR(160) | NULL | Role/specialty |
| `title_en` | VARCHAR(160) | NULL | |
| `bio_ar` | TEXT | NULL | Markdown or plain text (rendered as plain paragraphs) |
| `bio_en` | TEXT | NULL | |
| `photo_media_id` | BIGINT UNSIGNED | NULL, FK → media.id `ON DELETE RESTRICT`, INDEX | |
| `is_featured` | TINYINT(1) | NN, default 0 | Homepage |
| `is_active` | TINYINT(1) | NN, default 1, INDEX | Inactive barbers hidden and not bookable |
| `sort_order` | SMALLINT UNSIGNED | NN, default 0 | Deterministic first-available order |
| `created_at`, `updated_at` | TIMESTAMP | NULL | |

**Indexes:** `UK(slug)`, `INDEX(branch_id, is_active)`, `INDEX(is_featured, is_active)`, `INDEX(photo_media_id)`.
**Rules:** delete blocked if any booking references barber (`RESTRICT`); schedules and service assignments cascade; UI recommends deactivation instead.

---

## 11. `barber_service` (pivot)

| Column | Type | Constraints | Notes |
|---|---|---|---|
| `barber_id` | BIGINT UNSIGNED | PK (composite), FK → barbers.id `ON DELETE CASCADE` | |
| `service_id` | BIGINT UNSIGNED | PK (composite), FK → services.id `ON DELETE CASCADE`, INDEX | |
| `created_at` | TIMESTAMP | NULL | |

**Rules:** only attach services of type `service` or `package` (validation); products excluded. A booking requires this row.

---

## 12. `navigation_items`

| Column | Type | Constraints | Notes |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | |
| `location` | ENUM('header','footer_quick','footer_legal') | NN, INDEX | |
| `parent_id` | BIGINT UNSIGNED | NULL, FK → navigation_items.id `ON DELETE SET NULL`, INDEX | Header dropdown parent only, one level |
| `label_ar` | VARCHAR(80) | NN | |
| `label_en` | VARCHAR(80) | NULL | |
| `url` | VARCHAR(500) | NN | Internal `/path` or `https://…`; validated scheme allowlist |
| `target` | ENUM('self','blank') | NN, default `self` | `blank` adds `rel="noopener noreferrer"` |
| `sort_order` | SMALLINT UNSIGNED | NN, default 0 | |
| `is_active` | TINYINT(1) | NN, default 1 | |
| `created_at`, `updated_at` | TIMESTAMP | NULL | |

**Indexes:** `INDEX(location, is_active, sort_order)`, `INDEX(parent_id)`.
**Rules:** `javascript:`, `data:`, and protocol-relative URLs rejected; parent must be an active header item and not itself a child; reorder endpoint updates `sort_order` in a transaction.

---

## 13. `site_settings`

| Column | Type | Constraints | Notes |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | |
| `group` | VARCHAR(50) | NN, INDEX | `brand`, `home_hero`, `contact`, `booking`, `seo`, `footer` |
| `key` | VARCHAR(100) | NN, UK | Dotted key, e.g. `home_hero.title_ar` |
| `value` | JSON | NN | Scalar/typed value per schema |
| `updated_by` | BIGINT UNSIGNED | NULL, FK → users.id `ON DELETE SET NULL` | |
| `created_at`, `updated_at` | TIMESTAMP | NULL | |

**Indexes:** `UK(key)`, `INDEX(group)`.
**Rules:** keys are allowlisted in `config/qasah.php` with type, validation rules, and `public` flag. Admin updates validate each value; media ID keys validate that the media row exists. Public endpoint returns only `public = true` keys (never internal emails not marked public). `MediaService` scans media-typed values for usage before deletion. Settings are read through `SettingsService` (DB values with config fallback); no cached stale copy.

---

*Continue to `04b-data-dictionary-booking-ai.md` for schedule, booking, inquiry, and AI tables + enum appendix.*
