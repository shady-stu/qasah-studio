# Qasah Studio — Phase 1.3: System Architecture & Project Structure

> **Status:** Draft for approval. Target stack: **Laravel 12 (PHP 8.2+) + MySQL 8 / MariaDB 10.6+** for `backend/`; **Next.js (App Router, JavaScript) + React + Tailwind CSS** for `frontend/`. No application code exists yet.

---

## 1. Architectural Rules (Non-Negotiable)

1. **Laravel owns all business logic, validation, persistence, authentication, authorization, scheduling, media handling, and AI calls.**
2. **Next.js is presentation only.** It may format display values (price, dates, duration) and manage UI state, but it never calculates availability, prices, totals, permissions, or status transitions, and never talks to MySQL or an AI provider directly.
3. **All frontend data comes from `/api/v1/*` JSON endpoints** (public pages through server-side fetch; booking/contact/admin interactions through browser fetch).
4. **AI credentials, DB credentials, app keys, and demo passwords exist only in `backend/.env`** (or deployment secret storage). Frontend env holds only public URLs.
5. **Draft content is filtered in Laravel**, not hidden only by the UI.
6. **JavaScript only in Next.js** (`.js` / `.jsx`, App Router); no TypeScript files, to match the project requirement.

---

## 2. Container Architecture

```mermaid
flowchart LR
  subgraph People["People"]
    V["Visitor (mobile / desktop)"]
    S["Admin / Editor (desktop / mobile)"]
  end

  subgraph FE["frontend/ — Next.js App Router (JavaScript + Tailwind)"]
    PUB["Public Server Components\n(SSR, dynamic, metadata)"]
    ISL["Client islands\n(booking wizard, contact, filters, AI panel)"]
    ADM["/admin client app\n(AuthProvider + screens)"]
    APICLIENT["lib/api\n(serverApi, browserApi, authApi, adminApi)"]
  end

  subgraph BE["backend/ — Laravel 12 REST API"]
    ROUTES["routes/api.php → /api/v1"]
    MW["Middleware: auth:sanctum, active user, role, throttle"]
    CTRL["Thin Controllers + Form Requests + Policies"]
    RES["API Resources + ApiResponse envelope"]
    SVC["Domain Services\nScheduleResolver · BookingAvailabilityService · BookingService\nMediaService · AiContentAssistantService · SettingsService"]
    AIP["AI Provider adapters\nGemini / OpenAI / Fake (tests)"]
    JOBS["Logging & error handling\n(sanitized, request ID)"]
  end

  DB[("MySQL 8 / MariaDB 10.6+\nInnoDB, utf8mb4")]
  DISK[("Media storage\nstorage/app/public → /storage")]
  EXT["External AI Provider API\n(Gemini or OpenAI)"]

  V --> PUB --> APICLIENT
  V --> ISL --> APICLIENT
  S --> ADM --> APICLIENT
  APICLIENT -->|"HTTPS JSON /api/v1\nstateful admin: credentials + X-XSRF-TOKEN"| ROUTES
  ROUTES --> MW --> CTRL --> SVC
  CTRL --> RES
  SVC --> DB
  SVC --> DISK
  SVC --> AIP -->|"server-side HTTPS + API key"| EXT
  SVC --> JOBS
```

### Runtime Responsibilities

| Layer | Owns | Must never do |
|---|---|---|
| Next.js public server components | Routing, SEO metadata, localized rendering, layout, loading/error/404 pages, calling Laravel | Query DB, compute availability, hide drafts as the only protection |
| Next.js client components | Wizard step state, form input state, rendering API responses, CSRF cookie plumbing, optimistic UI only where safe | Calculate slots, trust client price/duration, call AI providers, hold secrets |
| Laravel API | Auth, RBAC, validation, slug generation, content scoping, booking math, slot locks, media checks, settings, AI, logging | Render public pages, contain frontend view logic |
| MySQL | Relational integrity, FKs, unique constraints, slot uniqueness, transactions | — |
| AI provider | Generate text suggestions from prompts built by Laravel | Persist or publish content directly |

---

## 3. Key Request Flows

### 3.1 Public Page Rendering (dynamic SSR)

1. Request hits Next.js route (e.g. `/services/skin-fade?lang` state from cookie).
2. Server component calls `serverApi.get('/services/skin-fade', { headers: { 'Accept-Language': locale } })` against `API_INTERNAL_URL` with `cache: 'no-store'`.
3. Laravel returns published data only; Next.js renders localized fields (Arabic fallback to English) and `generateMetadata` builds title/description.
4. Because public rendering is dynamic, publishing or unpublishing in the CMS is visible immediately with no cross-service cache invalidation. (Future optimization: tagged ISR + webhook revalidation.)

### 3.2 Admin Authentication — Sanctum SPA Cookies + CSRF

