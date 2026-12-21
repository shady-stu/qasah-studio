# Qasah Studio — Phase 1.1: Scope, Roles, User Stories & Acceptance Criteria

> **Status:** Draft for client approval — no application code, migrations, or dependencies have been created.
> **Product:** Qasah Studio (قصّة ستوديو) — multi-branch barbershop, grooming catalog, online booking, and mini CMS for Palestine.
> **Default locale:** Arabic (`ar`, RTL). **Secondary locale:** English (`en`, LTR). **Currency:** Israeli New Shekel (`ILS`, `₪`). **Timezone:** `Asia/Hebron`.

---

## 1. Product Summary

Qasah Studio is a bilingual public website and internal content/booking management system for a two-branch Palestinian barbershop:

| Branch | Address | City |
|---|---|---|
| Main Branch | Al-Masyoun Street | Ramallah, Palestine |
| Branch 2 | Rafidia Street | Nablus, Palestine |

The public site lets guests discover services, packages, barbers, and grooming articles, then book an appointment without creating an account. The admin area lets the shop team manage every public word, image, schedule, booking, and inquiry, and draft new content with an AI assistant under human review.

### Product Goals

1. Convert a visitor into a confirmed booking in six clear steps with zero double bookings.
2. Make every public page — home hero, services, branches, barbers, hours, articles, legal pages, navigation, footer — editable from the CMS.
3. Support real shop operations: two branches, four barbers, seasonal schedules (Ramadan evening hours, Eid peak periods), booking status handling, and inquiry follow-up.
4. Use AI to speed up content drafting and SEO work while keeping a human editor in full control.

### Success Criteria (Acceptance-Level, Not Invented Business Claims)

- A guest can complete a booking end-to-end on mobile or desktop and receive a unique reference code.
- The API rejects any overlapping booking for the same barber, including concurrent requests.
- Draft content never appears in any public API response or public page.
- Admin and Editor permissions are enforced by Laravel on every protected endpoint.
- The AI assistant produces editable suggestions through a real external provider and never saves or publishes content by itself.
- Automated tests cover every critical path listed in section 9; the manual QA checklist passes.

---

## 2. Scope

### 2.1 In Scope

**Public website (Next.js, Arabic-first RTL, English toggle)**
- Home with CMS-managed hero and database-driven featured barbers, packages, services, and latest articles.
- About with story, mission, branches, opening hours, and barber profiles.
- Services & Products listing and detail pages with categories, search, filters, sort, gallery, ILS prices, duration, and booking action.
- Six-step online booking flow with live availability, validation, confirmation, and public reference lookup.
- Blog listing and article detail with category filter, pagination, and related articles.
- Contact page with validated form saved to the database and CMS-driven branch/contact/hours information.
- Privacy Policy, Terms of Use, and Booking/Cancellation Policy as CMS pages.
- Custom 404, loading skeletons, error states, empty states, SEO metadata, sitemap, and robots.

**Admin dashboard and mini CMS (`/admin`, Next.js + Laravel Sanctum)**
- Cookie/session authentication and role-based access control (`admin`, `editor`).
- Dashboard KPIs and recent activity.
- Full CRUD for Pages, Posts, Services/Products, Categories, Media, Branches, Barbers, Seasonal Periods & Working Hours, Navigation, and Users (Admin only).
- Booking management with search, filters, and status transitions.
- Contact inquiry management with search, filters, and status updates.
- Site settings: branding, homepage hero, contact details, social links, booking rules, SEO defaults, and footer content.
- Media library with validation, preview, usage detection, and protected deletion.
- AI Content & SEO Assistant integrated through Laravel only.

**Laravel REST API & data layer**
- Versioned JSON API (`/api/v1`), consistent envelope, pagination, filtering, validation errors, and rate limits.
- MySQL schema with migrations, seeders, Eloquent relationships, FKs, unique constraints, and slot-level booking integrity.
- Reusable services: `BookingAvailabilityService`, `BookingService`, `MediaService`, `AiContentAssistantService`, `ScheduleResolver`.
- Security: CORS, CSRF for stateful admin requests, throttling, secure uploads, Markdown-only rich text, sanitized logs, env-based secrets.

