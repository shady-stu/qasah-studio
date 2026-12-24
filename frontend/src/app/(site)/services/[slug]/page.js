import Link from "next/link";
import { cache } from "react";
import Markdown from "@/components/ui/Markdown";
import ServiceCard from "@/components/site/ServiceCard";
import { BarberCard } from "@/components/site/StatusBadge";
import ReviewsSection from "@/components/site/ReviewsSection";
import { apiGet } from "@/lib/api";
import { requireApiData } from "@/lib/api-result";
import { dict } from "@/lib/dictionary";
import { field, pick } from "@/lib/locale";
import { getLocale } from "@/lib/locale-server";
import { formatDuration, formatPrice } from "@/lib/format";

const getService = cache((slug, locale) =>
  apiGet(`/services/${encodeURIComponent(slug)}`, { locale })
);

export async function generateMetadata({ params }) {
  const locale = await getLocale();
  const { slug } = await params;
  const service = requireApiData(await getService(slug, locale), "service");
  const title =
    pick(locale, service.seo?.title_ar, service.seo?.title_en) ||
    field(service, "name", locale);
  const description =
    pick(locale, service.seo?.description_ar, service.seo?.description_en) ||
    field(service, "short_description", locale);

  return {
    title,
    description,
    alternates: { canonical: `/services/${service.slug}` },
    openGraph: {
      title,
      description,
      images: service.featured_media?.url ? [service.featured_media.url] : [],
    },
  };
}