```mermaid
sequenceDiagram
  participant B as Browser (Next.js /admin)
  participant L as Laravel API
  B->>L: GET {API_ORIGIN}/sanctum/csrf-cookie (credentials: include)
  L-->>B: Set-Cookie: XSRF-TOKEN (JS-readable) + session cookie (HttpOnly, SameSite=Lax)
  B->>L: POST /api/v1/auth/login {email, password} + X-XSRF-TOKEN (URL-decoded cookie)
  L->>L: Validate, throttle, Auth::attempt, session regenerate
  L-->>B: 200 {user, role, permissions}
  B->>L: GET /api/v1/auth/me (cookies sent automatically)
  L-->>B: 200 current user
  B->>L: POST /api/v1/posts + X-XSRF-TOKEN
  L-->>B: 201 created post
  B->>L: POST /api/v1/auth/logout + X-XSRF-TOKEN
  L->>L: Invalidate session, regenerate CSRF
  L-->>B: 204
```

- `frontend` runs on `http://localhost:3000`, `backend` on `http://localhost:8000` in development. Both are same-site (`localhost`), so `SameSite=Lax` cookies are sent; CORS must allow credentials for the exact frontend origin.
- Production requires sibling origins (e.g. `https://qasahstudio.ps` + `https://api.qasahstudio.ps`) and `SESSION_DOMAIN=.qasahstudio.ps`.
- CSRF: `browserApi` reads the `XSRF-TOKEN` cookie, decodes it, and sends `X-XSRF-TOKEN` on every non-GET request. On `419`, it fetches `/sanctum/csrf-cookie` once, retries once, then surfaces a session-expired message.
- No token is ever stored in `localStorage` or `sessionStorage`.
- Admin screens are client-rendered under `app/admin` with an `AuthProvider` (calls `/auth/me`, shows loading splash, redirects on 401, clears state on logout). Authorization is always re-checked in Laravel Policies.

### 3.3 Booking Creation & Conflict Prevention

```mermaid
sequenceDiagram
  participant U as Booking UI
  participant C as BookingController
  participant BS as BookingService
  participant AS as BookingAvailabilityService
  participant DB as MySQL (InnoDB)
  U->>C: POST /api/v1/bookings {branch_id, service_id, barber_id|null, starts_at, customer...}
  C->>C: StoreBookingRequest validation + normalize phone + parse starts_at → UTC
  C->>BS: create(payload)
  BS->>DB: BEGIN TRANSACTION
  BS->>DB: load published bookable service, active branch, eligible active barber(s)
  BS->>AS: assertBookable(branch, service, barber, startsAt)
  AS->>DB: resolve period + branch hours + barber schedule/break + existing locks
  alt not bookable
    BS->>DB: ROLLBACK
    BS-->>C: SlotUnavailableException (422 SLOT_NOT_BOOKABLE)
    C-->>U: 422 structured error
  else bookable
    BS->>DB: INSERT booking (status=pending, snapshot price/duration/names)
    BS->>DB: INSERT booking_slots (one row per 5-minute block)
    Note over DB: UNIQUE(barber_id, slot_at) is the final authority
    alt slot insert succeeds
      BS->>DB: COMMIT
      BS-->>C: Booking
      C-->>U: 201 {reference, status: pending, ...}
    else duplicate key on booking_slots
      BS->>DB: ROLLBACK
      alt barber_id was null (First Available)
        BS->>BS: try next eligible barber once per remaining candidate
      else fixed barber
        BS-->>C: SlotUnavailableException (409 SLOT_UNAVAILABLE)
        C-->>U: 409 SLOT_UNAVAILABLE
      end
    end
  end
```

**Why 5-minute locks:** service durations are multiples of 5 (20, 25, 30, 35, 40, 50, 75, 120 minutes). Locking each 5-minute unit in `booking_slots` with a unique index prevents overlap for arbitrary start times and durations — something a unique `(barber_id, starts_at)` cannot do. Availability reads use the same units, so UI and write path agree.

**Cancellation** transitions status to `cancelled` and deletes that booking's `booking_slots` rows in one transaction. Pending, confirmed, and completed bookings keep their rows. Creation and cancellation never rely on a "check then insert" without the unique constraint.

### 3.4 AI Content & SEO Assistant

```mermaid
sequenceDiagram
  participant E as Editor (Next.js AI panel)
  participant API as Laravel /api/v1/admin/ai/generate
  participant S as AiContentAssistantService
  participant P as AiProviderInterface (Gemini/OpenAI)
  participant DB as ai_generations
  E->>API: POST {feature, content_type, subject, branch_id, tone, audience, keywords, locale, length, existing_text?}
  API->>API: auth:sanctum + role:admin,editor + throttle:ai + GenerateAiContentRequest
  API->>S: generate(user, input)
  S->>S: enforce per-user hourly + daily limits
  S->>P: generateStructured(prompt, schema, timeout)
  alt provider success + valid schema
    P-->>S: {variants: [...]}
    S->>DB: record success (tokens, latency, input snapshot)
    S-->>API: AiGenerationResult
    API-->>E: 200 {generation_id, variants: [...], usage}
    E->>E: Editable preview → editor edits → "Insert into form"
    E->>API: Normal POST/PATCH /admin/posts (after explicit Save Draft / Publish click)
  else timeout / upstream error / invalid JSON
    P-->>S: exception
    S->>DB: record failure (error_code, latency — no secrets)
    S-->>API: AiGenerationException
    API-->>E: 503 AI_GENERATION_FAILED {retry_after?}
  end
```