### 2.2 Out of Scope (v1)

- Online payment, deposits, or refunds (bookings are pay-at-branch; slot is held as `pending` until staff confirms or cancels).
- Customer accounts, login, saved favorites, or self-service rescheduling/cancellation (guests use the booking reference for read-only status lookup).
- Automatic WhatsApp/SMS/email notifications. The CMS exposes WhatsApp links and the confirmation screen provides a prefilled WhatsApp message; automated messaging is a future improvement.
- Multiple services in one booking (one service or package per appointment).
- Recurring appointments, waitlists, POS, inventory stock control, payroll, commissions, or reviews.
- Per-date holiday exceptions beyond schedule periods (a one-day schedule period can model a holiday).
- Native mobile apps.

---

## 3. Roles & Permission Matrix

| Capability | Guest / Visitor | Editor | Admin |
|---|:---:|:---:|:---:|
| Browse published pages, services, posts, branches, barbers, settings | Yes | Yes | Yes |
| Check availability and create a booking | Yes (throttled) | Yes | Yes |
| Look up booking by reference (masked data only) | Yes (throttled) | Yes | Yes |
| Submit contact inquiry | Yes (throttled) | Yes | Yes |
| Access `/admin` | No | Yes | Yes |
| Dashboard overview | No | Yes | Yes |
| Pages, Posts, Categories, Services/Products CRUD + draft/publish | No | Yes | Yes |
| Media list, upload, metadata edit, delete unused media | No | Yes | Yes |
| AI Content & SEO Assistant | No | Yes | Yes |
| Contact inquiries: list, view, update status/notes | No | Yes | Yes |
| Bookings: list, view, status changes, create walk-in | No | No | Yes |
| Branches, Barbers, Schedule Periods, Working Hours | No | No | Yes |
| Navigation links | No | No | Yes |
| Site settings | No | No | Yes |
| Users and roles | No | No | Yes |
| View AI usage history (own) | No | Yes | Yes (all users) |

**Rules**
- Authorization is enforced in Laravel policies/middleware. Next.js route guards are UX only.
- Inactive users (`is_active = false`) cannot log in; existing sessions are invalidated on the next request.
- The last active Admin cannot be demoted, deactivated, or deleted; an Admin cannot delete their own account.
- Seeders read demo account passwords from environment variables; no real credential is committed to Git.

---

## 4. User Stories & Acceptance Criteria

Acceptance criteria are written to be directly testable in Laravel feature tests, frontend component tests, and Playwright E2E tests.

### Epic A — Public Discovery & Content

#### US-PUB-01 — CMS-managed homepage
*As a visitor, I want a homepage that shows the shop's identity, signature services, barbers, and grooming advice so I can decide to book.*

**Acceptance criteria**
- `GET /` renders a hero using values from Laravel settings: headline, subtitle, background media, and primary CTA labelled default **"احجز قصّتك" / "Book Your Cut"** linking to `/book`.
- Hero, featured barbers, featured packages, top services, and latest three published articles come from the Laravel API; no business copy is hard-coded in Next.js.
- Featured sections render only published/active records; empty sections show a purposeful empty state or are hidden without breaking layout.
- The page is fully responsive at 360 px, 768 px, 1024 px, and 1440 px and mirrors correctly in RTL and LTR.

#### US-PUB-02 — About page
*As a visitor, I want to learn about Qasah Studio, its branches, hours, and barbers.*

**Acceptance criteria**
- `/about` renders CMS-managed story/mission plus active branches with address, phone/WhatsApp, opening hours, and active barbers grouped by branch.
- Content updates made in the CMS appear after publishing and revalidation, without a code deploy.
- SEO title and description come from the page record, with sensible fallbacks.

#### US-PUB-03 — Services & Products listing and detail
*As a visitor, I want to browse, search, and filter grooming services and products so I can find what I need and book it.*

