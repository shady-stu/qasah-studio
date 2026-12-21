# Qasah Studio — Laravel API

Backend only: Laravel 12 REST API (`/api/v1`), Sanctum cookie auth, MySQL, and the AI content assistant.

- Full setup, demo accounts, architecture, and acceptance evidence: see the repository root `README.md`.
- API contract: `docs/phase-1/05-api-contract.md` and `docs/phase-1/05b-api-admin-reference.md`.
- Tests: `php artisan test` (uses `qasah_studio_test`).
- Environment: copy `.env.example` to `.env`; never commit `.env` or AI keys.
- AI: `AI_PROVIDER=fake` for offline/tests; `gemini` or `openai` with `AI_API_KEY` for a real demo (`docs/ai-demo-gemini.md`).

The web root (`/`) returns a small JSON descriptor; the product UI lives in `../frontend`.
