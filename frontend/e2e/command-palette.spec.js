import { test, expect } from "@playwright/test";

test("admin command palette navigates with the keyboard", async ({ page }) => {
  const password = process.env.DEMO_ADMIN_PASSWORD;
  test.skip(!password, "Set DEMO_ADMIN_PASSWORD in backend/.env before running E2E.");

  await page.goto("/admin/login");
  await page.getByTestId("login-email").fill(process.env.DEMO_ADMIN_EMAIL || "admin@qasahstudio.ps");
  await page.getByTestId("login-password").fill(password);
  await page.getByTestId("login-submit").click();
  await expect(page).toHaveURL(/\/admin$/);
  await expect(page.getByRole("heading", { level: 1 })).toBeVisible();

  const searchButton = page.getByRole("button", { name: /بحث سريع/ }).first();
  await expect(searchButton).toBeVisible();
  await searchButton.click();

  const dialog = page.getByRole("dialog", { name: "بحث سريع" });
  await expect(dialog).toBeVisible();

  await page.getByRole("textbox", { name: "ابحث عن صفحة أو إجراء…" }).fill("الوسائط");
  await page.keyboard.press("Enter");

  await expect(page).toHaveURL(/\/admin\/media$/);
});
