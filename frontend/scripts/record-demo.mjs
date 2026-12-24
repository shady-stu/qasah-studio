/**
 * Records a narrated-caption screen tour of the live Qasah Studio site
 * (Playwright video). Target ~8 minutes at full speed.
 *
 *   node scripts/record-demo.mjs            full recording (~8 min)
 *   DEMO_SPEED=0.08 node scripts/record-demo.mjs   smoke test (~40 s)
 */
import { chromium } from "@playwright/test";
import { config as loadEnv } from "dotenv";
import fs from "node:fs";
import path from "node:path";
import { fileURLToPath } from "node:url";

loadEnv({ path: fileURLToPath(new URL("../../backend/.env", import.meta.url)), quiet: true });

const SPEED = Number(process.env.DEMO_SPEED || 1);
const BASE = process.env.DEMO_BASE_URL || "http://localhost:3000";
const outDir = path.resolve(process.cwd(), "../docs/demo/raw");
fs.mkdirSync(outDir, { recursive: true });

const startedAt = Date.now();
const elapsed = () => Math.round((Date.now() - startedAt) / 1000);
const log = (...args) => console.log(`[${elapsed()}s]`, ...args);
const wait = (ms) => new Promise((r) => setTimeout(r, ms * SPEED));
const slug = `e2e-demo-video-${Date.now()}`;

const browser = await chromium.launch({ headless: true });
const context = await browser.newContext({
  recordVideo: { dir: outDir, size: { width: 1280, height: 720 } },
  viewport: { width: 1280, height: 720 },
  locale: "ar-PS",
});
const page = await context.newPage();
page.on("dialog", (d) => d.accept().catch(() => {}));

async function caption(text) {
  await page
    .evaluate((t) => {
      let el = document.getElementById("demo-caption");
      if (!el) {
        el = document.createElement("div");
        el.id = "demo-caption";
        el.setAttribute("dir", "rtl");
        el.style.cssText =
          "position:fixed;right:50%;transform:translateX(50%);bottom:18px;z-index:2147483647;background:rgba(11,33,24,.92);color:#f6f1e6;font:600 17px 'Segoe UI',Tahoma,sans-serif;padding:10px 22px;border-radius:999px;border:1px solid rgba(255,255,255,.25);box-shadow:0 10px 30px rgba(0,0,0,.35);text-align:center;max-width:88vw;pointer-events:none;";
        document.body.appendChild(el);
      }
      el.textContent = t;
    }, text)
    .catch(() => {});
}

async function slowScroll(maxSteps = 30, dwellMs = 2600) {
  for (let i = 0; i < maxSteps; i += 1) {
    const atBottom = await page.evaluate(() => {
      window.scrollBy({ top: 320, behavior: "smooth" });
      return window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 60;
    });
    await wait(dwellMs);
    if (atBottom) break;
  }
}

async function scene(name, fn) {
  log(`scene: ${name}`);
  try {
    await fn();
  } catch (err) {
    log(`scene failed (continuing): ${name} — ${String(err?.message || err).slice(0, 160)}`);
  }
}

function slide(title, lines, accent = "#b99643") {
  return `<html lang="ar" dir="rtl"><head><meta charset="utf-8"><style>
    body{margin:0;font-family:'Segoe UI',Tahoma,sans-serif;background:#0b2118;color:#f6f1e6;display:flex;align-items:center;justify-content:center;height:100vh}
    .card{max-width:900px;padding:48px;text-align:right}
    h1{font-size:52px;margin:0 0 8px;line-height:1.25}
    .brand{color:${accent};font-weight:800;letter-spacing:.25em;font-size:15px}
    ul{font-size:24px;line-height:2;color:#e6ecdf}
    .foot{margin-top:28px;color:#b99643;font-size:18px;direction:ltr;text-align:right}
  </style></head><body><div class="card">
    <div class="brand">QASAH STUDIO — قصّة ستوديو</div>
    <h1>${title}</h1>
    <ul>${lines.map((l) => `<li>${l}</li>`).join("")}</ul>
    <div class="foot">github.com/shady-stu/qasah-studio</div>
  </div></body></html>`;
}

