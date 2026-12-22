import { describe, expect, it, vi } from "vitest";
import { render, screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { MultiMediaPicker } from "@/components/admin/ui";
import { apiClient } from "@/lib/api";

vi.mock("@/lib/api", async (importOriginal) => {
  const actual = await importOriginal();
  return { ...actual, apiClient: vi.fn() };
});

const media = [
  { id: 1, url: "/one.jpg", original_name: "one.jpg", alt_ar: "الأولى" },
  { id: 2, url: "/two.jpg", original_name: "two.jpg", alt_ar: "الثانية" },
];

describe("MultiMediaPicker", () => {
  it("cancels unconfirmed selections and exposes an accessible modal", async () => {
    apiClient.mockResolvedValue({ data: media });
    const onChange = vi.fn();
    const user = userEvent.setup();
    render(<MultiMediaPicker value={[1]} onChange={onChange} locale="en" label="Gallery" />);

    await user.click(screen.getByRole("button", { name: "Add images" }));
    expect(await screen.findByRole("dialog", { name: "Choose gallery images" })).toBeInTheDocument();
    await waitFor(() => expect(screen.getByRole("button", { name: "Close dialog" })).toHaveFocus());

    const second = screen.getByRole("button", { name: "two.jpg" });
    await user.click(second);
    expect(second).toHaveAttribute("aria-pressed", "true");
    await user.click(screen.getByRole("button", { name: "Cancel" }));
    expect(onChange).not.toHaveBeenCalled();

    await user.click(screen.getByRole("button", { name: "Add images" }));
    expect(await screen.findByRole("button", { name: "two.jpg" })).toHaveAttribute("aria-pressed", "false");
    expect(screen.getByRole("button", { name: "one.jpg" })).toHaveAttribute("aria-pressed", "true");
  });

  it("commits the selection only on confirm", async () => {
    apiClient.mockResolvedValue({ data: media });
    const onChange = vi.fn();
    const user = userEvent.setup();
    render(<MultiMediaPicker value={[1]} onChange={onChange} locale="en" label="Gallery" />);

    await user.click(screen.getByRole("button", { name: "Add images" }));
    await user.click(await screen.findByRole("button", { name: "two.jpg" }));
    await user.click(screen.getByRole("button", { name: "Confirm" }));
    expect(onChange).toHaveBeenCalledTimes(1);
    expect(onChange).toHaveBeenCalledWith([1, 2]);
  });
});