- Provider is selected by `AI_PROVIDER` via a Laravel service provider binding `AiProviderInterface` to `GeminiProvider` or `OpenAiProvider`; tests bind `FakeAiProvider`.
- `PromptBuilder` creates a system instruction plus a structured JSON-only user brief. Inputs are length-limited and delimited; the model has no tools, no DB access, and no ability to call CMS endpoints.
- `AiResponseValidator` enforces JSON shape, length caps, allowed keys, and string types before returning; invalid output counts as an upstream failure.
- `AiContentAssistantService` persists nothing to `posts`, `services`, or `pages`. Persistence only happens through normal CMS endpoints when a human submits the form.

### 3.5 Media Upload & Protected Deletion

1. `POST /api/v1/admin/media` (multipart) → `StoreMediaRequest` validates `file` (image, mimes jpg/jpeg/png/webp, max 5120 KB, dimensions ≤ 4096, no SVG) → `MediaService::store()` re-encodes image (strips EXIF, normalizes orientation, limits dimensions), saves randomized filename under `media/YYYY/MM/` on the media disk, creates `media` row.
2. `MediaService::delete(Media $media)` runs a usage inspection across:
   - direct FKs: `pages.featured_media_id`, `posts.featured_media_id`, `services.featured_media_id`, `barbers.photo_media_id`, `branches.photo_media_id` (including soft-deleted rows where applicable);
   - `media_attachments` (service galleries, other collections);
   - `site_settings` JSON values for hero/logo media IDs.
3. If used → `409 MEDIA_IN_USE` with usage list; no deletion. If unused → delete DB row and stored file, return `204`. DB FK `RESTRICT` rules are the second line of defense.

---

## 4. Backend Design (Laravel)

### 4.1 Layers & Class Responsibilities

| Layer | Location | Responsibility |
|---|---|---|
| Routes | `routes/api.php` | Map `/api/v1` public, auth, and admin endpoints; attach middleware and throttle names only. |
| Middleware | `app/Http/Middleware` | `EnsureUserIsActive`; role checks use Laravel `can:` / custom `EnsureRole` where clearer. Sanctum `EnsureFrontendRequestsAreStateful` handles SPA sessions. |
| Form Requests | `app/Http/Requests/{Auth,Public,Admin,Ai}` | Validation, normalization hooks (`prepareForValidation`), custom messages (ar/en), `authorize()` when needed. |
| Controllers | `app/Http/Controllers/Api/V1/{Public,Admin}` | Thin orchestration: authorize, call service/model query, return Resource or `ApiResponse`. No business logic, no raw SQL. |
| Policies | `app/Policies` | Model-level RBAC (view/update/delete/publish). Admin vs Editor matrix encoded once. |
| Services | `app/Services` | Reusable business logic (see below). |
| Models | `app/Models` | Eloquent relationships, casts, scopes (`published()`, `active()`), helper `isPublished()`. No business workflows. |
| API Resources | `app/Http/Resources` | Stable JSON representation, dates ISO-8601, localized field pass-through, whenLoaded relations. |
| Support | `app/Support` | `ApiResponse` envelope helper, `PhoneNumber` normalizer/validator, `BookingReferenceGenerator`, `MediaUrl` helper. |
| Enums | `app/Enums` | PHP backed enums for roles, statuses, service types, AI features, navigation locations. |

**Service catalogue**

| Service | Key methods | Notes |
|---|---|---|
| `ScheduleResolver` | `resolvePeriod(CarbonImmutable $businessDate): SchedulePeriod`, `branchHours(Branch, $date): ?DayHours`, `barberShift(Barber, $date): ?Shift` | Implements default fallback, priority, overnight shifts, and branch-hours inheritance for barbers. |
| `BookingAvailabilityService` | `availableSlots(Branch, Service, CarbonImmutable $date, ?Barber $barber): array`, `assertBookable(...): Barber` | Pure computation + read queries; returns slot DTOs; used by both public availability and `BookingService`. |
| `BookingService` | `create(array $data, string $source = 'web', ?User $actor = null): Booking`, `transition(Booking, BookingStatus, ?string $note, User $actor): Booking`, `cancel(Booking, ...)`, `createWalkIn(...)` | Owns transactions, snapshots, reference generation, slot rows, status rules, lock release. |
| `MediaService` | `store(UploadedFile, array $meta, User $actor): Media`, `updateMeta(Media, array)`, `delete(Media): void`, `usage(Media): array` | Re-encoding, naming, reference inspection. |
| `AiContentAssistantService` | `generate(User $actor, array $input): AiGenerationResult` | Limits, prompt building, provider call, validation, usage logging. |
| `SettingsService` | `publicSettings(): array`, `adminSettings(): array`, `updateGroup(string $group, array $values, User $actor): array` | Allowlisted keys per group, validation, media reference validation, cache-free simplicity. |

**AI adapters (`app/Services/Ai`)**
- `AiProviderInterface::generate( AiPrompt $prompt): AiRawResponse`
- `GeminiProvider` — Google Generative Language REST API via Laravel `Http` client.
- `OpenAiProvider` — OpenAI Responses/Chat Completions API via Laravel `Http` client (`response_format` JSON).
- `FakeAiProvider` — deterministic fixtures for tests; bound in `tests/TestCase` / specific tests; never selectable in production config.
- `PromptBuilder`, `AiResponseValidator`, `AiGenerationException` (carries safe code/HTTP status/retry hint).