**Acceptance criteria**
- `/services` lists published items across Haircuts, Beard & Shave, Packages, and Grooming Products.
- Search (`q`), category filter, type filter (service/package/product), price sort, and pagination are executed by Laravel; the frontend only renders returned data and filter state in the URL.
- Each card shows localized name, category, price formatted as `₪` ILS, and duration for bookable items.
- `/services/[slug]` shows description, price, duration, gallery, eligible barbers, and related items.
- Bookable items show **"احجز الآن" / "Book Now"** linking to `/book?service={slug}`; products show a WhatsApp/branch availability CTA instead of booking.
- Unknown, draft, or archived slugs return the custom 404 page.

#### US-PUB-04 — News & Blog
*As a reader, I want grooming articles and seasonal shop news so I can learn and return.*

**Acceptance criteria**
- `/blog` lists published posts ordered by `published_at` descending with category filter and pagination (9 per page default).
- `/blog/[slug]` renders title, cover, category, publish date, reading time, and Markdown body; draft or unpublished posts are inaccessible publicly.
- Related published posts share the same category (max 3); SEO metadata comes from the post with fallbacks.

#### US-PUB-05 — Dynamic legal pages & navigation
*As a visitor, I want clear privacy, terms, and booking/cancellation policies and working navigation.*

**Acceptance criteria**
- `/privacy` and `/terms` render CMS pages; the booking/cancellation policy is included in `/terms` and summarized on the booking confirmation screen.
- Header and footer links come from active navigation records; internal links resolve to valid routes and unknown routes render the custom 404.

#### US-PUB-06 — Contact & inquiry privacy
*As a visitor, I want to send a question to the right branch without my message becoming public.*

**Acceptance criteria**
- `/contact` shows branch contact details, addresses, and working hours from Laravel settings/branch data.
- Form fields: name (required, 2–100), phone (required, valid Palestinian format), email (optional, valid), branch (optional, active branch), subject (required, 3–150), message (required, 10–2000), locale, honeypot.
- Invalid input returns field-level errors (422) rendered inline next to labelled fields, with focus moved to the first invalid field.
- Valid submission returns 201 with a generic success message and stores one inquiry with status `new`; the public API exposes no endpoint to read inquiries.
- Submission is throttled (5/minute per IP) and a filled honeypot is silently accepted without persisting.

### Epic B — Online Booking

#### US-BKG-01 — Six-step booking flow
*As a guest, I want to pick a branch, service, barber, and time slot and enter my details so I can reserve a cut.*

**Acceptance criteria**
- `/book` presents steps in order: Branch → Service/Package → Barber → Date & Time → Details → Confirmation.
- Steps 1–5 show a persistent booking summary (branch, service, price, duration, date/time) and allow going back without losing valid selections.
- Changing branch resets barber and slot; changing service resets slot; the UI never submits stale availability.
- Step 2 lists only published bookable services/packages available at the selected branch; products are never offered.
- Step 3 lists active barbers at the branch who offer the selected service, plus an explicit **"First Available" / "أول متاح"** option.
- Step 4 loads slots from Laravel for the chosen branch, service, date, and optional barber; dates outside the allowed window are disabled. Closed days explain why no slots exist (e.g., closed or fully booked).
- Step 5 validates name, Palestinian phone/WhatsApp, optional email, and optional notes (max 500) inline and server-side.
- Success creates a booking with status `pending` and shows reference, date/time, branch address, price, status, and a WhatsApp link prefilled with the reference (no message is sent automatically).
- Double-submitting the form is prevented while loading; if the slot was taken meanwhile, the user sees a clear error and slots refresh.

#### US-BKG-02 — Palestinian phone validation and normalization
*As a guest, I want to enter my number naturally and be sure the shop can call or WhatsApp me.*

**Acceptance criteria**
- Accepted inputs include `0591234567`, `0569123456`, `+970591234567`, `00970591234567`, and `+970 59 123 4567` with spaces/dashes.
- Stored and returned format is normalized E.164 (`+9705XXXXXXXX`); invalid lengths, prefixes, or non-Palestinian country codes return 422 with an Arabic/English message.
- `059…` and `056…` normalize to `+97059…` and `+97056…` respectively.

