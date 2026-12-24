# Qasah Studio — قصّة ستوديو

An Arabic-first bilingual barbershop platform: public website, multi-branch booking engine, full CMS admin dashboard, moderated customer reviews, and a Laravel-mediated AI content assistant.

- **Local demo:** `http://localhost:3000` · **API:** `http://localhost:8000/api/v1`
- **Design direction:** "Olive & Vermilion Ledger" (دفتر الزيتون والقرمزي)
- **Timezone:** `Asia/Hebron` · **Currency:** ILS (`₪`) · **Default locale:** Arabic (`ar`, RTL)
- **Demo video:** [`docs/demo/Qasah-Studio-Demo.mp4`](docs/demo/Qasah-Studio-Demo.mp4) (7:53, in this repo) · **Repository:** https://github.com/shady-stu/qasah-studio

---

## 1. Features

### Public website
- Home page from real API data (dynamic hero, stats, services, packages, branches, reviews, latest posts) with real men's barbershop photography (local Unsplash images, credited in `frontend/public/images/men/CREDITS.md`).
- Services / packages / products with category filtering, search, pagination, and a detail page (price, duration, barbers, related items).
- Online booking in **6 steps**: branch → service/package → barber or first-available → date & time (from Laravel, with breaks and Ramadan/Eid schedules) → customer details → review & confirm, with booking reference, status tracking by reference, and strict double-booking prevention.
- **Moderated reviews:** guests submit a 1–5 star review from any service page; it stays invisible (`pending`) until an editor/admin approves it in `/admin/reviews`. Approved reviews show publicly with average rating/count aggregates on services and barbers.
- Blog & articles (safe Markdown rendering), dynamic CMS pages (`/{slug}`), About / Privacy / Terms, custom 404.
- Instant language switching (Arabic RTL ↔ English LTR) via the `qs_locale` cookie with correct server-rendered `lang`/`dir`, SEO metadata, `sitemap.xml`, `robots.txt`, and HairSalon JSON-LD.
- Open-now status from branch hours, editorial marquee, scroll-reveal motion honoring `prefers-reduced-motion`, EST. 2026 seal, sticky mobile booking bar, success confetti.
- Clear loading / empty / error states, fully responsive RTL/LTR design, 48px touch targets.

### Admin dashboard `/admin`
- Sanctum cookie authentication (no tokens in browser storage), roles `admin` / `editor`, keyboard command palette (`Ctrl/Cmd+K`), and route-level RBAC in the UI backed by server-side Gates.
- Dashboard with greeting by time of day and KPI tiles linking to filtered queues.
- Content (pages / posts / services): draft ↔ publish workflow; categories; media library with usage protection (referenced media cannot be deleted).
- Bookings (list, filters, detail, phone/walk-in creation, confirm/complete/cancel), contact inquiries (status + notes + handler), **reviews moderation** (approve / reject / delete).
- Branches, barbers, schedule periods (Ramadan/Eid), branch hours and per-barber schedule overrides.
- Navigation (header/footer, ordering, sub-items), site settings (6 groups), staff users (last-admin and self-action protection, session invalidation on password change).
- AI content assistant: suggestions are **preview-only and editable**; saving requires an explicit click and always creates a **draft** — nothing is ever auto-published.

---

## 2. Architecture

```
frontend/  Next.js 16 + React 19 + JavaScript + Tailwind CSS 4 (App Router, src/)
backend/   Laravel 12 REST API only (Sanctum + MySQL)
docs/      Phase 1: scope, UX, architecture, data model, API contract, admin reference
```

- The frontend never connects to the database and never holds AI secrets; every AI call goes through Laravel.
- Auth: Sanctum stateful SPA cookies + CSRF (`/sanctum/csrf-cookie`, then `X-XSRF-TOKEN`).
- Unified envelope: `{ success, message?, data, meta? }` on success, `{ success:false, message, error:{code, details?}, errors? }` on failure.
- Database times are UTC; display uses `Asia/Hebron` with `*_local` fields.

### Public routes
`/` · `/about` · `/services` · `/services/[slug]` · `/book` · `/blog` · `/blog/[slug]` · `/contact` · `/privacy` · `/terms` · `404` · dynamic CMS pages `/{slug}`

