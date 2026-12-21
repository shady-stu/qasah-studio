# Qasah Studio — Phase 1.4b: Data Dictionary — Scheduling, Booking, Inquiries & AI

> Companion to `04-data-model.md` and `04a-data-dictionary-cms.md`. All business datetimes are stored in **UTC**; `booking_date` and wall-clock schedule `TIME` values are interpreted in **`Asia/Hebron`**.

---

## 1. `schedule_periods`

| Column | Type | Constraints | Notes |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | |
| `slug` | VARCHAR(120) | NN, UK | `regular`, `ramadan-1448`, `eid-al-fitr-1448` |
| `name_ar` | VARCHAR(100) | NN | |
| `name_en` | VARCHAR(100) | NULL | |
| `starts_on` | DATE | NULL | NULL for default period; required for seasonal periods |
| `ends_on` | DATE | NULL | Inclusive end date |
| `priority` | SMALLINT UNSIGNED | NN, default 0 | Higher wins if somehow tied (overlap is rejected) |
| `is_default` | TINYINT(1) | NN, default 0 | Fallback period |
| `is_active` | TINYINT(1) | NN, default 1, INDEX | Inactive periods ignored |
| `default_guard` | TINYINT UNSIGNED | GENERATED ALWAYS AS `(CASE WHEN is_default = 1 THEN 1 ELSE NULL END)` STORED, UK | Ensures at most one default period (NULLs do not collide) |
| `created_at`, `updated_at` | TIMESTAMP | NULL | |

**Table CHECK (name `chk_schedule_periods_range`):**
```sql
(is_default = 1 AND starts_on IS NULL AND ends_on IS NULL AND is_active = 1)
OR (is_default = 0 AND starts_on IS NOT NULL AND ends_on IS NOT NULL AND ends_on >= starts_on)
```
**Indexes:** `UK(slug)`, `UK(default_guard)`, `INDEX(is_active, starts_on, ends_on)`.

**Rules**
- The default period cannot be deactivated or deleted (`409 DEFAULT_PERIOD_PROTECTED`).
- Active non-default periods must not overlap; `StoreSchedulePeriodRequest` / `UpdateSchedulePeriodRequest` validate against other active non-default rows inside a transaction and return field errors (`starts_on`/`ends_on`).
- Resolution for business date `D`: among active non-default periods where `starts_on <= D <= ends_on`, choose highest `priority` then latest `starts_on`; if none, return the default period.
- Deleting a period cascades its `branch_hours` and `barber_schedules` rows.

---

## 2. `branch_hours`

| Column | Type | Constraints | Notes |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | |
| `branch_id` | BIGINT UNSIGNED | NN, FK → branches.id `ON DELETE CASCADE`, INDEX | |
| `schedule_period_id` | BIGINT UNSIGNED | NN, FK → schedule_periods.id `ON DELETE CASCADE`, INDEX | |
| `day_of_week` | TINYINT UNSIGNED | NN | 0 = Sunday … 6 = Saturday |
| `is_closed` | TINYINT(1) | NN, default 0 | Closed all day |
| `opens_at` | TIME | NULL | Local wall-clock time |
| `closes_at` | TIME | NULL | Local wall-clock time; with `spans_next_day=1` refers to next calendar day |
| `spans_next_day` | TINYINT(1) | NN, default 0 | Overnight shift, e.g. `16:00` → `00:30` |
| `created_at`, `updated_at` | TIMESTAMP | NULL | |

**Indexes:** `UK(branch_id, schedule_period_id, day_of_week)`, `INDEX(schedule_period_id)`.

**Table CHECK (name `chk_branch_hours_times`):**
```sql
(is_closed = 1 AND opens_at IS NULL AND closes_at IS NULL AND spans_next_day = 0)
OR (is_closed = 0 AND opens_at IS NOT NULL AND closes_at IS NOT NULL AND (
      (spans_next_day = 0 AND closes_at > opens_at)
   OR (spans_next_day = 1 AND closes_at <= opens_at)
))
```
**Rules:** one row per branch/period/day is required for a period to define branch hours; if a specific period has no row for a branch+weekday, the resolver falls back to the default period's row for that branch+weekday. An overnight shift is attributed to the **business date on which it starts** (`booking_date` of the shift's opening day).

---

## 3. `barber_schedules`

