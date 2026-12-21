import { test, expect } from "@playwright/test";

const viewports = [
  { name: "mobile", width: 390, height: 844 },
  { name: "tablet", width: 768, height: 1024 },
  { name: "desktop", width: 1366, height: 768 },
];

for (const viewport of viewports) {
  test(`home has no horizontal overflow on ${viewport.name}`, async ({ page }) => {
    await page.setViewportSize({ width: viewport.width, height: viewport.height });
    await page.goto("/");

    await expect(page.getByRole("heading", { level: 1 })).toBeVisible();
    await expect(
      page.getByRole("link", { name: /احجز قصّتك|احجز الآن/ }).first()
    ).toBeVisible();

    const overflow = await page.evaluate(() => {
      const element = document.documentElement;
      return element.scrollWidth - element.clientWidth;
    });

    expect(overflow).toBeLessThanOrEqual(1);
  });
}

test("mobile navigation exposes the primary links", async ({ page }) => {
  await page.setViewportSize({ width: 390, height: 844 });
  await page.goto("/");

  await page.getByLabel("القائمة").click();
  await expect(page.getByRole("link", { name: "الخدمات" }).first()).toBeVisible();
  await expect(page.getByRole("link", { name: "تواصل معنا" }).first()).toBeVisible();
});