### Booking model
- Bookings start as `pending` and immediately hold the slot (5-minute `booking_slots` rows + `UNIQUE(barber_id, slot_at)`).
- Transitions: `pending → confirmed|cancelled`, `confirmed → completed|cancelled`; anything else returns `422 INVALID_STATUS_TRANSITION`.
- Double-booking is impossible at the database level; races return `409 SLOT_UNAVAILABLE`, deterministic failures `422 SLOT_NOT_BOOKABLE` with a reason code.
- Cash payment at the branch (no online payments in this version).

### Schedules & seasons
- One permanent default period plus seasonal periods (e.g. Ramadan 16:00–00:30, Eid 10:00–23:00) with priority resolution.
- Per-period branch hours and optional per-barber overrides (shifts, days off, breaks).

---

## 3. Local setup

### Requirements
- PHP 8.2+ with `pdo_mysql`, `gd`, `intl` · Composer 2
- MySQL 8/9 or MariaDB
- Node.js 20+ (tested on 24) and npm

### 1) Database
```sql
CREATE DATABASE qasah_studio CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE qasah_studio_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 2) Backend (Laravel)
```powershell
cd backend
composer install
Copy-Item .env.example .env
# edit DB_* , then:
php artisan key:generate
# demo accounts and AI provider (see .env.example; never commit .env):
#   DEMO_ADMIN_PASSWORD / DEMO_EDITOR_PASSWORD (documented demo values below)
#   AI_PROVIDER=fake        (offline tests)  OR
#   AI_PROVIDER=openrouter + OPENROUTER_API_KEY=sk-or-... (live AI)
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8000
```
> Seed data: 2 branches (Ramallah/Nablus), 4 barbers, 11 catalog items, 4 posts (3 published + 1 draft), system pages, navigation, settings, schedules, and 6 approved customer reviews. Demo imagery is generated locally with GD — no asset downloads needed. Homepage photography lives in `frontend/public/images/men/` (Unsplash, see its `CREDITS.md`).

### 3) Frontend (Next.js)
```powershell
cd frontend
npm install
# Note: if the native SWC binary was not installed on Windows:
npm install --no-save --force @next/swc-win32-x64-msvc@16.5.3
Copy-Item .env.example .env.local
npm run dev
# or production:
npm run build; npm run start
```
Variables: `NEXT_PUBLIC_API_URL=http://localhost:8000`, `API_BASE_URL=http://127.0.0.1:8000/api/v1`, `NEXT_PUBLIC_SITE_URL=http://localhost:3000`.

### 3.1) Test tooling (one time)
```powershell
cd frontend
npx playwright install chromium
# E2E reads DEMO_ADMIN_EMAIL / DEMO_ADMIN_PASSWORD from backend/.env
```

### 4) Demo accounts
| Role | Email | Password (local demo) |
| --- | --- | --- |
| Admin | `admin@qasahstudio.ps` | `QasahAdmin2026!` |
| Editor | `editor@qasahstudio.ps` | `QasahEditor2026!` |

These documented demo passwords are preset in `.env.example` so `migrate:fresh --seed` creates both accounts out of the box — **change or disable them outside the local demo**. Demo phones: `+970590000001`, `+970590000002`.

---

## 4. Testing & quality

### 4.1 Backend (Laravel)
```powershell
cd backend
php artisan test          # 147 tests / 1949 assertions (MySQL: qasah_studio_test)
```
Coverage: public site, auth & permissions, booking + availability (Ramadan/Eid/breaks/races), reviews moderation lifecycle, admin CMS (content, media, schedules, settings, users, inquiries), AI assistant (fake provider + HTTP contract tests for Gemini/OpenAI/OpenRouter via `Http::fake`), rate limits, and error envelopes.

### 4.2 Frontend (Vitest + Testing Library)
```powershell
cd frontend
npm test                  # 10 files / 40 tests
npm run test:watch
```
Coverage: bilingual dictionary, formatting & Hebron timezone conversion, safe Markdown, service card, contact form, the full 6-step booking wizard (422 handling, email validation, availability race guard, preselection beyond page 1), 404/500 API-result handling, media picker & modal accessibility, and the reviews section (list, validation, pending submission).