| Column | Type | Constraints | Notes |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | |
| `barber_id` | BIGINT UNSIGNED | NN, FK → barbers.id `ON DELETE CASCADE`, INDEX | |
| `schedule_period_id` | BIGINT UNSIGNED | NN, FK → schedule_periods.id `ON DELETE CASCADE`, INDEX | |
| `day_of_week` | TINYINT UNSIGNED | NN | 0 = Sunday … 6 = Saturday |
| `is_day_off` | TINYINT(1) | NN, default 0 | Explicit day off for this period/weekday |
| `starts_at` | TIME | NULL | Local wall-clock |
| `ends_at` | TIME | NULL | Local wall-clock |
| `spans_next_day` | TINYINT(1) | NN, default 0 | Overnight shift |
| `break_start` | TIME | NULL | Break interval start (local wall-clock) |
| `break_end` | TIME | NULL | Break interval end |
| `created_at`, `updated_at` | TIMESTAMP | NULL | |

**Indexes:** `UK(barber_id, schedule_period_id, day_of_week)`, `INDEX(schedule_period_id)`.

**Table CHECK (name `chk_barber_schedules_times`):**
```sql
(is_day_off = 1 AND starts_at IS NULL AND ends_at IS NULL
  AND break_start IS NULL AND break_end IS NULL AND spans_next_day = 0)
OR (is_day_off = 0 AND starts_at IS NOT NULL AND ends_at IS NOT NULL AND (
      (spans_next_day = 0 AND ends_at > starts_at)
   OR (spans_next_day = 1 AND ends_at <= starts_at)
) AND (
      (break_start IS NULL AND break_end IS NULL)
   OR (break_start IS NOT NULL AND break_end IS NOT NULL AND break_end > break_start)
))
```
**Rules**
- Optional rows: if no row exists for `(barber, resolved period, weekday)`, the barber inherits the **resolved branch hours** for that date (no break).
- If a row exists with `is_day_off = 1`, the barber is unavailable that weekday.
- If explicit hours exist, the effective shift is the intersection of the barber's shift and the branch's resolved open interval; a break (if any) is subtracted. `UpdateBarberScheduleRequest` validates that the break lies inside the effective shift window (accounting for overnight shifts); failures return `break_end` errors.
- Deleting a barber cascades these rows.

---

## 4. `bookings`

| Column | Type | Constraints | Notes |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Internal only |
| `reference` | VARCHAR(20) | NN, UK | Public code, e.g. `QS-7K3M-9X2P` (32-char unambiguous alphabet; high entropy; collision retry) |
| `branch_id` | BIGINT UNSIGNED | NN, FK → branches.id `ON DELETE RESTRICT`, INDEX | |
| `service_id` | BIGINT UNSIGNED | NN, FK → services.id `ON DELETE RESTRICT`, INDEX | Bookable service/package; soft-deleted row still referenced |
| `barber_id` | BIGINT UNSIGNED | NN, FK → barbers.id `ON DELETE RESTRICT`, INDEX | Chosen or first-available barber, finalized at creation |
| `customer_name` | VARCHAR(100) | NN | |
| `customer_phone` | VARCHAR(20) | NN, INDEX | Normalized E.164 `+9705[69]XXXXXXX` |
| `customer_email` | VARCHAR(190) | NULL | |
| `notes` | VARCHAR(500) | NULL | Customer notes |
| `locale` | ENUM('ar','en') | NN, default `ar` | Submission language |
| `booking_date` | DATE | NN | Local business date (Asia/Hebron) on which shift starts |
| `starts_at` | DATETIME | NN | UTC instant |
| `ends_at` | DATETIME | NN | UTC instant |
| `duration_minutes` | SMALLINT UNSIGNED | NN | Snapshot from service at booking time |
| `price_ils` | DECIMAL(8,2) | NN, CHECK `>= 0` | Snapshot from service |
| `service_name_ar` | VARCHAR(200) | NN | Snapshot |
| `service_name_en` | VARCHAR(200) | NULL | Snapshot |
| `branch_name_ar` | VARCHAR(120) | NN | Snapshot |
| `branch_name_en` | VARCHAR(120) | NULL | Snapshot |
| `barber_name_ar` | VARCHAR(120) | NN | Snapshot |
| `barber_name_en` | VARCHAR(120) | NULL | Snapshot |
| `status` | ENUM('pending','confirmed','completed','cancelled') | NN, default `pending`, INDEX | Backed enum `BookingStatus` |
| `source` | ENUM('web','admin') | NN, default `web` | Walk-in/phone bookings use `admin` |
| `admin_notes` | TEXT | NULL | Internal only |
| `created_by` | BIGINT UNSIGNED | NULL, FK → users.id `ON DELETE SET NULL` | Admin user for `source=admin`; NULL for web |
| `status_changed_by` | BIGINT UNSIGNED | NULL, FK → users.id `ON DELETE SET NULL` | Last staff member who changed status |
| `confirmed_at` | DATETIME | NULL | UTC |
| `completed_at` | DATETIME | NULL | UTC |
| `cancelled_at` | DATETIME | NULL | UTC |
| `created_at`, `updated_at` | TIMESTAMP | NULL | |

