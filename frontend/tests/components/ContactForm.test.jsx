import { describe, expect, it, vi } from "vitest";
import { render, screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import ContactForm from "@/components/site/ContactForm";
import { apiClient, ApiError } from "@/lib/api";

vi.mock("@/lib/api", async (importOriginal) => {
  const actual = await importOriginal();
  return { ...actual, apiClient: vi.fn() };
});

const branches = [{ id: 1, name_ar: "الفرع الرئيسي — رام الله", name_en: "Ramallah" }];

async function fillForm(user) {
  await user.type(screen.getByLabelText(/اسمك/), "ليلى حسن");
  await user.type(screen.getByLabelText(/رقم جوالك/), "0591234567");
  await user.type(screen.getByLabelText(/بريدك الإلكتروني/), "layla@example.com");
  await user.type(screen.getByLabelText(/الموضوع/), "حجز مناسبة");
  await user.type(screen.getByLabelText(/الرسالة/), "أرغب بحجز موعد لمجموعة عرس.");
}

describe("ContactForm", () => {
  it("submits a normalized inquiry and shows the success state", async () => {
    apiClient.mockResolvedValue({ data: { received: true } });
    const user = userEvent.setup();

    render(<ContactForm branches={branches} locale="ar" />);
    await fillForm(user);
    await user.click(screen.getByRole("button", { name: "إرسال الرسالة" }));

    expect(
      await screen.findByText("وصلت رسالتك! سنرد عليك قريباً.")
    ).toBeInTheDocument();

    expect(apiClient).toHaveBeenCalledTimes(1);
    const [path, options] = apiClient.mock.calls[0];
    expect(path).toBe("/contact-inquiries");
    expect(options.method).toBe("POST");
    expect(options.body).toMatchObject({
      name: "ليلى حسن",
      phone: "0591234567",
      email: "layla@example.com",
      subject: "حجز مناسبة",
      locale: "ar",
      website: "",
    });
  });

  it("shows a friendly error when the API fails", async () => {
    apiClient.mockRejectedValue(new ApiError("boom", 500, { message: "boom" }));
    const user = userEvent.setup();

    render(<ContactForm branches={branches} locale="ar" />);
    await fillForm(user);
    await user.click(screen.getByRole("button", { name: "إرسال الرسالة" }));

    expect(
      await screen.findByText("تعذّر إرسال الرسالة. حاول مجدداً.")
    ).toBeInTheDocument();
  });

  it("maps validation errors returned by Laravel", async () => {
    apiClient.mockRejectedValue(
      new ApiError("validation", 422, {
        success: false,
        error: { code: "VALIDATION_ERROR" },
        errors: { phone: ["The phone is invalid."] },
      })
    );
    const user = userEvent.setup();

    render(<ContactForm branches={branches} locale="ar" />);
    await fillForm(user);
    await user.click(screen.getByRole("button", { name: "إرسال الرسالة" }));

    expect(await screen.findByText("The phone is invalid.")).toBeInTheDocument();
  });

  it("rejects an empty form locally with accessible field errors", async () => {
    apiClient.mockClear();
    const user = userEvent.setup();
    render(<ContactForm branches={branches} locale="ar" />);

    await user.click(screen.getByRole("button", { name: "إرسال الرسالة" }));

    expect(screen.getAllByText("هذا الحقل مطلوب.")).toHaveLength(4);
    expect(screen.getByLabelText(/اسمك/)).toHaveAttribute("aria-invalid", "true");
    expect(screen.getByLabelText(/رقم جوالك/)).toHaveAttribute("aria-describedby", "ct-phone-error");
    expect(apiClient).not.toHaveBeenCalled();
  });

  it("does not send an invalid Palestinian phone number", async () => {
    apiClient.mockClear();
    const user = userEvent.setup();
    render(<ContactForm branches={branches} locale="ar" />);

    await user.type(screen.getByLabelText(/اسمك/), "ليلى حسن");
    await user.type(screen.getByLabelText(/رقم جوالك/), "123");
    await user.type(screen.getByLabelText(/الموضوع/), "حجز مناسبة");
    await user.type(screen.getByLabelText(/الرسالة/), "أرغب بحجز موعد لمجموعة عرس.");
    await user.click(screen.getByRole("button", { name: "إرسال الرسالة" }));

    expect(screen.getByLabelText(/رقم جوالك/)).toHaveAttribute("aria-invalid", "true");
    expect(screen.getAllByText("تحقّق من الحقول المحدّدة.").length).toBeGreaterThan(0);
    expect(apiClient).not.toHaveBeenCalled();
  });
});