#### US-BKG-03 — Availability reflects real schedules
*As a guest, I want accurate available times based on branch hours, barber schedules, breaks, and existing bookings.*

**Acceptance criteria**
- Availability is computed only by `BookingAvailabilityService` in Laravel using the branch/barber schedule for the resolved seasonal period and weekday, service duration, break intervals, minimum notice, maximum advance window, and existing slot locks.
- A slot is proposed only when the full service duration fits inside the barber's working interval and does not overlap a break or any `booking_slots` row.
- If a specific barber is requested, only that barber's times are returned. If "First Available" is chosen, slots are merged across eligible barbers; each slot includes the barbers available and a deterministic first-available barber.
- The API returns the date in `Asia/Hebron`, times with offset, and display labels; tests freeze the clock for deterministic results.

#### US-BKG-04 — No double bookings under concurrency
*As the shop, I want the database to guarantee that no barber is booked twice.*

**Acceptance criteria**
- Booking creation runs in a database transaction. The backend recalculates eligibility and availability; client-supplied price/duration are ignored.
- Slot locks are stored in `booking_slots` at 5-minute granularity with `UNIQUE(barber_id, slot_at)`; two overlapping bookings for the same barber cannot both commit, even with different start times or service durations.
- Losing a race returns `409 SLOT_UNAVAILABLE`; for "First Available", Laravel tries the next eligible barber once and returns the winning barber, otherwise `409`.
- Pending, confirmed, and completed bookings hold their locks; cancelling deletes the locks inside the same transaction so the time becomes bookable again.
- Automated tests cover sequential overlap, exact boundary adjacency (allowed), concurrent-style duplicate unique-key handling, and cancellation releasing slots.

#### US-BKG-05 — Booking reference lookup
*As a guest, I want to check my booking status using my reference code.*

**Acceptance criteria**
- `/book/[reference]` (and confirmation state) calls `GET /api/v1/bookings/{reference}` and displays status, localized service/branch/barber names, local date/time, price, and masked customer name/phone.
- The response never exposes full phone, email, notes, admin notes, or internal IDs beyond public references.
- Unknown or malformed references return 404 with a friendly "not found" state; lookup is throttled.

#### US-BKG-06 — Seasonal schedules (Ramadan / Eid)
*As an admin, I want date-bounded schedule periods and weekly hours so the booking engine adapts to Ramadan evenings and Eid peaks.*

**Acceptance criteria**
- `schedule_periods` includes one default period plus optional date-bounded periods (e.g., Ramadan, Eid) with priority and active flag; non-default active periods cannot overlap.
- Branch hours and barber schedules are stored per period and weekday. Missing barber schedule rows for a period inherit that period's resolved branch hours; missing branch hours for a specific period fall back to the default period.
- Times crossing midnight are supported (`spans_next_day = true`) and attributed to the business date that begins the shift.
- A period outside its date range has no effect; deleting/deactivating a period restores default resolution.

### Epic C — Admin Dashboard, CMS & Operations

#### US-ADM-01 — Secure authentication & session
*As a staff member, I want to log in and out securely so only authorized staff can manage the site.*

**Acceptance criteria**
- Admin login uses Laravel Sanctum stateful SPA cookies: `GET /sanctum/csrf-cookie`, `POST /api/v1/auth/login`, `GET /api/v1/auth/me`, `POST /api/v1/auth/logout`.
- Session cookie is `HttpOnly`, `SameSite=Lax`, and `Secure` in production; no auth token is stored in `localStorage`/`sessionStorage`.
- Login is throttled (5 failed attempts/minute per email+IP); invalid credentials return 422/401 with a generic message; inactive users are rejected.
- Unauthenticated access to `/admin/*` redirects to `/admin/login`; authenticated users lack CSRF token receive 419 and the API client refreshes the cookie once before retrying one time.
- Logout regenerates the session and invalidates it; browser Back does not reveal admin data (client cache is cleared and API returns 401).

#### US-ADM-02 — Dashboard overview
*As a staff member, I want a quick operational snapshot when I log in.*