**Table CHECKs:**
```sql
chk_bookings_time:     ends_at > starts_at
chk_bookings_duration: duration_minutes > 0 AND MOD(duration_minutes, 5) = 0
chk_bookings_price:    price_ils >= 0
```
**Indexes:** `UK(reference)`, `INDEX(branch_id, booking_date, status)`, `INDEX(barber_id, starts_at)`, `INDEX(status, starts_at)`, `INDEX(booking_date, status)`, `INDEX(service_id)`, `INDEX(customer_phone)`, `INDEX(created_by)`, `INDEX(status_changed_by)`.

**Rules**
- No soft delete; bookings are never hard-deleted in normal operations. `booking_slots` cascade only for exceptional maintenance.
- Reference generation retries on unique collision (negligible probability); public lookup is by reference only, throttled.
- Status transitions are enforced in `BookingService::transition()` (see appendix). Timestamps: set `confirmed_at` when entering `confirmed`, `completed_at` when entering `completed`, `cancelled_at` when entering `cancelled`; never clear terminal timestamps except when irrelevant (terminal states do not transition).
- Creating a booking inserts the row and its slot rows in one transaction. Cancelling sets status, `cancelled_at`, `status_changed_by`, and deletes `booking_slots` in one transaction.

---

## 5. `booking_slots`

| Column | Type | Constraints | Notes |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Surrogate for Eloquent convenience |
| `booking_id` | BIGINT UNSIGNED | NN, FK → bookings.id `ON DELETE CASCADE`, INDEX | |
| `barber_id` | BIGINT UNSIGNED | NN, FK → barbers.id `ON DELETE RESTRICT` | Denormalized for the unique guard |
| `slot_at` | DATETIME | NN, INDEX | UTC start of a 5-minute block; exactly divisible by 5 minutes |
| `created_at` | TIMESTAMP | NULL | No `updated_at` (rows are immutable) |

**Indexes:** `UNIQUE(barber_id, slot_at)` (name `booking_slots_barber_id_slot_at_unique`), `INDEX(booking_id)`, `INDEX(slot_at)`.

**Integrity rules**
- For a booking, rows are generated for `slot_at = starts_at, starts_at + 5m, …, ends_at - 5m`; count = `duration_minutes / 5`.
- Duplicate key on `(barber_id, slot_at)` is the authoritative conflict signal. `BookingService` catches it, rolls back, and converts to `SlotUnavailableException` (409 `SLOT_UNAVAILABLE`) or retries the next eligible barber when the guest chose "First Available".
- Availability checks read `booking_slots` for the candidate blocks; the unique index removes race conditions.
- Locks are deleted only on cancellation. Completed bookings remain in the table (historical, non-conflicting because their times are in the past).

---

## 6. `contact_inquiries`

| Column | Type | Constraints | Notes |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Never exposed publicly |
| `branch_id` | BIGINT UNSIGNED | NULL, FK → branches.id `ON DELETE SET NULL`, INDEX | Optional preferred branch |
| `name` | VARCHAR(100) | NN | |
| `phone` | VARCHAR(20) | NN | Normalized E.164 |
| `email` | VARCHAR(190) | NULL | |
| `subject` | VARCHAR(150) | NN | |
| `message` | TEXT | NN | Max 2000 chars validated |
| `locale` | ENUM('ar','en') | NN, default `ar` | |
| `status` | ENUM('new','in_progress','resolved') | NN, default `new` | Backed enum `InquiryStatus` |
| `admin_notes` | TEXT | NULL | Internal only |
| `handled_by` | BIGINT UNSIGNED | NULL, FK → users.id `ON DELETE SET NULL` | |
| `resolved_at` | DATETIME | NULL | Set when status becomes `resolved`; cleared when reopened |
| `created_at`, `updated_at` | TIMESTAMP | NULL | |

**Indexes:** `INDEX(status, created_at)`, `INDEX(branch_id)`, `INDEX(created_at)`.

**Rules**
- Public submission endpoint is write-only; no public index/show route exists.
- Honeypot field (`website`) is validated in the FormRequest; when filled, the request returns the same success response without inserting a row.
- Allowed status updates: `new → in_progress`, `in_progress → resolved`, `in_progress → new`, `resolved → in_progress`, `resolved → new` (Admin/Editor). `resolved_at` mirrors the `resolved` status.

---

## 7. `ai_generations`