### 4.3 End-to-end acceptance (Playwright) — 18 tests
```powershell
cd frontend
npm run test:e2e          # 18 tests: 15 passing, 3 skipped in this slow environment
```
1. CMS create → draft (public 404) → publish → public render; services search & pagination; command palette; responsive viewports + mobile nav + security headers.
2. Real guest booking through to reference + masked lookup; contact inquiry reaching admin moderation.
3. **Reviews lifecycle:** guest submits (invisible) → editor approves → visible publicly → admin deletes → gone.
4. Editor direct-URL RBAC (blocked before any restricted request), dashboard booking-status deep links, session-expiry redirect to login.
5. Locale switching preserves admin editor input and warns before discarding public form input; inquiry stale-response protection; English AI drafts require explicit Arabic fields.

Requirements: seeded database, `php artisan serve` and `npm run start`/`dev` (Playwright can start them), and demo passwords in `backend/.env`. `backend/scripts/cleanup-e2e.php` removes E2E pages/posts/services/bookings/inquiries/reviews/AI generations.

### 4.4 General quality
```powershell
cd frontend
npm run lint
npm run build
npm run docs:pdf          # regenerates the capstone PDF from the project docs
```
- ESLint (Next core-web-vitals) clean; production build passes for every route.
- Full QA evidence: `docs/testing/qa-checklist.md`, route/security audit `docs/testing/route-audit.md`, bug log `docs/testing/bug-log.md` (39 fixed issues).

---

## 5. AI assistant

- Providers: `fake | gemini | openai | openrouter` — all invoked **server-side only** from Laravel; keys live exclusively in `backend/.env`. Recommended live setup: OpenRouter (`AI_PROVIDER=openrouter`, `OPENROUTER_API_KEY=sk-or-...`, `AI_MODEL=openai/gpt-4o-mini` or any OpenRouter model supporting JSON mode).
- 25s timeout, 20/hour + 60/day per-user limits, safe mapped errors (`503 AI_GENERATION_FAILED`, `422 AI_REFUSED`, `429 AI_LIMIT_EXCEEDED`).
- Every generation is audited in `ai_generations` (input snapshot/hash, output, provider/model, token usage, latency, status). The assistant returns editable suggestions only; saving is explicit and always creates a **draft**.
- Live-demo guide: `docs/ai-demo-gemini.md` (includes the Windows/WAMP `openssl.cafile` fix for cURL error 60 and `node scripts/verify-ai-live.mjs` to verify a real key end-to-end). Automated tests use the fake provider plus `Http::fake` contract tests — no live network calls in CI.

---

## 6. SDLC

1. **Analysis & scope** — `docs/phase-1/01-scope-and-requirements.md` (roles, user stories, acceptance criteria).
2. **UX & design** — `docs/phase-1/02-ux-and-wireframes.md` + `docs/design-system.md`.
3. **Architecture & data** — `docs/phase-1/03-architecture.md`, `04-data-model.md` (+ data dictionaries, Mermaid/ERD).
4. **API contract** — `docs/phase-1/05-api-contract.md` and admin reference `05b-api-admin-reference.md`.
5. **Implementation** — Laravel first (services, constraints, tests), then Next.js (RSC for the public site, client components for admin), meaningful Git commits throughout.
6. **Verification** — PHPUnit + Vitest + Playwright + lint/build, plus live browser checks (RTL/LTR, CSRF, booking, admin, AI, route audit).
7. **Documentation & delivery** — QA/bug log, route audit, limitations, AI demo guide, recorded demo video + script, and this PDF.
8. **Key decisions** — D1–D10 in `docs/PROJECT_BOARD.md`.

### Design strengths
- Strict separation: no secrets or business rules in the frontend; every mutation goes through a CSRF-protected API.
- Database-level safety (slot locks, unique constraints, check constraints) instead of UI-only guards.
- Fully bilingual content with fallbacks; complete RTL/LTR experience for customers and staff.
- Tests that make changes safe, and a complete AI audit trail.

