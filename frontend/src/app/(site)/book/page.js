import { EmptyPanel, PageHero } from "@/components/site/Bits";
import BookingWizard from "@/components/booking/BookingWizard";
import BookingLookup from "@/components/booking/BookingLookup";
import { apiGet } from "@/lib/api";
import { requireApiData } from "@/lib/api-result";
import { dict } from "@/lib/dictionary";
import { getLocale } from "@/lib/locale-server";

export async function generateMetadata() {
  const locale = await getLocale();
  const d = dict(locale);
  return {
    title: d["book.title"],
    description: d["book.subtitle"],
    alternates: { canonical: "/book" },
  };
}

export default async function BookPage({ searchParams }) {
  const locale = await getLocale();
  const d = dict(locale);
  const params = await searchParams;

  const branchesResult = await apiGet("/branches", { locale });
  const branches = requireApiData(branchesResult, "branches");

  return (
    <>
      <PageHero
        eyebrow={d["book.eyebrow"]}
        title={d["book.title"]}
        subtitle={d["book.subtitle"]}
      />

      <section className="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-14">
        {branches.length === 0 ? (
          <EmptyPanel
            locale={locale}
            message={locale === "ar" ? "لا توجد فروع متاحة للحجز حالياً." : "No branches are available for booking right now."}
          />
        ) : (
          <BookingWizard
            branches={branches}
            locale={locale}
            preselect={{
              service: typeof params?.service === "string" ? params.service : null,
              branch: typeof params?.branch === "string" ? params.branch : null,
            }}
          />
        )}

        <div className="mt-10 grid gap-5 lg:grid-cols-2">
          <BookingLookup locale={locale} />

          <div className="card p-5">
            <h2 className="text-sm font-extrabold text-olive-950">
              {locale === "ar" ? "قبل أن تحجز" : "Before you book"}
            </h2>
            <ul className="mt-3 space-y-2.5 text-sm leading-7 text-ink-soft">
              <li className="flex gap-2">
                <span className="mt-2 h-1.5 w-1.5 shrink-0 rotate-45 bg-gold" />
                {locale === "ar"
                  ? "الحجز يبدأ بحالة «بانتظار التأكيد» ويحجز لك الموعد فوراً."
                  : "Bookings start as “pending confirmation” and hold your slot immediately."}
              </li>
              <li className="flex gap-2">
                <span className="mt-2 h-1.5 w-1.5 shrink-0 rotate-45 bg-gold" />
                {locale === "ar"
                  ? "سيتواصل معك الفريق هاتفياً أو عبر واتساب لتأكيد الموعد."
                  : "The team will call or message you on WhatsApp to confirm."}
              </li>
              <li className="flex gap-2">
                <span className="mt-2 h-1.5 w-1.5 shrink-0 rotate-45 bg-gold" />
                {locale === "ar"
                  ? "الدفع نقداً في الفرع، والأسعار بالشيكل الإسرائيلي."
                  : "Pay cash at the branch; prices are in Israeli New Shekels."}
              </li>
              <li className="flex gap-2">
                <span className="mt-2 h-1.5 w-1.5 shrink-0 rotate-45 bg-gold" />
                {d["book.ramadanNote"]} {d["book.branchClosedNote"]}
              </li>
            </ul>
          </div>
        </div>
      </section>
    </>
  );
}