### 4.2 Availability Algorithm (authoritative sketch)

```
Input: branch, published bookable service, optional barber, businessDate (Asia/Hebron), now

1. If businessDate < today or > today + max_advance_days → no slots (reason: out_of_window).
2. period = ScheduleResolver.resolvePeriod(businessDate)
3. branchDay = resolved branch hours for (branch, period, weekday(businessDate)), falling back to default period hours
   If none or closed → no slots (reason: branch_closed).
4. shiftWindow = [businessDate + opens_at, (businessDate + closes_at + (spans_next_day ? 1 day : 0))]
   Candidate start step = branch.slot_interval_minutes (from opening).
5. eligibleBarbers = barber ? [barber if active, branch matches, offers service] : active barbers at branch offering service (sorted by sort_order, id)
6. For each eligible barber:
     shift = barber schedule row for (barber, period, weekday) if exists (may be day off) else inherit resolved branchDay
     window = intersection(shift, branchDay)
     remove break interval(s)
     candidate starts = window.start + k * slot_interval_minutes where candidate + service.duration <= window coverage
     earliestStart = max(now + min_notice_minutes, ...)
     for each candidate:
        block = [candidate, candidate + duration) expressed in 5-min units
        if block fits within continuous shift segment (accounting for break)
           and no booking_slots row exists for (barber, any unit in block)
           and candidate >= earliestStart:
              add slot for barber
7. Merge across barbers by identical start timestamp:
     slots[] = { starts_at (UTC ISO), starts_at_local, time_label, ends_at_local, barber_ids[], first_available_barber_id }
8. Sort ascending; return metadata (business_date, timezone, is_closed, reason, etc.)
```

**DST note:** `Asia/Hebron` observes DST. All arithmetic on local wall-clock schedule times is converted to UTC instants using the timezone library (`CarbonImmutable::createFromFormat(..., 'Asia/Hebron')`), then locks/comparisons use UTC datetime columns. Tests cover a DST transition date and an overnight Ramadan schedule.

### 4.3 Error Handling & Envelope

- `bootstrap/app.php` renders JSON for `/api/*` always: `ValidationException` → 422 `VALIDATION_ERROR` with `errors`; `AuthenticationException` → 401 `UNAUTHENTICATED`; `AuthorizationException` → 403 `FORBIDDEN`; `ModelNotFoundException`/route binding → 404 `NOT_FOUND`; `ThrottleRequestsException` → 429 `RATE_LIMITED`; custom domain exceptions map to 409/422/503.
- Unexpected 500s return generic `SERVER_ERROR` with request ID; details only in sanitized logs.
- `ApiResponse` helpers: `ok($data, $message = null)`, `created($data, $message)`, `noContent()`, `error($message, $code, $status, $errors = [])`. Resources are returned inside `data`.
- `ForceJsonResponse`-style `Accept: application/json` handling plus Laravel exception rendering for API routes.

### 4.4 Backend Folder Structure

