import { describe, expect, it, vi } from "vitest";
import { render, screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import BookingWizard from "@/components/booking/BookingWizard";
import { apiClient } from "@/lib/api";

vi.mock("next/navigation", () => ({
  useRouter: () => ({
    refresh: vi.fn(),
    replace: vi.fn(),
    push: vi.fn(),
  }),
}));

vi.mock("@/lib/api", async (importOriginal) => {
  const actual = await importOriginal();
  return { ...actual, apiClient: vi.fn() };
});

const branches = [
  {
    id: 1,
    slug: "ramallah-main",
    name_ar: "الفرع الرئيسي — رام الله",
    name_en: "Ramallah Main",
    city_ar: "رام الله",
    address_ar: "شارع الماصيون",
    photo: null,
    weekly_hours: [],
  },
];

const services = [
  {
    id: 11,
    slug: "classic-haircut",
    type: "service",
    name_ar: "قصّة كلاسيكية",
    name_en: "Classic Haircut",
    short_description_ar: "قصّة متقنة كل يوم.",
    price_ils: "40.00",
    duration_minutes: 30,
    is_bookable: true,
    is_featured: false,
    category: { slug: "haircuts" },
    featured_media: null,
  },
];

const barbers = [
  {
    id: 21,
    slug: "tariq-al-khatib",
    name_ar: "طارق الخطيب",
    name_en: "Tariq",
    title_ar: "حلّاق رئيسي",
    photo: null,
    branch_id: 1,
  },
];

const availability = {
  data: {
    day_status: "open",
    message_code: "OK",
    business_date: "2026-12-22",
    slots: [
      {
        starts_at: "2026-12-22T08:00:00Z",
        starts_at_local: "2026-12-22T10:00:00+02:00",
        ends_at_local: "2026-12-22T10:30:00+02:00",
        barber_ids: [21],
        first_available_barber_id: 21,
      },
    ],
  },
  meta: { window: { min_date: "2026-12-22", max_date: "2027-01-21" } },
};

function mockApi() {
  apiClient.mockImplementation((path, options = {}) => {
    if (path.startsWith("/bookings/availability")) return Promise.resolve(availability);
    if (path === "/bookings" && options.method === "POST") {
      return Promise.resolve({
        data: {
          booking: {
            id: 1,
            reference: "QS-TEST-0001",
            status: "pending",
            price_ils: "40.00",
            branch: { name_ar: "الفرع الرئيسي — رام الله" },
            service: { name_ar: "قصّة كلاسيكية" },
            barber: { name_ar: "طارق الخطيب" },
          },
        },
      });
    }
    if (path.startsWith("/services")) return Promise.resolve({ data: services });
    if (path.startsWith("/barbers")) return Promise.resolve({ data: barbers });
    return Promise.resolve({ data: {} });
  });
}

async function advanceToTimeStep(user) {
  await user.click(screen.getByRole("button", { name: "التالي" }));
  await screen.findByRole("heading", { name: "اختر الخدمة أو الباقة" });
  await user.click(await screen.findByRole("button", { name: /قصّة كلاسيكية/ }));
  await user.click(screen.getByRole("button", { name: "التالي" }));
  await screen.findByRole("heading", { name: "اختر الحلّاق أو دعنا نختار أول المتاحين" });
  await user.click(screen.getByRole("button", { name: "التالي" }));
  await user.click(await screen.findByRole("button", { name: "10:00" }));
  await user.click(screen.getByRole("button", { name: "التالي" }));
}

describe("BookingWizard", () => {
  it("walks all six steps and submits a booking", async () => {
    mockApi();
    const user = userEvent.setup();
    render(<BookingWizard branches={branches} locale="ar" preselect={{}} />);

    await advanceToTimeStep(user);
    await screen.findByRole("heading", { name: "بياناتك" });

    await user.type(screen.getByLabelText(/الاسم الكامل/), "أحمد خليل");
    await user.type(screen.getByLabelText(/رقم الجوال/), "0591234567");
    await user.type(screen.getByLabelText(/البريد الإلكتروني/), "ahmad@example.com");
    await user.click(screen.getByRole("button", { name: "التالي" }));

    await screen.findByRole("heading", { name: "راجع حجزك وأكّده" });
    await user.click(screen.getByRole("button", { name: "تأكيد الحجز" }));

    expect(await screen.findByText("تم استلام حجزك!")).toBeInTheDocument();
    expect(screen.getByText("QS-TEST-0001")).toBeInTheDocument();

    const bookingCall = apiClient.mock.calls.find(
      ([path, options]) => path === "/bookings" && options?.method === "POST"
    );
    expect(bookingCall).toBeTruthy();
    expect(bookingCall[1].body).toMatchObject({
      branch_id: 1,
      service_id: 11,
      starts_at: "2026-12-22T08:00:00Z",
      customer_name: "أحمد خليل",
      customer_phone: "0591234567",
      customer_email: "ahmad@example.com",
      locale: "ar",
    });
  });

  it("blocks the details step when the phone is invalid", async () => {
    mockApi();
    const user = userEvent.setup();
    render(<BookingWizard branches={branches} locale="ar" preselect={{}} />);

    await advanceToTimeStep(user);
    await screen.findByRole("heading", { name: "بياناتك" });

    await user.type(screen.getByLabelText(/الاسم الكامل/), "أحمد خليل");
    await user.type(screen.getByLabelText(/رقم الجوال/), "123");
    await user.click(screen.getByRole("button", { name: "التالي" }));

    expect(
      screen.queryByRole("heading", { name: "راجع حجزك وأكّده" })
    ).not.toBeInTheDocument();
    expect(screen.getByRole("heading", { name: "بياناتك" })).toBeInTheDocument();
  });
});