function hebronTomorrow() {
  const parts = new Intl.DateTimeFormat("en-CA", {
    timeZone: "Asia/Hebron", year: "numeric", month: "2-digit", day: "2-digit",
  }).formatToParts(new Date());
  const v = Object.fromEntries(parts.filter((p) => p.type !== "literal").map((p) => [p.type, p.value]));
  const d = new Date(Date.UTC(+v.year, +v.month - 1, +v.day + 1));
  return d.toISOString().slice(0, 10);
}

// ── 0:00 Title ────────────────────────────────────────────────
await scene("title", async () => {
  await page.setContent(slide("منصة حلاقة عربية أولاً", [
    "واجهة Next.js عربية/إنجليزية RTL",
    "Laravel 12 API + MySQL — حجز متعدد الفروع ومنع الحجز المزدوج",
    "CMS كامل + مساعد محتوى AI عبر الخادم فقط",
    "بتوقيت Asia/Hebron وعملة ILS",
  ]));
  await wait(22000);
});

// ── Public site ───────────────────────────────────────────────
await scene("home-ar", async () => {
  await page.goto(BASE + "/", { waitUntil: "networkidle" });
  await caption("قصّة ستوديو — الرئيسية: صور رجال حقيقية، خدمات، باقات، فروع ومقالات");
  await page.waitForTimeout(1200 * SPEED);
  await slowScroll(14, 3400);
  await page.evaluate(() => window.scrollTo({ top: 0, behavior: "smooth" }));
  await wait(4000);
});

await scene("locale-en-ar", async () => {
  await caption("تبديل اللغة فوري: عربي RTL ثم إنجليزي LTR ثم عودة");
  await page.getByRole("button", { name: "تغيير اللغة", exact: true }).first().click();
  await wait(6000);
  await slowScroll(4, 2600);
  await page.evaluate(() => window.scrollTo({ top: 0, behavior: "smooth" }));
  await wait(3000);
  await page.getByRole("button", { name: /Change language|Switch language/ }).first().click().catch(async () => {
    await page.evaluate(() => {
      [...document.querySelectorAll("button")].find((b) => b.textContent.includes("العربية"))?.click();
    });
  });
  await wait(6000);
  await page.evaluate(() => window.scrollTo({ top: 0, behavior: "smooth" }));
});

await scene("services", async () => {
  await page.goto(BASE + "/services", { waitUntil: "networkidle" });
  await caption("دفتر الخدمات: بحث بالعربية وترقيم وتصفية تصنيفات");
  await wait(5000);
  const box = page.getByRole("search").getByRole("searchbox");
  await box.fill("فيد");
  await page.getByRole("search").getByRole("button", { name: "بحث" }).click();
  await wait(6000);
  await page.goto(BASE + "/services", { waitUntil: "networkidle" });
  await wait(5000);
  await page.locator('a[href="/services/classic-haircut"]').first().waitFor({ timeout: 30000 / Math.max(SPEED, 0.05) });
  await page.locator('a[href="/services/classic-haircut"]').first().click();
  await wait(4000);
  await caption("تفاصيل الخدمة: السعر، المدة، الحلّاقون، خدمات ذات صلة");
  await slowScroll(6, 3000);
});

await scene("blog", async () => {
  await page.goto(BASE + "/blog", { waitUntil: "networkidle" });
  await caption("المدوّنة: مقالات عناية باللحية والشعر بتنسيق Markdown آمن");
  await wait(5000);
  await slowScroll(3, 2600);
  const first = page.locator('a[href^="/blog/"]').first();
  await first.click();
  await wait(4000);
  await slowScroll(5, 2600);
});

// ── Reviews (guest submits pending review) ────────────────────
await scene("reviews", async () => {
  await page.goto(BASE + "/services/classic-haircut", { waitUntil: "networkidle" });
  const form = page.getByTestId("review-form");
  await form.scrollIntoViewIfNeeded();
  await caption("تقييمات الزبائن: إرسال كضيف بحالة «قيد المراجعة» ولا يُنشر إلا بعد اعتماد المحرّر");
  await form.getByLabel(/اسمك/).fill("E2E Demo Reviewer");
  await form.getByRole("radio", { name: "5/5" }).click();
  await form.getByLabel(/رأيك في الخدمة/).fill("تجربة ممتازة من أول الزيارة حتى الخروج، أنصح بهم وبشدة.");
  await form.getByRole("button", { name: "إرسال التقييم", exact: true }).click();
  await page.getByText("شكراً! وصل تقييمك وسينشر بعد مراجعته من الفريق.").waitFor({ timeout: 30000 });
  await wait(6000);
});

