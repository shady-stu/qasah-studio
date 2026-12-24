/**
 * Live end-to-end AI verification: Next.js UI -> Laravel -> real provider.
 * Requires a real key in backend/.env (AI_PROVIDER + *_API_KEY).
 * Saves a screenshot proof to docs/demo/ai-live-proof.png. Never prints secrets.
 */
import { chromium } from "@playwright/test";
import { config as loadEnv } from "dotenv";
import path from "node:path";
import { fileURLToPath } from "node:url";

loadEnv({ path: fileURLToPath(new URL("../../backend/.env", import.meta.url)), quiet: true });

const email = process.env.DEMO_ADMIN_EMAIL || "admin@qasahstudio.ps";
const password = process.env.DEMO_ADMIN_PASSWORD;
if (!password) {
  console.error(JSON.stringify({ ok: false, error: "DEMO_ADMIN_PASSWORD missing in backend/.env" }));
  process.exit(1);
}

const shotPath = path.resolve(process.cwd(), "../docs/demo/ai-live-proof.png");
const browser = await chromium.launch({ headless: true });
const context = await browser.newContext({
  baseURL: "http://localhost:3000",
  viewport: { width: 1280, height: 720 },
  locale: "ar-PS",
});
const page = await context.newPage();
page.on("dialog", (d) => d.accept().catch(() => {}));

let apiResult = null;
page.on("response", async (res) => {
  if (res.url().includes("/api/v1/admin/ai/generate")) {
    try {
      const json = await res.json();
      apiResult = {
        status: res.status(),
        provider: json?.data?.provider ?? null,
        model: json?.data?.model ?? null,
        generationId: json?.data?.generation_id ?? null,
        variants: Array.isArray(json?.data?.variants) ? json.data.variants.length : null,
        message: json?.message ?? null,
        errorCode: json?.error?.code ?? null,
      };
    } catch {
      apiResult = { status: res.status(), parseError: true };
    }
  }
});

try {
  await page.goto("/admin/login", { waitUntil: "networkidle" });
  await page.getByTestId("login-email").fill(email);
  await page.getByTestId("login-password").fill(password);
  await page.getByTestId("login-submit").click();
  await page.waitForURL(/\/admin$/, { timeout: 60000 });

  await page.goto("/admin/ai", { waitUntil: "networkidle" });
  await page.getByLabel(/الموضوع/).fill("باقة العريس");
  await page.getByLabel(/كلمات مفتاحية/).fill("حلاقة, لحية, رام الله");
  await page.getByRole("button", { name: /توليد الاقتراح/ }).click();

  await page.waitForResponse(
    (r) => r.url().includes("/api/v1/admin/ai/generate"),
    { timeout: 90000 },
  );

  const summary = page.getByLabel(/الملخّص/);
  const filled = await summary
    .waitFor({ state: "visible", timeout: 30000 })
    .then(async () => (await summary.inputValue()).length)
    .catch(() => 0);

  await page.screenshot({ path: shotPath });

  console.log(JSON.stringify({
    ok: apiResult?.status === 200 && filled > 0,
    api: apiResult,
    summaryLength: filled,
    screenshot: shotPath,
  }, null, 2));
} catch (err) {
  await page.screenshot({ path: shotPath }).catch(() => {});
  console.log(JSON.stringify({
    ok: false,
    api: apiResult,
    error: String(err?.message || err).slice(0, 300),
    screenshot: shotPath,
  }, null, 2));
  process.exitCode = 1;
} finally {
  await browser.close();
}
