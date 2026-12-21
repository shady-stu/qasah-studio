import { describe, expect, it } from "vitest";
import { AR, EN, translate } from "@/lib/dictionary";

describe("dictionary", () => {
  it("defines the same keys in Arabic and English", () => {
    expect(Object.keys(EN).sort()).toEqual(Object.keys(AR).sort());
  });

  it("interpolates placeholders", () => {
    expect(translate("ar", "book.stepOf", { n: 4 })).toContain("4");
    expect(translate("en", "common.resultsCount", { n: 12 })).toContain("12");
  });

  it("falls back to the Arabic dictionary and then to the key", () => {
    expect(translate("en", "brand.name")).toBe("Qasah Studio");
    expect(translate("ar", "missing.key")).toBe("missing.key");
  });
});