**Acceptance criteria**
- Dashboard KPIs: published posts, draft posts, active published services, new inquiries, today's bookings, pending bookings, confirmed upcoming bookings, active barbers.
- Recent activity lists latest posts, bookings, and inquiries with localized labels, timestamps, status chips, and links to detail/edit screens.
- Widgets respect role: Editor sees content, AI, and inquiry widgets (no booking data); Admin sees everything.
- Empty datasets show helpful empty states, not zero-height cards or errors.

#### US-ADM-03 — Content CRUD with draft/publish workflow
*As an Editor, I want to create and edit pages, posts, categories, and services with SEO fields and draft/publish control.*

**Acceptance criteria**
- Create/edit forms include title (AR required, EN optional), slug (editable, unique, lowercase `[a-z0-9-]+`), description/excerpt, body (Markdown), category/type/duration/price where applicable, featured image/gallery, `seo_title`, `seo_description`, and status `draft`/`published`.
- Publishing (`draft → published`) sets `published_at` to the current UTC time; unpublishing (`published → draft`) clears it and hides the item publicly immediately; invalid input returns 422 field errors mapped to fields.
- Duplicate slug returns 422; deleting content soft-deletes it after a confirmation dialog; categories/branches/barbers referenced by other records cannot be deleted (409 with explanation).
- Protected system pages (`about`, `privacy`, `terms`, `is_system = true`) can be edited and published/unpublished but not deleted (409 `SYSTEM_PAGE_PROTECTED`).
- Service rules: `type` in `service|package|product`; `duration_minutes` required and multiple of 5 for service/package, forbidden for product; `price_ils` decimal ≥ 0; eligible barbers must be active and belong to a branch.

#### US-ADM-04 — Draft/publish visibility boundary
*As the shop, I want unpublished content to stay private.*

**Acceptance criteria**
- Every public list/detail endpoint applies published/active scopes; draft posts/pages/services and inactive barbers/branches never appear in public JSON, home aggregates, sitemaps, or Next.js pages.
- Public access to a draft slug returns 404. Admin endpoints require authentication and return drafts only to authorized roles.
- Automated tests assert every public endpoint and a Next.js public page against seeded draft records.

#### US-ADM-05 — Media library & protected deletion
*As a staff member, I want to upload and reuse images safely, and I want deletion blocked while an image is in use.*

**Acceptance criteria**
- Upload accepts JPEG, PNG, or WebP only, max 5 MB, max 4096×4096, verified by Laravel `image`/MIME inspection; SVG, GIF, PDF, scripts, and double-extension files are rejected with 422.
- Stored files use randomized names on the public disk under `media/YYYY/MM/`; original client names are metadata only; EXIF is stripped.
- Library supports grid/list, preview, search, alt/title editing, copy URL, and deletion. UI states cover uploading progress and failures.
- Deleting media referenced by any page, post, service, barber, branch, gallery attachment, or hero/settings key returns `409 MEDIA_IN_USE` with the list of referencing records; soft-deleted content still counts as a reference.
- If a check passes, the file and record are removed atomically enough that a failure leaves no dangling reference; automated tests cover each reference type and a successful delete.

#### US-ADM-06 — Booking management (Admin)
*As an Admin, I want to find and manage bookings so the branch runs smoothly.*

**Acceptance criteria**
- List supports search (reference, name, phone), filters (status, branch, barber, service, exact date, date range), sorting (newest, appointment date), and pagination.
- Detail shows all booking and customer fields plus status history timestamps and admin notes.
- Allowed status transitions only: `pending → confirmed | cancelled`; `confirmed → completed | cancelled`. Terminal states cannot change. Invalid transitions return `422 INVALID_STATUS_TRANSITION`.
- Cancelling releases slot locks in the same transaction and requires a confirmation; completing records `completed_at`. Actions require Admin role and are logged without leaking full customer data.
- Admin can create a walk-in/phone booking (`source=admin`) through the same `BookingService`; slot conflicts return 409.

#### US-ADM-07 — Inquiry management
*As an Editor or Admin, I want to review and track contact inquiries.*

