import { test, expect } from "@playwright/test";
import { config } from "dotenv";
import { execFileSync } from "node:child_process";
import path from "node:path";

config({ path: "../backend/.env", quiet: true });
const backendDir = path.resolve(process.cwd(), "../backend");

const adminEmail = process.env.DEMO_ADMIN_EMAIL || "admin@qasahstudio.ps";
const editorEmail = process.env.DEMO_EDITOR_EMAIL || "editor@qasahstudio.ps";
const adminPassword = process.env.DEMO_ADMIN_PASSWORD;
const editorPassword = process.env.DEMO_EDITOR_PASSWORD;

async function login(page, email, password) {
  await page.goto("/admin/login", { waitUntil: "networkidle" });
  await page.getByTestId("login-email").fill(email);
  await page.getByTestId("login-password").fill(password);
  await page.getByTestId("login-submit").click();
  await expect(page).toHaveURL(/\/admin$/, { timeout: 60000 });
}

test.beforeEach(() => {
  test.skip(!adminPassword || !editorPassword, "Demo passwords are required for route security E2E.");
});

test.afterAll(() => {
  execFileSync("php", ["scripts/cleanup-e2e.php"], { cwd: backendDir, stdio: "ignore" });
});

test("editor direct URLs are blocked before restricted API requests", async ({ page }) => {
  await login(page, editorEmail, editorPassword);
  const requests = [];
  page.on("request", (request) => requests.push(request.url()));
  const routes = [
    ["/admin/bookings", "/api/v1/admin/bookings"],
    ["/admin/branches", "/api/v1/admin/branches"],
    ["/admin/schedule", "/api/v1/admin/schedule-periods"],
    ["/admin/navigation", "/api/v1/admin/navigation-items"],
    ["/admin/settings", "/api/v1/admin/settings"],
    ["/admin/users", "/api/v1/admin/users"],
  ];

  for (const [route, endpoint] of routes) {
    requests.length = 0;
    await page.goto(route, { waitUntil: "networkidle" });
    await expect(page.getByRole("heading", { name: "غير مصرّح بالوصول" })).toBeVisible();
    expect(requests.some((url) => url.includes(endpoint))).toBe(false);
  }

  await page.goto("/admin/pages", { waitUntil: "networkidle" });
  await expect(page.getByRole("heading", { name: "الصفحات", exact: true })).toBeVisible();
  await expect(page.getByRole("heading", { name: "غير مصرّح بالوصول" })).toHaveCount(0);
});

test("dashboard booking status query is applied to the select and API", async ({ page }) => {
  await login(page, adminEmail, adminPassword);
  const bookingRequests = [];
  page.on("request", (request) => {
    if (request.url().includes("/api/v1/admin/bookings?")) bookingRequests.push(request.url());
  });

  await page.goto("/admin/bookings?status=pending", { waitUntil: "networkidle" });
  await expect(page.getByRole("combobox")).toHaveValue("pending");
  expect(bookingRequests.some((url) => new URL(url).searchParams.get("status") === "pending")).toBe(true);
});

test("admin locale switch preserves unsaved editor input", async ({ page }) => {
  await login(page, adminEmail, adminPassword);
  await page.goto("/admin/pages/new", { waitUntil: "networkidle" });
  const title = page.getByTestId("page-title-ar");
  await title.fill("عنوان غير محفوظ");

  await page.getByRole("button", { name: "English", exact: true }).click();
  await expect(title).toHaveValue("عنوان غير محفوظ");
  await expect(page.getByRole("button", { name: "العربية", exact: true })).toBeVisible();
});

test("an expired admin session returns to login on the next API 401", async ({ page }) => {
  await login(page, adminEmail, adminPassword);
  await page.goto("/admin/pages", { waitUntil: "networkidle" });
  await page.route("**/api/v1/admin/pages?*", (route) =>
    route.fulfill({
      status: 401,
      json: { success: false, message: "Unauthenticated", error: { code: "UNAUTHENTICATED" } },
    })
  );

  await page.reload();
  await expect(page).toHaveURL(/\/admin\/login$/);
});

