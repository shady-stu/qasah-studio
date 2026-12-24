import { test, expect } from "@playwright/test";
import { config } from "dotenv";
import { execFileSync } from "node:child_process";
import path from "node:path";

config({ path: "../backend/.env", quiet: true });
const backendDir = path.resolve(process.cwd(), "../backend");

test.describe.configure({ mode: "serial" });

test.afterAll(() => {
  execFileSync("php", ["scripts/cleanup-e2e.php"], { cwd: backendDir, stdio: "ignore" });
});

async function login(page, email, password) {
  await page.goto("/admin/login", { waitUntil: "networkidle" });
  const emailBox = page.getByTestId("login-email");
  try {
    await emailBox.waitFor({ state: "visible", timeout: 5000 });
  } catch {
    // Already authenticated as another user: the login page redirects to the
    // dashboard, so sign out first, then the form appears.
    await page.getByRole("button", { name: /تسجيل الخروج|Sign out/ }).click();
    await page.waitForURL(/\/admin\/login$/, { timeout: 30000 });
  }
  await emailBox.fill(email);
  await page.getByTestId("login-password").fill(password);
  await page.getByTestId("login-submit").click();
  await expect(page).toHaveURL(/\/admin$/, { timeout: 60000 });
}

test("guest submits a pending review, editor approves it, admin deletes it", async ({ page }) => {
  test.setTimeout(240000);
  const adminPassword = process.env.DEMO_ADMIN_PASSWORD;
  const editorPassword = process.env.DEMO_EDITOR_PASSWORD;
  test.skip(
    !adminPassword || !editorPassword,
    "Demo admin/editor passwords are required for the reviews E2E."
  );

  const stamp = Date.now();
  const customerName = `E2E Reviewer ${stamp}`;
  const comment = `تعليق E2E ${stamp} كافٍ الطول للتحقق من سير التقييمات واعتمادها.`;

  // 1) Guest submits — pending, therefore not visible in the public list.
  await page.goto("/services/classic-haircut", { waitUntil: "networkidle" });
  const form = page.getByTestId("review-form");
  await form.scrollIntoViewIfNeeded();
  await form.getByLabel(/اسمك/).fill(customerName);
  await form.getByRole("radio", { name: "5/5" }).click();
  await form.getByLabel(/رأيك في الخدمة/).fill(comment);
  await form.getByRole("button", { name: "إرسال التقييم", exact: true }).click();
  await expect(page.getByText("شكراً! وصل تقييمك وسينشر بعد مراجعته من الفريق.")).toBeVisible();
  await expect(page.getByText(comment, { exact: true })).toHaveCount(0);
  await expect(page.getByText(customerName, { exact: true })).toHaveCount(0);

  // 2) Editor moderates from the admin queue (default filter: pending).
  await login(page, process.env.DEMO_EDITOR_EMAIL || "editor@qasahstudio.ps", editorPassword);
  await page.goto("/admin/reviews", { waitUntil: "networkidle" });
  const editorRow = page.locator("tr", { hasText: customerName });
  await expect(editorRow).toBeVisible();
  await editorRow.getByRole("button", { name: "اعتماد", exact: true }).click();
  await expect(page.getByText("تم تحديث التقييم.")).toBeVisible();

  // 3) Now the approved review is public.
  await page.goto("/services/classic-haircut", { waitUntil: "networkidle" });
  await page.getByText(comment, { exact: true }).scrollIntoViewIfNeeded();
  await expect(page.getByText(comment, { exact: true })).toBeVisible();
  await expect(page.getByText(customerName, { exact: true })).toBeVisible();

  // 4) Admin deletes it — gone from the public site again.
  await login(page, process.env.DEMO_ADMIN_EMAIL || "admin@qasahstudio.ps", adminPassword);
  page.on("dialog", (dialog) => dialog.accept());
  await page.goto("/admin/reviews", { waitUntil: "networkidle" });
  await page.getByLabel("حالة التقييم").selectOption("approved");
  const adminRow = page.locator("tr", { hasText: customerName });
  await expect(adminRow).toBeVisible();
  await adminRow.getByRole("button", { name: "حذف", exact: true }).click();
  await expect(page.getByText("تم حذف التقييم.")).toBeVisible();

  await page.goto("/services/classic-haircut", { waitUntil: "networkidle" });
  await expect(page.getByText(comment, { exact: true })).toHaveCount(0);
});