**Acceptance criteria**
- List supports search (name, phone, email, subject, message), filter by status/branch/date range, and pagination; default sort newest first.
- Detail shows message and allows status change (`new → in_progress → resolved`, with reopening allowed: `in_progress/resolved → new` and `resolved → in_progress`) and internal admin notes.
- Inquiries are never exposed on public endpoints; all inquiry admin endpoints return 401/403 for guests.

#### US-ADM-08 — Settings, navigation, users, branches, barbers, schedules
*As an Admin, I want to configure the site and shop structure without code changes.*

**Acceptance criteria**
- Settings groups (branding, hero, contact, social, booking rules, SEO defaults, footer) are editable and validated; media IDs must reference existing media; hex colors validated; phone numbers normalized.
- Hero media updates immediately affect `/` after publish/revalidation; logo/colors drive frontend CSS variables through server-rendered settings.
- Navigation items can be created, edited, reordered, activated/deactivated per location (`header`, `footer_quick`, `footer_legal`).
- Users: Admin can create/edit role/active status/reset password; guards prevent deleting self or the last active Admin.
- Branches, barbers, and schedule periods support CRUD with constraints from the data model; barber-service assignments are editable.
- Working-hours editor supports bulk weekly upsert for branch hours and optional barber schedules per period, with day-off, overnight, and break validation (`break` inside shift).

### Epic D — AI Content & SEO Assistant

#### US-AI-01 — Generate content drafts in the CMS
*As an Editor, I want AI-generated service descriptions, article drafts, summaries, and SEO metadata so I can draft faster.*

**Acceptance criteria**
- Inside Post, Service, and Page editors, an "AI Assistant" panel collects: content type, feature (`service_description`, `article_draft`, `summary`, `seo_metadata`, `improve_text`), subject/title, branch (optional), category (optional), tone, target audience, keywords (max 10), language (`ar`, `en`, `both`), length, and optional existing text.
- Next.js calls `POST /api/v1/admin/ai/generate`; Laravel validates input, calls the configured provider (`gemini` or `openai`) via `AiContentAssistantService`, validates the structured result, logs usage, and returns suggestions.
- Returned suggestions (`summary`, `meta_title`, `meta_description`, `body` Markdown, `suggested_keywords`) appear in an editable preview panel; the editor can insert all or individual fields into the form, edit further, and discard.
- No CMS record is created or modified by the AI request; the editor must explicitly click Save Draft or Publish. Auto-publishing is impossible through the AI endpoint.

#### US-AI-02 — AI safety, failures, and limits
*As the product owner, I want AI failures and abuse handled gracefully without exposing secrets.*

**Acceptance criteria**
- Provider API key exists only in Laravel `.env`; it never appears in Next.js env, API responses, logs, or error messages.
- Requests time out after `AI_TIMEOUT_SECONDS` (default 25s); provider 4xx/5xx, timeout, malformed JSON, or safety blocks return `503 AI_GENERATION_FAILED` (or `422 AI_REFUSED`) with a safe user-facing message; the editor can retry or continue manually.
- Per-user limits: `AI_RATE_LIMIT_PER_HOUR` (default 20) and `AI_DAILY_LIMIT_PER_USER` (default 60) return `429 AI_LIMIT_EXCEEDED` with retry hint.
- Every attempt is recorded in `ai_generations` (user, feature, provider/model, status, latency, tokens, error code) without storing provider keys; failed calls are logged without sensitive input.
- Output is validated and safely rendered as text/Markdown (no raw HTML). Automated tests use a fake provider bound to the interface for success, timeout, upstream error, malformed output, rate limit, and refusal paths.

### Epic E — Cross-Cutting Quality

#### US-QA-01 — Accessibility & responsiveness
- All pages are keyboard operable, visible focus rings, semantic landmarks, labelled inputs with inline errors, `aria-live` for async status, color contrast ≥ 4.5:1 for text, and respect `prefers-reduced-motion`.
- RTL is the default; language toggle switches `lang`/`dir` and localized strings without layout breakage.

#### US-QA-02 — SEO & error states
- Public pages expose localized title/description, Open Graph basics, canonical paths, `sitemap.xml`, and `robots.txt` that exclude `/admin`.
- Skeleton loaders, empty states, retryable error panels, form errors, and custom 404 exist across public and admin surfaces.

