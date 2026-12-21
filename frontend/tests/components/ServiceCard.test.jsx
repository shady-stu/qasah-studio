import { describe, expect, it } from "vitest";
import { render, screen } from "@testing-library/react";
import ServiceCard from "@/components/site/ServiceCard";

const service = {
  id: 1,
  type: "service",
  slug: "classic-haircut",
  name_ar: "قصّة كلاسيكية",
  name_en: "Classic Haircut",
  short_description_ar: "قصّة متقنة تناسب كل يوم.",
  price_ils: "40.00",
  duration_minutes: 30,
  is_bookable: true,
  is_featured: true,
  category: { slug: "haircuts" },
  featured_media: null,
};

describe("ServiceCard", () => {
  it("links to the detail page and shows localized price and duration", () => {
    render(<ServiceCard service={service} locale="ar" />);

    expect(screen.getByRole("link")).toHaveAttribute("href", "/services/classic-haircut");
    expect(screen.getByText("قصّة كلاسيكية")).toBeInTheDocument();
    expect(screen.getByText("قصّة متقنة تناسب كل يوم.")).toBeInTheDocument();
    expect(screen.getByText(/₪/)).toBeInTheDocument();
    expect(screen.getByText("30 دقيقة")).toBeInTheDocument();
  });

  it("uses English content when the locale is English", () => {
    render(<ServiceCard service={service} locale="en" />);

    expect(screen.getByText("Classic Haircut")).toBeInTheDocument();
    expect(screen.getByText("30 min")).toBeInTheDocument();
  });
});