```
backend/
├─ app/
│  ├─ Enums/
│  │  ├─ UserRole.php
│  │  ├─ ContentStatus.php
│  │  ├─ ServiceType.php
│  │  ├─ BookingStatus.php
│  │  ├─ BookingSource.php
│  │  ├─ InquiryStatus.php
│  │  ├─ NavigationLocation.php
│  │  └─ AiFeature.php
│  ├─ Exceptions/
│  │  ├─ SlotUnavailableException.php
│  │  ├─ InvalidStatusTransitionException.php
│  │  ├─ MediaInUseException.php
│  │  └─ AiGenerationException.php
│  ├─ Http/
│  │  ├─ Controllers/Api/V1/
│  │  │  ├─ AuthController.php
│  │  │  ├─ Public/
│  │  │  │  ├─ SiteController.php
│  │  │  │  ├─ HomeController.php
│  │  │  │  ├─ PageController.php
│  │  │  │  ├─ CategoryController.php
│  │  │  │  ├─ ServiceController.php
│  │  │  │  ├─ PostController.php
│  │  │  │  ├─ BranchController.php
│  │  │  │  ├─ BarberController.php
│  │  │  │  ├─ AvailabilityController.php
│  │  │  │  ├─ BookingController.php
│  │  │  │  └─ ContactInquiryController.php
│  │  │  └─ Admin/
│  │  │     ├─ DashboardController.php
│  │  │     ├─ PageController.php
│  │  │     ├─ PostController.php
│  │  │     ├─ ServiceController.php
│  │  │     ├─ CategoryController.php
│  │  │     ├─ MediaController.php
│  │  │     ├─ BranchController.php
│  │  │     ├─ BarberController.php
│  │  │     ├─ SchedulePeriodController.php
│  │  │     ├─ WorkingHoursController.php
│  │  │     ├─ BookingController.php
│  │  │     ├─ InquiryController.php
│  │  │     ├─ NavigationItemController.php
│  │  │     ├─ SettingController.php
│  │  │     ├─ UserController.php
│  │  │     └─ AiController.php
│  │  ├─ Middleware/EnsureUserIsActive.php
│  │  ├─ Requests/
│  │  │  ├─ Auth/LoginRequest.php
│  │  │  ├─ Public/StoreBookingRequest.php, StoreInquiryRequest.php, AvailabilityRequest.php
│  │  │  ├─ Admin/StorePostRequest.php, UpdatePostRequest.php, StoreServiceRequest.php, UpdateServiceRequest.php,
│  │  │  │        StorePageRequest.php, UpdatePageRequest.php, StoreMediaRequest.php, StoreBranchRequest.php, ...
│  │  │  │        StoreSchedulePeriodRequest.php, UpdateBranchHoursRequest.php, UpdateBarberScheduleRequest.php,
│  │  │  │        UpdateBookingStatusRequest.php, StoreWalkInBookingRequest.php, UpdateInquiryRequest.php,
│  │  │  │        StoreUserRequest.php, UpdateUserRequest.php, UpdateSettingsRequest.php
│  │  │  └─ Ai/GenerateAiContentRequest.php
│  │  └─ Resources/
│  │     ├─ UserResource.php, MediaResource.php, CategoryResource.php, PageResource.php, PostResource.php,
│  │     │   ServiceResource.php, BranchResource.php, BarberResource.php, SchedulePeriodResource.php,
│  │     │   BookingResource.php, BookingCollection.php, InquiryResource.php, NavigationItemResource.php,
│  │     │   PublicSettingResource.php, AiGenerationResource.php
│  ├─ Models/
│  │  ├─ User.php, Page.php, Post.php, Category.php, Service.php, Media.php, MediaAttachment.php,
│  │  ├─ Branch.php, Barber.php, SchedulePeriod.php, BranchHour.php, BarberSchedule.php,
│  │  ├─ Booking.php, BookingSlot.php, ContactInquiry.php, NavigationItem.php, SiteSetting.php, AiGeneration.php
│  ├─ Policies/ (PagePolicy, PostPolicy, ServicePolicy, CategoryPolicy, MediaPolicy, BookingPolicy,
│  │            InquiryPolicy, BranchPolicy, BarberPolicy, SchedulePeriodPolicy, NavigationItemPolicy,
│  │            SettingPolicy, UserPolicy, AiPolicy)
│  ├─ Providers/AppServiceProvider.php, AiServiceProvider.php
│  ├─ Services/
│  │  ├─ Ai/{AiProviderInterface.php, GeminiProvider.php, OpenAiProvider.php, FakeAiProvider.php,
│  │  │      PromptBuilder.php, AiResponseValidator.php}
│  │  ├─ Booking/{BookingAvailabilityService.php, BookingService.php, SlotWindow.php}
│  │  ├─ Schedule/ScheduleResolver.php
│  │  ├─ Media/MediaService.php
│  │  ├─ Settings/SettingsService.php
│  │  └─ AiContentAssistantService.php
│  └─ Support/{ApiResponse.php, PhoneNumber.php, BookingReferenceGenerator.php, MediaUrl.php, Slug.php}
├─ bootstrap/app.php, providers.php
├─ config/{app.php, auth.php, cors.php, database.php, filesystems.php, sanctum.php, session.php, qasah.php, ai.php}
├─ database/
│  ├─ migrations/ (one migration per logical table, FKs ordered)
│  ├─ seeders/{DatabaseSeeder, UserSeeder, SettingSeeder, NavigationSeeder, CategorySeeder,
│  │            BranchSeeder, BarberSeeder, ServiceSeeder, ScheduleSeeder, PostSeeder, PageSeeder}
│  └─ factories/{UserFactory, PostFactory, ServiceFactory, CategoryFactory, BranchFactory, BarberFactory,
│                BookingFactory, ContactInquiryFactory, MediaFactory, SchedulePeriodFactory}
├─ routes/{api.php, web.php, console.php}
├─ storage/app/public/media/ (gitignored runtime uploads; .gitignore kept)
├─ tests/
│  ├─ Feature/{Auth, Rbac, Cms, Booking, Media, Contact, Settings, Ai}/*Test.php
│  ├─ Unit/{ScheduleResolverTest, PhoneNumberTest, BookingReferenceGeneratorTest, AiResponseValidatorTest}.php
│  └─ Fixtures/ai/*.json
├─ .env.example
├─ composer.json
├─ phpunit.xml
└─ artisan
```

**Conventions:** PSR-12 + Laravel Pint, `declare(strict_types=1);` optional and consistent, typed properties/return types on services, no unused dependencies, seeders idempotent (`updateOrCreate` / `firstOrCreate`), factories for tests.

---

## 5. Frontend Design (Next.js)

### 5.1 Rendering Strategy

| Route group | Rendering | Data access | Why |
|---|---|---|---|
| Public pages (`(public)/*`) | Server Components, dynamic (`no-store`) | `serverApi` to Laravel `API_INTERNAL_URL` | Always fresh published content; SEO metadata server-rendered; no draft leakage. |
| Booking wizard, filters, contact, language toggle | Client islands inside server pages | `browserApi` / server action for locale cookie | Interactivity without giving up SSR shell/SEO. |
| `/admin/*` | Client-rendered app shell with route groups | `browserApi` + `authApi` with credentials + CSRF | Private, interactive dashboards; auth state lives in Laravel session. |
| Sitemap/robots | Server route handlers | Laravel `/sitemap-data` or public lists | SEO essentials. |

