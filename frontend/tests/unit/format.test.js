import { describe, expect, it } from "vitest";
import {
  addDays,
  formatPrice,
  timeOf,
  todayInHebron,
  weekdayName,
} from "@/lib/format";

describe("format helpers", () => {
  it("formats prices in shekels for both locales", () => {
    expect(formatPrice(40, "ar")).toContain("₪");
    expect(formatPrice("35.50", "en")).toContain("35.5");
    expect(formatPrice(null, "en")).toBe("0 ₪");
  });

  it("extracts local times from ISO strings", () => {
    expect(timeOf("2026-12-22T10:30:00+02:00")).toBe("10:30");
    expect(timeOf("10:00")).toBe("10:00");
    expect(timeOf(null)).toBe("");
  });

  it("adds days across month and year boundaries", () => {
    expect(addDays("2026-12-31", 1)).toBe("2027-01-01");
    expect(addDays("2027-02-28", 1)).toBe("2027-03-01");
  });

  it("names weekdays in both languages", () => {
    expect(weekdayName(5, "en")).toBe("Friday");
    expect(weekdayName(5, "ar")).toBe("الجمعة");
  });

  it("returns a Hebron calendar date", () => {
    expect(todayInHebron()).toMatch(/^\d{4}-\d{2}-\d{2}$/);
  });
});
