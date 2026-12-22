import { beforeEach, describe, expect, it, vi } from "vitest";
import { notFound } from "next/navigation";
import { requireApiData } from "@/lib/api-result";

vi.mock("next/navigation", () => ({
  notFound: vi.fn(() => {
    throw new Error("NEXT_HTTP_ERROR_FALLBACK;404");
  }),
}));

describe("requireApiData", () => {
  beforeEach(() => vi.clearAllMocks());

  it("returns successful data, including empty collections", () => {
    expect(requireApiData({ ok: true, data: [] })).toEqual([]);
    expect(requireApiData({ ok: true, data: { id: 1 } })).toEqual({ id: 1 });
  });

  it("uses notFound only for a genuine upstream 404", () => {
    expect(() => requireApiData({ ok: false, status: 404, data: null })).toThrow("404");
    expect(notFound).toHaveBeenCalledTimes(1);
  });

  it.each([0, 429, 500, 503])("throws for upstream status %s instead of returning 404", (status) => {
    expect(() => requireApiData({ ok: false, status, data: null }, "service")).toThrow(
      "Unable to load service."
    );
    expect(notFound).not.toHaveBeenCalled();
  });

  it("treats a successful envelope without data as an upstream failure", () => {
    expect(() => requireApiData({ ok: true, status: 200, data: null })).toThrow();
    expect(notFound).not.toHaveBeenCalled();
  });
});