// ── Booking ───────────────────────────────────────────────────
let bookingReference = null;
await scene("booking", async () => {
  await page.goto(BASE + "/book?service=classic-haircut&branch=ramallah-main", { waitUntil: "networkidle" });
  await caption("رحلة الحجز: ٦ خطوات — الفرع، الخدمة، الحلّاق، الموعد، البيانات، التأكيد");
  await wait(5000);
  await page.getByRole("button", { name: "التالي", exact: true }).click();
  await wait(4000);
  await page.getByRole("button", { name: /قصّة كلاسيكية/ }).click();
  await wait(3500);
  await page.getByRole("button", { name: "التالي", exact: true }).click();
  await wait(3500);
  await page.getByRole("button", { name: "التالي", exact: true }).click(); // أول حلّاق متاح
  await wait(4500);
  const tomorrow = hebronTomorrow();
  const chip = page.getByRole("button", { name: new RegExp(`^${tomorrow}`) });
  if (await chip.count()) await chip.click();
  await caption("المواعيد الحقيقية من Laravel مع استثناء وقت الاستراحة — تحقق منع الحجز المزدوج على مستوى قاعدة البيانات");
  await wait(6000);
  const slots = page.locator('button[dir="ltr"][aria-pressed]');
  await slots.first().waitFor({ state: "visible", timeout: 30000 / Math.max(SPEED, 0.05) });
  await slots.first().click();
  await wait(3000);
  await page.getByRole("button", { name: "التالي", exact: true }).click();
  await page.getByLabel(/الاسم الكامل/).fill("E2E Demo Guest");
  await page.getByLabel(/رقم الجوال/).fill("0591111111");
  await page.getByLabel(/البريد الإلكتروني/).fill("demo@example.com");
  await wait(4000);
  await page.getByRole("button", { name: "التالي", exact: true }).click();
  await caption("مراجعة الملخّص ثم تأكيد الحجز بحالة «بانتظار التأكيد»");
  await wait(5000);
  await page.getByRole("button", { name: "تأكيد الحجز", exact: true }).click();
  await page.getByTestId("booking-reference").waitFor({ timeout: 30000 / Math.max(SPEED, 0.05) });
  bookingReference = (await page.getByTestId("booking-reference").textContent())?.trim();
  log("booking reference:", bookingReference);
  await wait(6000);
  if (bookingReference) {
    const lookup = page.locator("#booking-lookup");
    await lookup.getByLabel("رقم الحجز").fill(bookingReference);
    await lookup.getByRole("button", { name: "بحث", exact: true }).click();
    await caption("تتبّع الحجز بالمرجع — بيانات مقنّعة حمايةً للخصوصية");
    await wait(7000);
  }
});

// ── Admin + publishing ────────────────────────────────────────
await scene("admin-publish", async () => {
  const email = process.env.DEMO_ADMIN_EMAIL || "admin@qasahstudio.ps";
  const password = process.env.DEMO_ADMIN_PASSWORD;
  if (!password) throw new Error("DEMO_ADMIN_PASSWORD missing");
  await page.goto(BASE + "/admin/login", { waitUntil: "networkidle" });
  await caption("لوحة الإدارة: دخول آمن بكوكي Sanctum + CSRF، وأدوار مدير/محرّر");
  await page.getByTestId("login-email").fill(email);
  await page.getByTestId("login-password").fill(password);
  await page.getByTestId("login-submit").click();
  await page.waitForURL(/\/admin$/, { timeout: 60000 });
  await wait(7000);
  await slowScroll(3, 3000);
  await page.goto(BASE + "/admin/pages/new", { waitUntil: "networkidle" });
  await caption("دورة النشر: إنشاء صفحة وحفظها كمسودة أولاً");
  await page.getByTestId("page-slug").fill(slug);
  await page.getByTestId("page-title-ar").fill("صفحة الديمو التجريبية");
  await page.getByTestId("page-body-ar").fill("## عنوان الديمو\n\nمحتوى تسجيل تجريبي يظهر بعد النشر فقط.");
  await page.getByTestId("save-draft").click();
  await page.waitForURL(/\/admin\/pages\/\d+$/, { timeout: 60000 });
  await wait(4500);
  await page.goto(`${BASE}/${slug}`);
  await caption("المسودة مخفية عن العموم: المسار العام يعيد 404");
  await wait(5500);
  await page.goBack();
  await page.waitForURL(/\/admin\/pages\/\d+$/, { timeout: 60000 });
  await page.getByTestId("publish").click();
  await wait(5000);
  await page.goto(`${BASE}/${slug}`);
  await caption("بعد النشر: الصفحة تظهر فوراً على الموقع العام");
  await wait(6000);
  await slowScroll(2, 2800).catch(() => {});
  await page.goBack();
  await page.waitForURL(/\/admin\/pages\/\d+$/, { timeout: 60000 });
  await page.getByTestId("delete-content").click();
  await wait(5000);
});