- Root `app/layout.js` reads `qs_locale` cookie (default `ar`), sets `<html lang dir>`, loads fonts, wraps `ToastProvider`.
- Language toggle calls a server action `setLocale(locale)` (validates `ar|en`, sets cookie, `revalidatePath('/', 'layout')`), then refreshes; it is a UI preference only, not business logic.
- Public pages call `notFound()` when Laravel returns 404.

### 5.2 Centralized API Client Layer (`src/lib/api/`)

```
src/lib/api/
├─ config.js          API origin/base URL resolution, public vs internal
├─ client.js          createApiClient({ baseUrl, mode: 'server' | 'browser' })
│                     - JSON parsing, ApiError normalization, timeout via AbortController
│                     - server mode: cache: 'no-store', internal URL
│                     - browser mode: credentials: 'include', attaches X-XSRF-TOKEN on mutations
├─ auth.js            getCsrfCookie(), login(), logout(), me(), retry-once-on-419 logic
└─ endpoints/
   ├─ public.js       site, home, pages, services, service, categories, posts, post, branches, barbers
   ├─ bookings.js     availability(params), createBooking(payload), getBooking(reference)
   ├─ inquiries.js    submitInquiry(payload)
   └─ admin/          dashboard.js, pages.js, posts.js, services.js, categories.js, media.js,
                      branches.js, barbers.js, schedule.js, bookings.js, inquiries.js,
                      navigation.js, settings.js, users.js, ai.js
```

`ApiError` shape: `{ status, code, message, errors, requestId, retryAfter? }`. Components never parse raw fetch responses; they receive data or `ApiError`. Form error mapping reads `errors[field][0]` and displays localized messages from Laravel.

### 5.3 Localization & Formatting

- `src/lib/i18n/index.js`: `getLocale()`, `pickLocalized(entity, field, locale)` (locale field → Arabic fallback → English fallback), `formatPrice(amount, locale)` → `٤٠ ₪`-independent consistent `40 ₪` (Latin digits), `formatDuration(minutes)`, `formatDateTime(iso, locale)`.
- `src/lib/i18n/dictionaries/{ar,en}.js`: UI labels, validation fallback messages, empty/error states, accessibility labels. Content comes from API; dictionaries hold interface chrome only.
- All layout uses CSS logical properties (`ms-*`, `me-*`, `ps-*`, `pe-*`, `start-*`, `end-*`, `text-start`) so RTL default and LTR toggle share components.

### 5.4 Frontend Folder Structure