| Column | Type | Constraints | Notes |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | |
| `user_id` | BIGINT UNSIGNED | NULL, FK → users.id `ON DELETE SET NULL`, INDEX | Requesting staff member |
| `feature` | ENUM('service_description','article_draft','summary','seo_metadata','improve_text') | NN, INDEX | Backed enum `AiFeature` |
| `provider` | VARCHAR(20) | NN | `gemini`, `openai`, or `fake` (tests only) |
| `model` | VARCHAR(100) | NN | Configured model string |
| `tone` | VARCHAR(30) | NULL | `professional`, `warm`, `playful`, `premium`, `concise` |
| `locale` | VARCHAR(10) | NN, default `ar` | `ar`, `en`, or `both` |
| `content_type` | VARCHAR(30) | NULL | `service`, `post`, `page` (UI context) |
| `input_hash` | CHAR(64) | NN | SHA-256 of canonicalized input (for auditing/duplicate insight) |
| `input_snapshot` | JSON | NULL | Sanitized brief (subject, tone, audience, keywords, language, length; truncated `existing_text`); no secrets/PII |
| `output` | JSON | NULL | Validated suggestions object; NULL on failure |
| `status` | ENUM('success','failed','rejected') | NN, default `success`, INDEX | `rejected` = provider refusal/safety block |
| `error_code` | VARCHAR(60) | NULL | Safe code, e.g. `TIMEOUT`, `UPSTREAM_ERROR`, `INVALID_OUTPUT`, `RATE_LIMITED`, `REFUSED` |
| `prompt_tokens` | INT UNSIGNED | NULL | From provider usage when available |
| `completion_tokens` | INT UNSIGNED | NULL | From provider usage when available |
| `latency_ms` | INT UNSIGNED | NULL | Measured around provider call |
| `created_at` | TIMESTAMP | NULL | No `updated_at` (immutable log) |

**Indexes:** `INDEX(user_id, created_at)`, `INDEX(status, created_at)`, `INDEX(feature, created_at)`.

**Rules**
- Every provider attempt writes one row (including failures) so per-user hourly/daily limits can count attempts.
- There is no FK from content tables to `ai_generations`; inserting an AI suggestion into a form and saving is a normal human-triggered CMS write with no automatic link.
- `output` JSON schema (stored and returned):
```json
{
  "variants": [
    {
      "locale": "ar",
      "summary": "string (optional for some features)",
      "meta_title": "string <= 60 chars (optional)",
      "meta_description": "string <= 160 chars (optional)",
      "body": "markdown string (optional)",
      "suggested_keywords": ["string"]
    }
  ]
}
```

---

## 8. Enum Appendix

| Enum | Values | Notes |
|---|---|---|
| `UserRole` | `admin`, `editor` | Capabilities in requirements doc |
| `ContentStatus` | `draft`, `published` | Pages, posts, services; public requires published + due `published_at` |
| `ServiceType` | `service`, `package`, `product` | `product` not bookable and has NULL duration |
| `BookingStatus` | `pending`, `confirmed`, `completed`, `cancelled` | `pending`, `confirmed`, `completed` hold slots |
| `BookingSource` | `web`, `admin` | Admin walk-ins/phone bookings |
| `InquiryStatus` | `new`, `in_progress`, `resolved` | |
| `NavigationLocation` | `header`, `footer_quick`, `footer_legal` | |
| `NavigationTarget` | `self`, `blank` | |
| `AiFeature` | `service_description`, `article_draft`, `summary`, `seo_metadata`, `improve_text` | |
| `AiStatus` | `success`, `failed`, `rejected` | |
| `AiTone` | `professional`, `warm`, `playful`, `premium`, `concise` | Validated in request |
| `MediaCollection` | `gallery` (allowed morph types: `service`, `post`) | Extensible via morph map |
| `ScheduleDay` | `0..6` (0 = Sunday … 6 = Saturday) | Palestine week starts Sunday; UI orders Sunday → Saturday |

### Booking status transition table (authoritative)

| From \ To | `pending` | `confirmed` | `completed` | `cancelled` |
|---|:---:|:---:|:---:|:---:|
| `pending` | — | ✅ | ❌ | ✅ |
| `confirmed` | ❌ | — | ✅ | ✅ |
| `completed` | ❌ | ❌ | — | ❌ |
| `cancelled` | ❌ | ❌ | ❌ | — |

- Any transition not marked ✅ → `422 INVALID_STATUS_TRANSITION`.
- Only transitions to `cancelled` delete `booking_slots`.
- Admin create walk-in booking: `source = admin`, initial status may be `pending` or `confirmed` (request field, default `confirmed` for phone bookings; both hold slots). Web create always `pending`.
- Completion is allowed only for bookings already `confirmed`; admins may complete a past or same-day appointment early once the customer has arrived.

*End of the data model documentation.*