await scene("admin-sections", async () => {
  await caption("أقسام الإدارة: وسائط محمية، حجوزات، استفسارات، جداول مواسم، إعدادات ومستخدمون");
  for (const route of ["/admin/media", "/admin/bookings", "/admin/inquiries", "/admin/schedule", "/admin/settings"]) {
    await page.goto(BASE + route, { waitUntil: "networkidle" }).catch(() => {});
    await wait(6500);
  }
});

// ── AI assistant ──────────────────────────────────────────────
await scene("ai", async () => {
  await page.goto(BASE + "/admin/ai", { waitUntil: "networkidle" });
  await caption("مساعد المحتوى: التوليد عبر Laravel فقط — المفتاح على الخادم، ولا نشر تلقائي أبداً");
  await wait(5000);
  await page.getByLabel(/الموضوع/).fill("باقة العريس E2E");
  await page.getByLabel(/كلمات مفتاحية/).fill("حلاقة, لحية, رام الله");
  await page.getByRole("button", { name: /توليد الاقتراح/ }).click();
  await page.getByLabel(/الملخّص/).waitFor({ timeout: 60000 });
  await caption("اقتراح قابل للتعديل بالكامل: عدّل النص ثم احفظه مسودة صراحةً إن شئت");
  await wait(6000);
  const summary = page.getByLabel(/الملخّص/);
  await summary.fill(`${await summary.inputValue()} — قصّة ستوديو`);
  await wait(4000);
  await page.getByRole("button", { name: /حفظ كمسودة/ }).click();
  await wait(6000);
  await slowScroll(2, 2600);
  await caption("حدود الاستخدام والمهلة وسجل تدقيق differ per user — كل توليد موثّق في ai_generations");
});

// ── Closing slides ────────────────────────────────────────────
await scene("architecture-slide", async () => {
  await page.setContent(slide("المعمارية والقرارات", [
    "Routes → Controllers → Services → Models + ApiPresenter وغلاف موحّد",
    "Sanctum Cookies + CSRF — بلا توكنات في localStorage",
    "أقفال booking_slots تمنع الحجز المزدوج على مستوى DB",
    "فترات موسمية (رمضان/العيد) + جدول services موحّد (D1–D10)",
  ]));
  await wait(24000);
});

await scene("tests-slide", async () => {
  await page.setContent(slide("الاختبارات والأدلة", [
    "Laravel: 147 اختباراً / 1949 تأكيداً",
    "Vitest: 40 اختبار واجهة + Playwright E2E للتكامل الحقيقي",
    "Lint وبناء إنتاجي ناجحان — راجع docs/testing",
  ]));
  await wait(20000);
});

await scene("closing-slide", async () => {
  await page.setContent(slide("شكراً لكم — قصّة ستوديو جاهزة", [
    "موقع عربي أولاً، حجز متعدد الفروع، CMS وAI آمن عبر الخادم",
    "القيود المعروفة وخطة التحسين موثّقة في docs/known-limitations.md",
  ]));
  await wait(20000);
});

await context.close();
await browser.close();

const files = fs.readdirSync(outDir).filter((f) => f.endsWith(".webm"));
log("done. total elapsed seconds:", elapsed());
console.log(JSON.stringify({ elapsedSeconds: elapsed(), speed: SPEED, bookingReference, slug, files: files.map((f) => path.join(outDir, f)) }, null, 2));