```
frontend/
├─ src/
│  ├─ app/
│  │  ├─ layout.js                      Root: html lang/dir, fonts, providers, metadata defaults
│  │  ├─ globals.css                    Tailwind v4 @theme tokens, base styles, focus/reduced-motion
│  │  ├─ not-found.js                   Public custom 404
│  │  ├─ error.js                       Global error boundary (client)
│  │  ├─ robots.js
│  │  ├─ sitemap.js
│  │  ├─ actions/locale.js              Server action: set qs_locale cookie
│  │  ├─ (public)/
│  │  │  ├─ layout.js                   Header/Footer from /site, skip link, mobile nav
│  │  │  ├─ page.js                     Home
│  │  │  ├─ loading.js                  Home skeleton
│  │  │  ├─ about/page.js
│  │  │  ├─ services/page.js            Listing (server) + ServicesExplorer client island
│  │  │  ├─ services/[slug]/page.js     Detail + generateMetadata
│  │  │  ├─ book/page.js                Booking wizard client island
│  │  │  ├─ book/[reference]/page.js    Confirmation / lookup
│  │  │  ├─ blog/page.js
│  │  │  ├─ blog/[slug]/page.js
│  │  │  ├─ contact/page.js
│  │  │  ├─ privacy/page.js
│  │  │  └─ terms/page.js
│  │  └─ admin/
│  │     ├─ layout.js                   Admin metadata (noindex), AuthProvider
│  │     ├─ login/page.js
│  │     └─ (dashboard)/
│  │        ├─ layout.js                AdminShell (sidebar/topbar, auth guard)
│  │        ├─ page.js                  Dashboard
│  │        ├─ pages/{page.js,new/page.js,[id]/page.js}
│  │        ├─ posts/{page.js,new/page.js,[id]/page.js}
│  │        ├─ services/{page.js,new/page.js,[id]/page.js}
│  │        ├─ categories/page.js
│  │        ├─ media/page.js
│  │        ├─ bookings/{page.js,[id]/page.js}
│  │        ├─ inquiries/{page.js,[id]/page.js}
│  │        ├─ branches/page.js
│  │        ├─ barbers/page.js
│  │        ├─ schedule/page.js
│  │        ├─ navigation/page.js
│  │        ├─ settings/page.js
│  │        ├─ users/page.js
│  │        └─ ai-usage/page.js
│  ├─ components/
│  │  ├─ ui/            Button, IconButton, Input, Textarea, Select, Checkbox, FormField, Badge, StatusChip,
│  │  │                 Dialog, Sheet, Tabs, Pagination, Skeleton, EmptyState, ErrorState, Spinner, Toast, MarkdownContent
│  │  ├─ layout/        PublicHeader, MobileNav, Footer, LanguageToggle, SkipLink, AdminShell, AdminSidebar, AdminTopbar
│  │  ├─ public/        Hero, ServiceCard, ServiceGrid, ServiceFilters, BarberCard, PackageFeature, PostCard,
│  │  │                 CategoryChips, BranchCard, HoursTable, CtaBand, RelatedServices
│  │  ├─ booking/       BookingWizard, BookingDocket, StepBranch, StepService, StepBarber, StepDateTime,
│  │  │                 StepDetails, StepConfirm, StepIndicator, DateStrip, SlotGrid, ConfirmationView, BookingLookup
│  │  ├─ forms/         ContactForm, FieldError, FormAlert
│  │  └─ admin/         DataTable, FilterBar, KpiCard, PublishBox, SlugField, SeoFields, MarkdownEditor,
│  │                    MediaPicker, MediaGrid, UploadDropzone, AiAssistantPanel, AiSuggestionPreview,
│  │                    ConfirmDialog, WeeklyHoursEditor, BarberScheduleEditor, BookingStatusActions, StatusBadge
│  ├─ providers/        AuthProvider.js, ToastProvider.js, ConfirmProvider.js
│  ├─ hooks/            useApiResource.js, useDebouncedValue.js, useMediaQuery.js, useUnsavedChanges.js
│  ├─ lib/
│  │  ├─ api/           (see 5.2)
│  │  ├─ i18n/          index.js, dictionaries/ar.js, dictionaries/en.js
│  │  ├─ format.js, validation.js (UX-only field helpers), constants.js, utils.js
│  └─ styles/           (optional component-level CSS modules only where Tailwind is awkward)
├─ public/
│  ├─ images/seed/      locally generated/owned seed imagery with provenance README
│  ├─ icons/            favicon, logo fallback
│  └─ favicon.ico
├─ tests/
│  ├─ unit/             components + formatters (Vitest + RTL)
│  └─ e2e/              Playwright: auth-cms-publish.spec.js, booking-flow.spec.js, booking-conflict.spec.js
├─ .env.example
├─ jsconfig.json        "@/*" → "./src/*"
├─ next.config.mjs      images config, security headers, typed-less strict lint
├─ eslint.config.mjs
├─ postcss.config.mjs
├─ vitest.config.mjs + vitest.setup.js
├─ playwright.config.js
└─ package.json
```

**Dependencies (expected):** `next`, `react`, `react-dom`, `tailwindcss`, `@tailwindcss/postcss`, `react-markdown`, `remark-gfm`, `clsx`, `tailwind-merge`, icons via `lucide-react` (or inline SVG set). Dev: `eslint`, `eslint-config-next`, `vitest`, `@testing-library/react`, `@testing-library/user-event`, `@testing-library/jest-dom`, `jsdom`, `@playwright/test`. No unused UI kits, no state library unless needed, no duplicate fetch libraries.

### 5.5 Frontend Environment Variables (`frontend/.env.example`)

```dotenv
NEXT_PUBLIC_SITE_URL=http://localhost:3000
NEXT_PUBLIC_API_ORIGIN=http://localhost:8000
NEXT_PUBLIC_API_BASE_PATH=/api/v1
API_INTERNAL_URL=http://localhost:8000/api/v1
```

No AI keys, no database credentials, no admin session secrets.

---

## 6. Configuration Contract (`backend/.env.example`)

```dotenv
APP_NAME="Qasah Studio API"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000
APP_TIMEZONE=UTC
BUSINESS_TIMEZONE=Asia/Hebron
FRONTEND_URL=http://localhost:3000
CORS_ALLOWED_ORIGINS=http://localhost:3000
LOG_CHANNEL=stack
LOG_LEVEL=debug

# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=qasah_studio
DB_USERNAME=root
DB_PASSWORD=

# Sanctum SPA session authentication
SESSION_DRIVER=database
SESSION_LIFETIME=480
SESSION_ENCRYPT=false
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=false
SESSION_SAME_SITE=lax
SANCTUM_STATEFUL_DOMAINS=localhost:3000,localhost

# Media
FILESYSTEM_DISK=public
MEDIA_DISK=public
MEDIA_MAX_KB=5120
MEDIA_MAX_DIMENSION=4096

# AI assistant (server-side only)
AI_PROVIDER=gemini
AI_API_KEY=
AI_MODEL=
AI_TIMEOUT_SECONDS=25
AI_RATE_LIMIT_PER_HOUR=20
AI_DAILY_LIMIT_PER_USER=60
AI_MAX_OUTPUT_TOKENS=2000
OPENAI_BASE_URL=https://api.openai.com/v1
GEMINI_BASE_URL=https://generativelanguage.googleapis.com/v1beta

# Local demo seeding only (leave blank to skip demo users)
DEMO_ADMIN_EMAIL=admin@qasahstudio.ps
DEMO_ADMIN_PASSWORD=
DEMO_EDITOR_EMAIL=editor@qasahstudio.ps
DEMO_EDITOR_PASSWORD=

# Booking defaults (editable later in CMS settings)
BOOKING_MIN_NOTICE_MINUTES=60
BOOKING_MAX_ADVANCE_DAYS=30
BOOKING_CANCELLATION_HOURS=2
```

