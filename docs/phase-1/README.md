# Qasah Studio (قصّة ستوديو) — Phase 1: Requirements & Design Package

> **STATUS: PHASE 1 COMPLETE — AWAITING APPROVAL**
> No migrations, models, seeders, services, controllers, Next.js pages, tests, or application dependencies have been created. Only this documentation set exists inside the project directory.
>
> **Approval gate:** implementation begins only after you confirm this package (or request revisions). See [Approval Checklist](#8-approval-checklist).

**Project:** Bilingual (Arabic-first RTL / English) multi-branch barbershop website, six-step booking engine, mini CMS, and Laravel-mediated AI content/SEO assistant.
**Stack:** Next.js App Router (JavaScript + React + Tailwind CSS) → Laravel 12 REST API → MySQL/MariaDB. AI providers are called only from Laravel.

---

## 1. How to Review This Package

| Order | Read | Time | Focus |
|---:|---|---|---|
| 1 | [01 — Scope & Requirements](01-scope-and-requirements.md) | ~15 min | Scope, roles, 24 user stories, business rules, task plan, decisions D1–D7 |
| 2 | [02 — UX & Wireframes](02-ux-and-wireframes.md) | ~15 min | Visual direction, design system, sitemap, wireframes, accessibility |
| 3 | [03 — Architecture](03-architecture.md) | ~12 min | Architecture diagram, request flows, folder structures, env contract, security |
| 4 | [04 — Data Model](04-data-model.md) + [04a](04a-data-dictionary-cms.md) + [04b](04b-data-dictionary-booking-ai.md) | ~15 min | Full ERD, column-level dictionary, constraints, seed dataset |
| 5 | [05 — API Contract](05-api-contract.md) + [05b Admin Reference](05b-api-admin-reference.md) | ~15 min | Endpoint catalogue, JSON samples, error codes, RBAC route matrix |

If you only have five minutes, read **§3 Decisions**, **§4 Key Design Choices**, and **§8 Approval Checklist** below.

---

## 2. Document Map

| File | Contents |
|---|---|
| [`01-scope-and-requirements.md`](01-scope-and-requirements.md) | Product summary, goals, in/out of scope, role/permission matrix, **24 user stories with testable acceptance criteria** across 5 epics, 10 normative business rules, NFRs, 8-phase SDLC task plan, git plan, test strategy, proposed decisions D1–D7. |
| [`02-ux-and-wireframes.md`](02-ux-and-wireframes.md) | Impeccable-grounded design brief, visual direction **"Olive & Vermilion Ledger"**, color/type/spacing/motion tokens, bilingual voice and microcopy, complete public + admin sitemap, ASCII RTL-first wireframes for every major screen, reusable component inventory, accessibility/responsiveness, UX risks, and how Impeccable is applied. |
| [`03-architecture.md`](03-architecture.md) | Non-negotiable architecture rules, Mermaid container diagram, five request flows (SSR, Sanctum SPA auth, booking concurrency, AI, media), backend layer/service catalogue, availability algorithm, error envelope, **complete `backend/` and `frontend/` folder structures**, frontend API client design, env variable contracts, security summary, logging/ops, implementation order. |
| [`04-data-model.md`](04-data-model.md) | ERD conventions, two Mermaid ERD diagrams (catalog/content/config and scheduling/booking/AI), 19 domain tables + `sessions`, uniqueness/check/FK/deletion rules, 5-minute slot invariant, media reference coverage, visibility scopes, seed dataset summary, index notes. |
| [`04a-data-dictionary-cms.md`](04a-data-dictionary-cms.md) | Column-level definitions, indexes and rules for `users`, `sessions`, `media`, `media_attachments`, `categories`, `pages`, `posts`, `services`, `branches`, `barbers`, `barber_service`, `navigation_items`, `site_settings`. |
| [`04b-data-dictionary-booking-ai.md`](04b-data-dictionary-booking-ai.md) | Column-level definitions and checks for `schedule_periods`, `branch_hours`, `barber_schedules`, `bookings`, `booking_slots`, `contact_inquiries`, `ai_generations`; enum appendix; authoritative booking status transition table; AI output JSON shape. |
| [`05-api-contract.md`](05-api-contract.md) | API conventions, success/error envelopes, error codes, rate limits, permission list, Sanctum cookie/CSRF auth flow, all public endpoints, booking availability/create/lookup, contact, AI generation endpoint with samples, public response reference. |
| [`05b-api-admin-reference.md`](05b-api-admin-reference.md) | Role access matrix, admin dashboard, full CRUD contracts for pages, posts, services/packages/products, categories, media, branches, barbers, schedule periods, branch hours, barber schedules, bookings, inquiries, navigation, settings, users, AI history, plus admin error quick reference. |

---

## 3. Decisions D1–D7 (Proposed — Please Confirm)

| # | Decision | Why | Alternative if you prefer |
|---|---|---|---|
| **D1** | **Arabic-first at exact unprefixed URLs** (`/about`, `/services`, `/book`) with a `qs_locale` cookie language toggle and server action updating `<html lang/dir>`. | Clean Arabic URLs for the primary audience; matches all required public paths. | Prefix English URLs (`/en/about`) for stronger bilingual SEO. |
| **D2** | **Laravel Sanctum stateful SPA cookies + CSRF** (`/sanctum/csrf-cookie`, `credentials: include`, `X-XSRF-TOKEN`); no tokens in browser storage. | HttpOnly session cookie is safer than localStorage tokens; first-party admin SPA fits Sanctum's stateful mode. | Bearer personal access tokens (simpler, less secure). |
| **D3** | **One `services` table** with `type = service \| package \| product`; products have no duration, no barber assignment, and are not bookable. | Shared category, media, SEO, and CMS workflow; booking eligibility is one rule. | Separate `services` and `products` tables. |
| **D4** | **Guest booking only, no payments.** Web bookings start `pending` and hold the slot until Admin confirms or cancels; no auto-expiry TTL. | Matches shop phone-confirmation workflow and avoids holding money; simple, predictable operations. | Add pending-hold TTL or online deposit. |
| **D5** | **Seasonal schedules via `schedule_periods`**: single default period + date-bounded periods with priority; `branch_hours` rows per period/weekday; optional `barber_schedules` override rows (otherwise barber inherits branch hours); overnight shifts supported with `spans_next_day`. | Covers Ramadan evening shifts (`16:00 → 00:30`) and Eid peak periods without date-by-date hacks; one-day periods can model holidays. | Fixed weekly hours only (not sufficient for Ramadan/Eid). |
| **D6** | **Soft delete for `pages`, `posts`, `services`**; guarded/blocked hard deletes for referenced categories, branches, barbers, and media (`409`); deactivate (`is_active`) instead of deleting branches/barbers with history. | Preserves booking history, analytics, and media references; protects public URLs and auditability. | Hard deletes everywhere with reassignment prompts. |
| **D7** | **Visual direction "Olive & Vermilion Ledger" (دفتر الزيتون والقرمزي):** Reem Kufi / Barlow Condensed display, Almarai / Public Sans body; ink, forest, olive, limestone, and vermilion palette; ticket/docket and ledger motifs; public pages in Persuade mode, admin in Operate mode. | Gives the brand a specific, non-generic Palestinian barbershop identity while staying legible and operational. | Request a different visual world before any UI build. |

---

## 4. Key Design Choices Already Locked Into the Docs

### Booking & scheduling
- **Concurrency authority:** every 5-minute block of a booking is a row in `booking_slots`; `UNIQUE(barber_id, slot_at)` makes overlapping double booking impossible even under simultaneous requests. A duplicate-key error becomes `409 SLOT_UNAVAILABLE` (or the service tries the next eligible barber when the guest chose **First Available**).
- **Locks are held** by `pending`, `confirmed`, and `completed`; only cancelling a booking deletes its lock rows in the same transaction. Creating a booking inserts the booking + all slot rows in one transaction.
- **Server-side recalculation:** the client cannot send price or duration; Laravel snapshots service name, price, duration, and branch/barber names at booking time.
- **Palestinian phones:** accepted inputs like `059…`, `056…`, `+970…`, `00970…` normalize to E.164 `+9705[69]XXXXXXX`; invalid numbers return localized 422 errors.
- **Timezone:** all instants stored in UTC; availability, business dates, opening hours, and overnight shifts are evaluated in `Asia/Hebron`.
- **Status transitions (authoritative):** `pending → confirmed | cancelled`; `confirmed → completed | cancelled`; `completed` and `cancelled` are terminal. Illegal transitions return `422 INVALID_STATUS_TRANSITION`.
- **Booking window:** today through `today + max_advance_days` (default 30); earliest start is `now + min_notice_minutes` (default 60).
- **Reference format:** `QS-XXXX-XXXX` with a 32-character unambiguous alphabet, unique, looked up read-only with masked customer data and strict throttling.

### AI assistant
- Laravel only: `AiContentAssistantService` depends on `AiProviderInterface`; real providers (`GeminiProvider`, `OpenAiProvider`) are selected by `AI_PROVIDER`/`AI_API_KEY`; tests use `FakeAiProvider`.
- Features: `service_description`, `article_draft`, `summary`, `seo_metadata`, `improve_text`; outputs are returned as editable **suggestions only** and are logged in `ai_generations`.
- **Never auto-saves or auto-publishes.** Content is persisted only when a human explicitly saves/publishes through the normal CMS endpoints.
- Limits and failures: 25s timeout, 20 requests/hour per user + 60/day per user, timeouts/upstream failures/invalid JSON mapped to `503 AI_GENERATION_FAILED` (or `422 AI_REFUSED` for provider refusal), with safe client messages and no secrets in responses. Arabic prompts are written to produce natural Arabic, not translated English.
- Provider key remains server-side; the frontend never sees it or calls the provider.

### Media
- JPEG/PNG/WebP only, max 5 MB, max 4096×4096 px; validated by MIME + extension, re-encoded to strip EXIF, random filename, stored under `media/YYYY/MM/`.
- SVG, GIF, PDF, and other types rejected (`415`/`422`).
- Deletion is blocked with `409 MEDIA_IN_USE` + `usages[]` whenever referenced by any page, post, service, barber, branch, gallery attachment, or `site_settings` JSON media key — including soft-deleted content.

### Auth, RBAC, and security
- **Admin:** full access. **Editor:** content (pages, posts, services, categories), media, inquiries, AI, own AI history, content/inquiry dashboard widgets only. **Guest:** public reads, availability, create booking, lookup by reference, submit inquiry.
- Laravel Policies are the source of truth; Next.js route guards are UX only.
- Inactive users cannot log in or continue using an existing session; the last active Admin cannot be demoted/deactivated/deleted; self-deletion and self-role changes blocked.
- Rate limits: login 5/min, public reads 120/min, availability 60/min, booking create 10/min, booking lookup 20/min, contact 5/min, admin 120/min, AI 20/hour + 60/day.
- Content bodies are Markdown-only (no raw HTML), rendered sanitized; all API responses use the unified envelope with `X-Request-Id`.

### Seed data (demo, safe placeholders)
- Accounts: `admin@qasahstudio.ps` and `editor@qasahstudio.ps`; passwords live only in local `backend/.env` (`DEMO_ADMIN_PASSWORD` / `DEMO_EDITOR_PASSWORD`), never committed; the seeder skips with a warning when they are blank.
- Branches: `ramallah-main`, `nablus-rafidia`; 4 barbers, 4 service categories, 4 post categories, 11 catalog items, 3 published posts + 1 draft, system pages `about`, `privacy`, `terms`, 7-day default hours, demo Ramadan period (`2027-02-08 → 2027-03-09`, 16:00–00:30), Eid period (`2027-03-10 → 2027-03-13`, 10:00–23:00), header/footer navigation, site settings, and seed media assets. All phone numbers are obviously fake (`+970590000001/2`); seasonal dates are illustrative and editable.

---

## 5. Constraints & Assumptions to Validate

These are documented assumptions; flag any you want changed before Phase 2:

1. **No customer accounts, payments, or automated messaging in v1.** Confirmation/lookup is read-only by reference; WhatsApp/phone follow-up is manual with a prefilled message link.
2. **One service or package per booking.** Multiple services in a single appointment is out of scope.
3. **Pending holds indefinitely** until staff confirms or cancels; there is no automatic expiry.
4. **Future-dated publishing is not in v1** — draft/publish toggles apply immediately, and `published_at` is set on publish / cleared on unpublish.
5. **AI calls are synchronous** from the admin UI (request → suggestions) with a 25s timeout; no background job queue is required for v1.
6. **Arabic is the required content language**, English is nullable with Arabic fallback in the UI.
7. **Header dropdowns are one level deep**; navigation is managed in CMS.
8. **Local development** targets `http://localhost:3000` (Next.js) and `http://localhost:8000` (Laravel API). Database engine is MySQL 8+ or MariaDB 10.6+.
9. **Demo content values** (names, prices, durations, post text, seasonal dates) are illustrative seed data meant to be replaced through the CMS; Ramadan/Eid dates should be verified against local moon sighting before launch.
10. **v1 runs on a single Laravel app + single Next.js app + single database**; no microservices, no Node backend, no direct DB access from Next.js.

---

## 6. Planned Deliverables After Approval (Not Yet Created)

| Phase | Output |
|---|---|
| 0–2 | Project scaffold, `.gitignore`, `.env.example` files (no secrets), initial commit; Laravel 12 app; migrations for all tables; models/enums/factories/seeders; API envelope/middleware; `migrate:fresh --seed` verified. |
| 3 | Sanctum auth + RBAC, policies, Form Requests, API Resources; CMS APIs for pages/posts/services/categories/media/branches/barbers/schedule periods/hours/bookings/inquiries/navigation/settings/users; `BookingAvailabilityService`, `BookingService`, `MediaService`, `ScheduleResolver`, `AiContentAssistantService`; PHPUnit/Pest feature tests. |
| 4 | Next.js public site: all required routes, RTL-first design system from the UX doc, six-step booking wizard, booking lookup, contact, legal pages, custom 404, loading/empty/error states, SEO metadata + sitemap/robots, English toggle. |
| 5 | Admin SPA: login, shell, dashboard, all CRUD screens, media library, schedule editors, booking manager, inquiry inbox, settings/navigation/users, Markdown editor + AI assistant panel with editable preview and explicit insert/save only. |
| 6 | Vitest/RTL component tests, Playwright E2E flows (draft-hide/publish, booking creation/confirmation, collision recovery, AI preview → edit → save), concurrency test, manual QA checklist across 4 breakpoints and RTL/LTR. |
| 7 | Final README/setup guide, API reference, SDLC report (PDF-ready), demo script, seed screenshots/evidence, clean-clone verification. |

**Git plan:** small conventional commits per coherent change; never commit `.env`, API keys, or real passwords. The project lives in `grids  app final project/` inside a larger parent repository; only project files will be staged or committed.

---

## 7. Explicitly Out of Scope for v1

- Payments, deposits, refunds, POS, inventory, commissions, payroll.
- Customer accounts, favorites, self-service rescheduling or online cancellation.
- Automated SMS/WhatsApp/email notifications (manual prefilled WhatsApp link only).
- Multi-service bookings, recurring appointments, waitlists, reviews/ratings.
- Native mobile apps, multi-tenant SaaS, per-date holiday exceptions beyond schedule periods.
- Automatic AI publishing, AI chat, or AI image generation.

---

## 8. Approval Checklist

Please confirm each item (reply with approvals, or list item numbers + requested changes):

- [ ] **1. Scope & out-of-scope** — `01-scope-and-requirements.md` §2, and the 24 user stories/acceptance criteria in §4.
- [ ] **2. Roles & permissions** — Admin / Editor / Guest matrix in §3.
- [ ] **3. Decisions D1–D7** — §3 above; especially **D1** (Arabic at root URLs) and **D2** (Sanctum cookie SPA auth).
- [ ] **4. Visual direction** — "Olive & Vermilion Ledger" and token set in `02-ux-and-wireframes.md` §2.
- [ ] **5. UX & wireframes** — public and admin screens in `02-ux-and-wireframes.md` §3–§4.
- [ ] **6. Architecture & folder structures** — `03-architecture.md` §2, §4.4, §5.4, §6.
- [ ] **7. Data model & seed dataset** — `04-data-model.md` §4–§5 plus data dictionaries `04a`/`04b`.
- [ ] **8. API contract** — `05-api-contract.md` + `05b-api-admin-reference.md`.
- [ ] **9. Assumptions in §5** — confirm or request changes.

**Approval phrase:** *"Approved — proceed to Phase 2"* (optionally noting any conditions). With approval, implementation starts in the documented order: scaffold → migrations/models/seeders → backend services + tests → public frontend → admin frontend → testing/QA → final docs & delivery.

**If requesting revisions:** list the document and section numbers (e.g., "D1: prefer `/en` URLs", "Wireframe 4: change booking step 2 layout"), and this package will be updated before any code is written.

---

*End of Phase 1 README — awaiting your confirmation.*
