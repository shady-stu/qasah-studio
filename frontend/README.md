# Qasah Studio — Next.js Frontend

Public bilingual site (Arabic-first) and the `/admin` CMS client. Consumes the Laravel API only.

```powershell
npm install
Copy-Item .env.example .env.local
npm run dev        # http://localhost:3000
```

Environment:
- `NEXT_PUBLIC_API_URL=http://localhost:8000`
- `API_BASE_URL=http://127.0.0.1:8000/api/v1`
- `NEXT_PUBLIC_SITE_URL=http://localhost:3000`

Quality:
```powershell
npm run lint
npm test               # Vitest + React Testing Library (19 tests)
npm run test:e2e       # Playwright (requires seeded backend + DEMO_ADMIN_PASSWORD)
npm run build
npm run docs:pdf       # regenerates docs/Qasah-Studio-Capstone-Documentation.pdf
```

Full setup, architecture, AI workflow, QA evidence, and limitations: see the repository root `README.md`.