- `.env.example` contains **placeholders only**; the real `.env` is gitignored.
- `UserSeeder` skips (with a clear console warning) when demo passwords are blank; README explains setting local demo passwords in `backend/.env`.
- In production: `APP_DEBUG=false`, HTTPS-only secure cookies, `SESSION_DOMAIN=.yourdomain`, explicit `CORS_ALLOWED_ORIGINS`, real AI key, and `php artisan config:cache`.

---

## 7. Security Architecture Summary

| Threat | Control |
|---|---|
| Broken access control | Sanctum auth on all admin routes; Policies per model; `role` middleware; inactive-user middleware; tests per role/route. |
| CSRF | Stateful Sanctum SPA middleware + `X-XSRF-TOKEN` header for all browser mutations; SameSite=Lax cookies; 419 refresh-once handling. |
| CORS | `config/cors.php` allowlists `FRONTEND_URL` only, `supports_credentials=true`, required headers/methods; no `*` with credentials. |
| XSS | React auto-escaping; content stored/rendered as Markdown without raw HTML (`react-markdown` default disallows HTML); no `dangerouslySetInnerHTML`; SEO fields plain text; JSON responses only. |
| SQL injection | Eloquent/query builder bindings; sort/filter params mapped through allowlists; no raw interpolated SQL. |
| Mass assignment | `$fillable`/`$guarded` + validated FormRequest arrays; never `$request->all()` into models. |
| Unsafe uploads | Image-only MIME + extension + size + dimension validation, server-side re-encode, randomized storage names, SVG disallowed, PHP execution disabled in storage, public disk served as static files. |
| Media broken references | Service-level usage inspection + FK `RESTRICT`; deletion returns 409 with usages. |
| Enumeration / spam | Throttled login, booking, lookup, contact, and AI endpoints; honeypot; generic login errors; masked booking lookup. |
| PII leakage | Public endpoints whitelist fields; inquiries never public; logs redact phone/email/names/notes; booking references high entropy; admin-only exports none in v1. |
| Secret exposure | All secrets backend `.env`; frontend env only URLs; `.gitignore` for `.env*` except examples; no keys in source/logs/error bodies. |
| AI misuse / upstream failure | Auth + role + per-user rate & daily limits; timeouts; output schema validation; safe 503 errors; no tools or auto-write; human approval required. |
| Brute force / DoS | Named Laravel rate limiters (login 5/min, booking create 10/min, lookup 20/min, contact 5/min, public read 120/min, AI hourly + daily); large payload limits. |
| Transport / headers | HTTPS in production, HSTS, `X-Content-Type-Options`, `Referrer-Policy`, `X-Frame-Options`/`frame-ancestors`, `Permissions-Policy`, and CSP configured in Next.js/Laravel. |
| Dependency risk | Composer + npm lockfiles committed; `composer audit` and `npm audit` before delivery. |

**Rate limit configuration:** named limiters registered in `AppServiceProvider` / `bootstrap/app.php`, driven by config values where practical; responses use the standard 429 envelope with `Retry-After`.

---

## 8. Logging, Errors & Operations

- **Request IDs:** Laravel middleware assigns/propagates `X-Request-Id`; included in error envelopes and logs.
- **Sanitized logging:** dedicated context whitelist; do not log request bodies for auth, bookings, inquiries, or AI. Log booking conflicts (`reference`, `barber_id`, slot time — no customer phone), media deletion blocks (`media_id`, usage types), AI failures (`provider`, `error_code`, `latency_ms`, user id).
- **Log channels:** `stack`/daily files in local; production can use stderr or a configured channel. No external monitoring dependency.
- **Health endpoint:** `GET /up` (Laravel health) plus optionally `GET /api/v1/health` for deployment checks (no sensitive info).
- **Queues:** none required in v1; all requests synchronous with tight timeouts. Confirmation WhatsApp/SMS remains a manual/link-based flow.
- **Storage:** media on Laravel `public` disk with `php artisan storage:link` locally; swap to S3-compatible disk in production via `MEDIA_DISK` without code changes.

---

## 9. Implementation Order (Handoff to Phase 2+)

1. Scaffold both apps, `.env.example` files, gitignore, base configs, initial commit.
2. Migrations → models/enums → factories/seeders (`migrate:fresh --seed` green).
3. Auth + RBAC + media + settings/navigation + content CRUD + tests.
4. Schedules + booking availability/service + concurrency tests + contact.
5. AI adapter/service + mocked tests + admin endpoint.
6. Next.js design system + public pages + booking flow.
7. Admin UI + AI panel + management screens.
8. E2E, accessibility/responsive QA, security pass, documentation, PDF/DOCX package.

*End of Phase 1.3 — proceed to `04-data-model.md`.*