---

## 5. Core Business Rules (Normative)

1. **Booking window & lead time:** bookable dates start today and end `today + booking.max_advance_days` (default 30). Earliest start is `now + booking.min_notice_minutes` (default 60), computed in `Asia/Hebron`.
2. **Slot grid:** candidate start times are generated from the resolved shift start in multiples of the branch's `slot_interval_minutes` (default 30). Service durations must be multiples of 5 minutes because locks are 5-minute blocks.
3. **Booking ownership:** a booking belongs to exactly one branch, one published bookable service, and one active barber at that branch who offers that service. Client-provided price/duration/totals are ignored; server snapshots them.
4. **Statuses:** `pending`, `confirmed`, `completed`, `cancelled`. Only `pending/confirmed/completed` hold locks. Only `cancelled` releases them.
5. **Cancellation policy default:** free cancellation up to `booking.cancellation_hours` (default 2) before appointment; displayed on `/terms` and confirmation. No online cancellation in v1; customers contact the branch via phone/WhatsApp.
6. **Draft visibility:** public content requires `status = published`, a non-null `published_at` not in the future, and `deleted_at IS NULL`. Drafts always return 404 publicly. Publishing sets `published_at = now()`; unpublishing clears it.
7. **Slugs:** globally unique per resource, lowercase Latin letters/numbers/hyphens, 3–120 chars, reserved words blocked (`admin`, `api`, `new`, `edit`).
8. **Deletion:** content types with history use soft delete or blocking rules; no hard delete may orphan bookings, inquiries, or media references.
9. **Pricing:** stored as `DECIMAL(8,2)`, displayed as `₪` with locale-aware numerals (`ar` may use Latin digits for prices/times for clarity; documented in UI dictionary).
10. **Public data minimization:** no public endpoint lists inquiries or users; booking lookup exposes masked identity only.

---

## 6. Non-Functional Requirements

| Area | Requirement |
|---|---|
| Architecture | Next.js consumes only Laravel REST APIs; Laravel is the only layer with DB access, business rules, AI calls, and secrets. |
| Performance | Public listing endpoints paginate (services default 12, posts default 9; max 50); home aggregate is one request; images lazy-load with responsive sizes; skeletons for loading routes. |
| Security | OWASP-aware validation, Eloquent/query builder only, Markdown-only content, rate limits, CORS allowlist, CSRF on stateful requests, hashed passwords, no secrets in Git, sanitized logs. |
| Reliability | Transactions around booking creation/cancellation; graceful upstream AI failures; DB constraints as final integrity line. |
| Maintainability | Thin controllers, Form Requests, Policies, API Resources, service classes, enums; no duplicated business rules in Next.js. |
| Accessibility | WCAG 2.1 AA target: keyboard, focus, labels, contrast, alt text, reduced motion, semantic headings. |
| Localization | Arabic-first RTL with English toggle; both languages stored for CMS content; localized UI dictionary and validation messages. |
| Observability | Laravel structured logs with request ID; never log full phone/email/notes; AI and booking conflict events logged at appropriate levels. |
| Compatibility | Current Chrome/Edge/Firefox/Safari, mobile 360 px+, PHP 8.2+, MySQL 8 or MariaDB 10.6+, Node 20+ (environment has Node 24). |

---

## 7. SDLC Task Plan

| Phase | Deliverable | Exit Check |
|---|---|---|
| 0. Setup | Repo structure (`backend/`, `frontend/`, `docs/`), `.gitignore`, `.env.example`; initial commit | No secrets staged; both apps boot |
| 1. Requirements & Design | This document set | **Client approval (current gate)** |
| 2. Laravel foundation | Migrations, models, enums, seeders, factories, base API envelope | `migrate:fresh --seed` passes; relationships tested |
| 3. Auth, RBAC & CMS APIs | Sanctum auth, policies, CRUD, media, schedules, bookings, inquiries, settings, AI service | Backend feature tests green |
| 4. Public Next.js | Layout, header/footer, home, about, services, blog, contact, legal, booking flow, SEO/404 | Public flows usable against API; responsive checks |
| 5. Admin Next.js | Login, shell, dashboard, all CRUD screens, editor with AI panel, booking/inquiry management | RBAC UI verified; AI flow end-to-end |
| 6. Testing & QA | PHPUnit/Pest, Vitest/RTL, Playwright E2E, manual checklist, bug fixes | All automated tests pass; QA signed |
| 7. Documentation & Delivery | README, setup guide, API docs, SDLC PDF/DOCX-ready doc, demo script | Reproduction from clean clone verified |