export default async function ServiceDetailPage({ params }) {
  const locale = await getLocale();
  const d = dict(locale);
  const { slug } = await params;

  const service = requireApiData(await getService(slug, locale), "service");
  const name = field(service, "name", locale);
  const short = field(service, "short_description", locale);
  const description = field(service, "description", locale);
  const typeLabel = d[`service.type.${service.type}`] || d["service.type.service"];

  return (
    <>
      <nav aria-label="Breadcrumb" className="border-b border-line/60 bg-[#f8f3e8]">
        <ol className="mx-auto flex max-w-6xl items-center gap-2 overflow-x-auto px-4 py-3 text-xs font-semibold text-ink-soft/70 sm:px-6">
          <li>
            <Link href="/" className="hover:text-olive-900">
              {d["nav.home"]}
            </Link>
          </li>
          <li aria-hidden="true">/</li>
          <li>
            <Link href="/services" className="hover:text-olive-900">
              {d["nav.services"]}
            </Link>
          </li>
          <li aria-hidden="true">/</li>
          <li className="truncate text-vermilion">{name}</li>
        </ol>
      </nav>

      <section className="mx-auto max-w-6xl px-4 py-12 sm:px-6 sm:py-16">
        <div className="grid items-start gap-10 lg:grid-cols-[1.05fr_0.95fr]">
          <div>
            <div className="mb-3 flex flex-wrap items-center gap-2">
              <span className="badge badge-olive">{typeLabel}</span>
              {service.category ? (
                <Link
                  href={`/services?category=${service.category.slug}`}
                  className="badge badge-neutral"
                >
                  {field(service.category, "name", locale)}
                </Link>
              ) : null}
              {service.is_featured ? (
                <span className="badge badge-gold">{d["common.featured"]}</span>
              ) : null}
            </div>

            <h1 className="display text-4xl leading-tight text-olive-950 sm:text-5xl">
              {name}
            </h1>
            {short ? <p className="lede mt-4">{short}</p> : null}

            <div className="mt-7 grid gap-3 sm:grid-cols-2">
              <div className="rounded-2xl border border-line bg-[#fcf9f1] p-4">
                <div className="text-[0.65rem] font-bold uppercase tracking-[0.18em] text-ink-soft/60">
                  {d["service.priceLabel"]}
                </div>
                <div className="mt-1 text-2xl font-extrabold text-vermilion">
                  {formatPrice(service.price_ils, locale)}
                </div>
                <div className="mt-1 text-[0.7rem] text-ink-soft/70">
                  {d["service.bookNote"]}
                </div>
              </div>
              <div className="rounded-2xl border border-line bg-[#fcf9f1] p-4">
                <div className="text-[0.65rem] font-bold uppercase tracking-[0.18em] text-ink-soft/60">
                  {d["service.durationLabel"]}
                </div>
                <div className="mt-1 text-2xl font-extrabold text-olive-950">
                  {service.duration_minutes
                    ? formatDuration(service.duration_minutes, locale)
                    : "—"}
                </div>
                <div className="mt-1 text-[0.7rem] text-ink-soft/70">
                  {service.is_bookable
                    ? pick(locale, "متاح للحجز أونلاين", "Bookable online")
                    : pick(locale, "يُطلب من الفرع", "Ask at the branch")}
                </div>
              </div>
            </div>

            <div className="mt-7 flex flex-wrap gap-3">
              {service.is_bookable ? (
                <Link
                  href={`/book?service=${service.slug}`}
                  className="btn btn-accent px-6 py-3"
                >
                  {d["cta.bookThis"]}
                </Link>
              ) : null}
              <Link href="/services" className="btn btn-ghost px-6 py-3">
                {d["cta.backToServices"]}
              </Link>
            </div>
          </div>

          <div className="relative">
            <div className="absolute -inset-2 -rotate-1 rounded-[26px] border border-olive-900/15 bg-white/30" aria-hidden="true" />
            <div className="relative overflow-hidden rounded-[22px] border border-olive-900/20 bg-olive-900 shadow-lift">
              {service.featured_media?.url ? (
                <img
                  src={service.featured_media.url}
                  alt={pick(locale, service.featured_media.alt_ar, service.featured_media.alt_en) || name}
                  className="h-[320px] w-full object-cover sm:h-[420px]"
                />
              ) : (
                <div className="flex h-[320px] items-center justify-center sm:h-[420px]">
                  <span className="display text-8xl text-gold-soft/80">ق</span>
                </div>
              )}
              <div className="absolute inset-x-4 bottom-4 rounded-xl border border-white/15 bg-olive-950/80 px-4 py-3 text-sm font-bold text-paper backdrop-blur">
                {pick(
                  locale,
                  "سعر ثابت · دفع في الفرع · تأكيد هاتفي",
                  "Fixed price · pay at the branch · phone confirmation"
                )}
              </div>
            </div>
          </div>
        </div>

        {description ? (
          <div className="mt-14 grid gap-10 lg:grid-cols-[0.7fr_1.3fr]">
            <div>
              <span className="eyebrow">{d["service.about"]}</span>
              <h2 className="display mt-3 text-2xl text-olive-950">
                {pick(locale, "تفاصيل الخدمة", "Service details")}
              </h2>
            </div>
            <Markdown source={description} />
          </div>
        ) : null}

        {service.barbers?.length ? (
          <div className="mt-14">
            <span className="eyebrow">{d["service.barbers"]}</span>
            <h2 className="display mt-3 text-2xl text-olive-950">
              {pick(locale, "من ينفّذ هذه الخدمة؟", "Who performs it?")}
            </h2>
            <div className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
              {service.barbers.map((barber) => (
                <BarberCard key={barber.id} barber={barber} locale={locale} />
              ))}
            </div>
          </div>
        ) : null}

        <ReviewsSection
          serviceId={service.id}
          locale={locale}
          barbers={service.barbers || []}
          ratingAverage={service.rating_average}
          reviewsCount={service.reviews_count}
        />

        {service.related?.length ? (
          <div className="mt-16">
            <div className="mb-6 flex items-end justify-between gap-4">
              <h2 className="display text-2xl text-olive-950">{d["service.related"]}</h2>
              <Link href="/services" className="text-sm font-bold text-olive-900 hover:text-vermilion">
                {d["cta.viewAll"]}
              </Link>
            </div>
            <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
              {service.related.map((item) => (
                <ServiceCard key={item.id} service={item} locale={locale} />
              ))}
            </div>
          </div>
        ) : null}
      </section>

      {service.is_bookable ? (
        <>
          <div className="h-20 lg:hidden" aria-hidden="true" />
          <div className="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-[#fcf9f1]/95 px-4 py-3 shadow-[0_-14px_34px_-24px_rgba(0,0,0,0.45)] backdrop-blur lg:hidden">
            <div className="mx-auto flex max-w-6xl items-center gap-3">
              <div className="shrink-0">
                <div className="text-[0.58rem] font-bold uppercase tracking-[0.18em] text-ink-soft/60">
                  {d["service.priceLabel"]}
                </div>
                <div className="text-lg font-extrabold text-vermilion">
                  {formatPrice(service.price_ils, locale)}
                </div>
              </div>
              <Link
                href={`/book?service=${service.slug}`}
                className="btn btn-accent flex-1"
              >
                {d["cta.bookThis"]}
              </Link>
            </div>
          </div>
        </>
      ) : null}
    </>
  );
}
