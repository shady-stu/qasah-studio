import { describe, expect, it, vi } from "vitest";
import { render, screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import ReviewsSection from "@/components/site/ReviewsSection";
import { apiClient } from "@/lib/api";

vi.mock("@/lib/api", async (importOriginal) => {
  const actual = await importOriginal();
  return { ...actual, apiClient: vi.fn() };
});

const existing = {
  id: 1,
  rating: 5,
  title: "تجربة ممتازة",
  comment: "تعليق منشور من عميل سابق بطول كافٍ للعرض.",
  customer_name: "أحمد خليل",
  locale: "ar",
  service: { id: 11, slug: "classic-haircut", name_ar: "قصّة كلاسيكية" },
  barber: null,
  created_at: "2026-12-22T08:00:00Z",
};

function mockApi() {
  apiClient.mockImplementation((path, options = {}) => {
    if (path.startsWith("/reviews?")) {
      return Promise.resolve({ data: [existing], meta: { current_page: 1, last_page: 1, total: 1 } });
    }
    if (path === "/reviews" && options.method === "POST") {
      return Promise.resolve({ data: { received: true } });
    }
    return Promise.resolve({ data: {} });
  });
}

describe("ReviewsSection", () => {
  it("renders published reviews and average summary", async () => {
    mockApi();
    render(
      <ReviewsSection
        serviceId={11}
        locale="ar"
        barbers={[{ id: 21, name_ar: "طارق الخطيب", name_en: "Tariq" }]}
        ratingAverage={5}
        reviewsCount={1}
      />
    );

    expect(await screen.findByText("تعليق منشور من عميل سابق بطول كافٍ للعرض.")).toBeInTheDocument();
    expect(screen.getByText("أحمد خليل")).toBeInTheDocument();
    expect(screen.getByText("5/5")).toBeInTheDocument();
  });

  it("blocks submission without rating or long-enough comment", async () => {
    mockApi();
    const user = userEvent.setup();
    render(<ReviewsSection serviceId={11} locale="ar" barbers={[]} ratingAverage={null} reviewsCount={0} />);

    await user.click(screen.getByRole("button", { name: "إرسال التقييم" }));
    expect(screen.getAllByText("هذا الحقل مطلوب.").length).toBeGreaterThan(0);
    expect(apiClient).not.toHaveBeenCalledWith("/reviews", expect.anything());
  });

  it("submits a pending review and shows the moderation note", async () => {
    mockApi();
    const user = userEvent.setup();
    render(
      <ReviewsSection
        serviceId={11}
        locale="ar"
        barbers={[{ id: 21, name_ar: "طارق الخطيب", name_en: "Tariq" }]}
        ratingAverage={null}
        reviewsCount={0}
      />
    );

    await user.type(screen.getByLabelText(/اسمك/), "ليلى حسن");
    await user.click(screen.getByRole("radio", { name: "5/5" }));
    await user.type(screen.getByLabelText(/رأيك في الخدمة/), "تعليق جديد كافٍ الطول عن تجربة القصّة اليوم.");
    await user.click(screen.getByRole("button", { name: "إرسال التقييم" }));

    expect(
      await screen.findByText("شكراً! وصل تقييمك وسينشر بعد مراجعته من الفريق.")
    ).toBeInTheDocument();

    const call = apiClient.mock.calls.find(([path, options]) => path === "/reviews" && options?.method === "POST");
    expect(call).toBeTruthy();
    expect(call[1].body).toMatchObject({
      service_id: 11,
      customer_name: "ليلى حسن",
      rating: 5,
      comment: "تعليق جديد كافٍ الطول عن تجربة القصّة اليوم.",
      locale: "ar",
    });
  });
});
