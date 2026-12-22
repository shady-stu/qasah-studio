import { describe, expect, it } from "vitest";
import { hebronLocalToIso } from "@/lib/zoned-time";

describe("hebronLocalToIso", () => {
  it("converts winter branch time independently of the browser timezone", () => {
    expect(hebronLocalToIso("2026-12-22T10:00")).toBe("2026-12-22T08:00:00.000Z");
  });

  it("applies Hebron summer daylight-saving offset", () => {
    expect(hebronLocalToIso("2026-07-15T10:00")).toBe("2026-07-15T07:00:00.000Z");
  });

  it("supports seconds and rejects invalid or incomplete values", () => {
    expect(hebronLocalToIso("2026-12-22T10:15:30")).toBe("2026-12-22T08:15:30.000Z");
    expect(hebronLocalToIso("2026-02-30T10:00")).toBe("");
    expect(hebronLocalToIso("not-a-date")).toBe("");
    expect(hebronLocalToIso("")).toBe("");
  });
});