**Git plan:** small conventional commits per coherent change (`chore: scaffold laravel backend`, `feat(api): add booking slot integrity`, `feat(web): build booking wizard`, `test(api): cover booking conflicts`, `docs: add phase 1 design`). No `.env`, keys, or real passwords committed.

---

## 8. Test Strategy (Planned Evidence)

**Laravel (PHPUnit / Pest with `RefreshDatabase`)**
- Auth: login/logout/me, inactive user, throttling, CSRF stateful behavior where testable.
- RBAC: guest/editor/admin access matrices for every admin route group.
- Validation: slug uniqueness, phone formats, service type/duration rules, AI inputs, contact fields.
- CMS: CRUD, draft/publish visibility across public endpoints, soft delete, category/branch delete guards.
- Media: upload type/size spoof rejection, deletion blocked for page/post/service/barber/site-setting/gallery references, deletion allowed when unused.
- Booking: availability with schedules, breaks, overnight Ramadan period, lead time, max advance, first-available merge; conflicts sequential + race simulation; cancellation releases locks; status transitions.
- Contact: persisted, honeypot, throttle, no public read.
- AI: fake provider success, timeout, upstream 500, malformed JSON, rate/daily limit, refusal; assert no auto-save/publish DB writes.
- Settings/navigation/users: validation and last-admin guards.

**Frontend (Vitest + React Testing Library)**
- Booking wizard step validation/navigation and API error mapping.
- Contact form inline validation and success state.
- Admin content form (draft/publish), AI preview panel (edit/insert/discard, no auto-save).
- Localized/RTL rendering helpers, price/phone/date formatters, empty/error states.

**E2E (Playwright, real Laravel + MySQL + Next.js)**
1. Editor logs in → creates a post (or service) → uses mocked-at-network AI suggestion or fixture → edits → publishes → logs out → public page shows it; draft remains hidden.
2. Guest selects branch/service/barber/date/slot → submits booking → sees reference and `pending` status → admin confirms → public lookup shows `confirmed`.
3. Guest booking collision path (slot taken) shows recoverable error and refreshed slots.

**Manual QA checklist:** responsiveness at 4 widths, RTL/LTR toggle, keyboard-only pass, focus visibility, screen-reader labels, reduced motion, slow network/error/empty states, and AI failure state.

---

## 9. Open Decisions for Confirmation

| # | Decision proposed | Alternative if you prefer |
|---|---|---|
| D1 | Arabic-first at exact paths (`/about`, `/services`) with cookie-based language toggle and `<html lang/dir>` switching | Prefix English URLs (`/en/about`) for stronger bilingual SEO |
| D2 | Laravel Sanctum **SPA cookie/session** auth with CSRF; no tokens in browser storage | Bearer personal access tokens (simpler, less secure) |
| D3 | One `services` catalog table with `type = service / package / product` | Separate `services` and `products` tables |
| D4 | Guest booking only; pending holds slot until Admin confirms/cancels; no deposit or auto-expiry | Add pending-hold TTL or online deposit |
| D5 | Seasonal periods (`schedule_periods`) with priority, default fallback, overnight shifts | Fixed weekly hours only (not sufficient for Ramadan/Eid) |
| D6 | Soft delete for pages/posts/services; guarded or blocked deletes for referenced branches/barbers/categories/media | Hard deletes everywhere with reassignment prompts |
| D7 | Visual direction **"Olive & Vermilion Ledger"** (see UX doc) | Request a different visual world before UI build |

*End of Phase 1.1 — proceed to `02-ux-and-wireframes.md`.*