test("English AI drafts require explicit Arabic fields and never copy English into them", async ({ page }) => {
  await login(page, adminEmail, adminPassword);
  await page.goto("/admin/ai", { waitUntil: "networkidle" });
  await page.getByLabel("الموضوع").fill("E2E Winter Service");
  await page.getByLabel("اللغة", { exact: true }).selectOption("en");
  await page.getByRole("button", { name: "توليد الاقتراح", exact: true }).click();
  await expect(page.getByText("تم توليد الاقتراح. راجعه وعدّله قبل الحفظ.")).toBeVisible();

  let draftPayload = null;
  await page.route("**/api/v1/admin/services", async (route) => {
    if (route.request().method() !== "POST") return route.continue();
    draftPayload = route.request().postDataJSON();
    await route.fulfill({
      status: 201,
      json: { success: true, data: { service: { id: 999, ...draftPayload } }, message: "draft" },
    });
  });

  await page.getByRole("button", { name: "حفظ كمسودة", exact: true }).click();
  await page.getByRole("button", { name: "إنشاء المسودة الآن", exact: true }).click();
  await expect(page.getByText("أدخل عنواناً عربياً صريحاً للمسودة.")).toBeVisible();
  expect(draftPayload).toBeNull();

  await page.getByLabel("العنوان العربي (مطلوب)").fill("خدمة شتوية تجريبية");
  await page.getByRole("button", { name: "إنشاء المسودة الآن", exact: true }).click();
  await expect.poll(() => draftPayload).not.toBeNull();
  expect(draftPayload.name_ar).toBe("خدمة شتوية تجريبية");
  expect(draftPayload.name_en).toBeTruthy();
  expect(draftPayload.name_en).not.toBe(draftPayload.name_ar);
  expect(draftPayload.short_description_ar).toBeNull();
  expect(draftPayload.description_ar).toBeNull();
  expect(draftPayload.status).toBe("draft");
});

test("inquiry update waits for current detail and ignores stale responses", async ({ page }) => {
  await login(page, adminEmail, adminPassword);
  const rows = [
    { id: 1, name: "أحمد", phone: "+970590000001", subject: "Subject A", message: "Message A", status: "new", branch: null, created_at: "2026-12-22T08:00:00Z" },
    { id: 2, name: "سامي", phone: "+970590000002", subject: "Subject B", message: "Message B", status: "new", branch: null, created_at: "2026-12-22T09:00:00Z" },
  ];
  const details = {
    1: { ...rows[0], email: null, admin_notes: "A notes", handled_by: null, resolved_at: null },
    2: { ...rows[1], status: "in_progress", email: null, admin_notes: "B notes", handled_by: null, resolved_at: null },
  };
  let releaseFirst;
  let releaseSecond;
  const firstGate = new Promise((resolve) => { releaseFirst = resolve; });
  const secondGate = new Promise((resolve) => { releaseSecond = resolve; });
  let patchBody = null;

  await page.route("**/api/v1/admin/inquiries?*", (route) =>
    route.fulfill({ json: { success: true, data: rows, meta: { current_page: 1, last_page: 1, total: 2 } } })
  );
  for (const id of [1, 2]) {
    await page.route(`**/api/v1/admin/inquiries/${id}`, async (route) => {
      if (route.request().method() === "PATCH") {
        patchBody = route.request().postDataJSON();
        await route.fulfill({ json: { success: true, data: { inquiry: details[id] }, message: "updated" } });
        return;
      }
      await (id === 1 ? firstGate : secondGate);
      await route.fulfill({ json: { success: true, data: { inquiry: details[id] } } });
    });
  }

  await page.goto("/admin/inquiries", { waitUntil: "networkidle" });
  const openButtons = page.getByRole("button", { name: "فتح", exact: true });
  await openButtons.nth(0).click();
  await expect(page.getByRole("button", { name: "تحديث", exact: true })).toBeDisabled();
  await page.getByRole("dialog").getByRole("button", { name: "إغلاق", exact: true }).click();

  await openButtons.nth(1).click();
  releaseSecond();
  const dialog = page.getByRole("dialog", { name: "Subject B" });
  await expect(dialog).toBeVisible();
  await expect(dialog.getByLabel("الحالة")).toHaveValue("in_progress");
  await expect(dialog.getByLabel("ملاحظات المعالجة")).toHaveValue("B notes");

  releaseFirst();
  await page.waitForTimeout(250);
  await expect(page.getByRole("dialog", { name: "Subject B" })).toBeVisible();
  await expect(dialog.getByLabel("ملاحظات المعالجة")).toHaveValue("B notes");

  await page.getByRole("button", { name: "تحديث", exact: true }).click();
  await expect.poll(() => patchBody).not.toBeNull();
  expect(patchBody).toEqual({ status: "in_progress", admin_notes: "B notes" });
});