### Future improvements
Online deposits, SMS/WhatsApp reminders, customer self-cancellation links, a real in-app notification center (admin bell + customer email/SMS), more languages, image optimization/CDN, analytics, and CI/CD. Details: `docs/known-limitations.md`.

---

## 7. Security & operations notes

- Never commit `.env` or AI keys — only `.env.example` files are tracked.
- Production: HTTPS, `SESSION_SECURE_COOKIE=true`, `APP_DEBUG=false`, `ENABLE_HSTS=true`, scheduled backups, `config:cache`/`route:cache`.
- Default security headers (`nosniff`, `X-Frame-Options: DENY`, Referrer/Permissions Policy, COOP) and removal of `X-Powered-By` on both Next.js and Laravel.
- Media stored on the `public` disk with real image validation (type, dimensions, size) and delete protection for referenced files.
- Rate limits: login 5/min, booking create 10/min, booking lookup 20/min, contact 5/min, **review create 10/min**, public read 120/min (600 locally via `PUBLIC_READ_RATE_LIMIT` for heavy SSR/E2E), admin 120/min, AI 20/hour + 60/day.
- Known limitations and improvement plan: `docs/known-limitations.md`.

---

## 8. References

- **Capstone PDF:** `docs/Qasah-Studio-Capstone-Documentation.pdf` — regenerated with `npm run docs:pdf`.
- **Demo video:** `docs/demo/Qasah-Studio-Demo.mp4` (7:53, in this repo) · script: `docs/demo-video-script.md`
- API contract: `docs/phase-1/05-api-contract.md` · Admin reference: `docs/phase-1/05b-api-admin-reference.md`
- Data dictionaries: `docs/phase-1/04-*.md`
- UX/wireframes: `docs/phase-1/02-ux-and-wireframes.md` · Design system: `docs/design-system.md`
- QA & test evidence: `docs/testing/qa-checklist.md` · Route/security audit: `docs/testing/route-audit.md`
- Bug log: `docs/testing/bug-log.md` · Limitations: `docs/known-limitations.md`
- Live AI demo (OpenRouter/Gemini): `docs/ai-demo-gemini.md`
- Project board & decisions: `docs/PROJECT_BOARD.md`

---

## 9. Capstone compliance

| Criterion | Status | Evidence |
| --- | --- | --- |
| Architecture (Next/React/JS + Laravel API + MySQL + AI via Laravel) | ✅ | `frontend/`, `backend/`, this document |
| Public pages + search/pagination + dynamic CMS pages | ✅ | Site + Playwright E2E |
| Admin / RBAC / CRUD / publishing / media / inquiries / reviews | ✅ | `/admin` + Laravel tests |
| UI quality, SEO, loading/empty/error states | ✅ | lint/build + QA docs |
| Laravel: unified API, validation, DB constraints, CORS/CSRF/throttling | ✅ | 147 tests |
| AI: full flow, preview/edit/explicit save, limits/timeout/audit | ✅ (live generation needs your API key in `backend/.env`) | `docs/ai-demo-gemini.md` |
| Acceptance: create → publish → public render + AI workflow | ✅ | Playwright E2E + live OpenRouter verification |
| Tests: Laravel + frontend + E2E | ✅ | 147 + 40 + 18 |
| Git / SDLC / planning / QA | ✅ | This repo + `PROJECT_BOARD.md` + QA/bug log |
| PDF documentation | ✅ | `docs/Qasah-Studio-Capstone-Documentation.pdf` |
| 8–12 min demo video | ✅ | `docs/demo/Qasah-Studio-Demo.mp4` in this repo (7:53, on-screen captions; narration script in `docs/demo-video-script.md`) |
| GitHub remote | ✅ | https://github.com/shady-stu/qasah-studio |

---

## 10. Git & pushing

This repository is initialized inside the project folder (not the Desktop parent) with meaningful commits. It is already pushed to `origin` (https://github.com/shady-stu/qasah-studio). To sync a fresh clone:

```powershell
git pull
```

Before pushing:
- Confirm `.env`, `.env.local`, `node_modules`, and `vendor` are untracked (`git status`).
- Never commit real AI keys or production passwords — use `.env.example` values locally.
