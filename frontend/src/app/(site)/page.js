import Link from "next/link";
import Image from "next/image";
import ServiceCard from "@/components/site/ServiceCard";
import PostCard from "@/components/site/PostCard";
import { BranchCard } from "@/components/site/BranchCard";
import Marquee from "@/components/site/Marquee";
import Reveal from "@/components/ui/Reveal";
import { Stagger } from "@/components/ui/Reveal";
import {
  Ornament,
  Seal,
  SectionHeading,
} from "@/components/site/Bits";
import { apiGet } from "@/lib/api";
import { requireApiData } from "@/lib/api-result";
import { dict } from "@/lib/dictionary";
import { field, pick } from "@/lib/locale";
import { getLocale } from "@/lib/locale-server";
import { getSite } from "@/lib/site";
import { formatDuration, formatNumber, formatPrice } from "@/lib/format";

// صور حقيقية محلية (Unsplash، رجال فقط) — محمّلة في public/images/men
const MEN_IMAGES = {
  hero: "/images/men/hero.jpg",
  service1: "/images/men/haircut.jpg",
  service2: "/images/men/beard-trim.jpg",
  service3: "/images/men/styling.jpg",
  service4: "/images/men/blowdry.jpg",
  package1: "/images/men/package-a.jpg",
  package2: "/images/men/shop.jpg",
  review1: "/images/men/avatar-1.jpg",
  review2: "/images/men/avatar-2.jpg",
  review3: "/images/men/avatar-3.jpg",
  blog1: "/images/men/clipper.jpg",
  blog2: "/images/men/chair.jpg",
  blog3: "/images/men/haircut.jpg",
};

function serviceImageFor(slug = "") {
  if (slug.includes("beard")) return MEN_IMAGES.service2;
  if (slug.includes("fade") || slug.includes("skin")) return MEN_IMAGES.service1;
  if (slug.includes("kid")) return MEN_IMAGES.blog2;
  if (slug.includes("classic")) return MEN_IMAGES.service3;
  if (slug.includes("groom") || slug.includes("package")) return MEN_IMAGES.package1;
  return MEN_IMAGES.service4;
}

export async function generateMetadata() {
  const locale = await getLocale();
  const d = dict(locale);
  const site = await getSite(locale);
  const seo = site.data?.settings?.seo;
  const title =
    (locale === "en" ? seo?.default_title_en : seo?.default_title_ar) ||
    seo?.default_title_ar ||
    d["meta.home.title"];
  const description =
    (locale === "en" ? seo?.default_description_en : seo?.default_description_ar) ||
    seo?.default_description_ar ||
    d["meta.home.description"];

  return {
    title: { absolute: title },
    description,
    alternates: { canonical: "/" },
  };
}

function Stat({ value, label, suffix = "" }) {
  return (
    <div className="flex flex-col items-center border-line/70 px-3 py-1 text-center sm:border-e sm:last:border-e-0">
      <span className="display text-2xl text-olive-950 sm:text-3xl">
        {value}
        {suffix}
      </span>
      <span className="mt-1 text-[0.7rem] font-semibold text-ink-soft/75">{label}</span>
    </div>
  );
}

/** بطاقة خدمة محسّنة بصور للرجال فقط */
function RichServiceCard({ service, locale, image }) {
  const d = dict(locale);
  const name = field(service, "name", locale);
  const description = field(service, "short_description", locale);
  const typeLabel = d[`service.type.${service.type}`] || d["service.type.service"];
  const imgUrl = image || service.featured_media?.url || MEN_IMAGES.service1;
  const isLocalApi = /^https?:\/\/(localhost|127\.0\.0\.1)/.test(imgUrl);

  return (
    <Link
      href={`/services/${service.slug}`}
      className="group relative flex flex-col overflow-hidden rounded-[24px] border border-line/60 bg-white shadow-card transition-all duration-500 hover:shadow-[0_25px_50px_-12px_rgba(20,23,15,0.25)] hover:-translate-y-[8px] press-shrink"
    >
      <div
        className="absolute inset-0 bg-gradient-to-tr from-gold/20 to-vermilion/10 opacity-0 group-hover:opacity-100 transition-opacity duration-500"
      />
      <div className="relative h-48 overflow-hidden">
        <Image
          src={imgUrl}
          alt={pick(locale, service.featured_media?.alt_ar, service.featured_media?.alt_en) || name}
          fill
          unoptimized={isLocalApi}
          sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 25vw"
          className="object-cover transition-transform duration-700 group-hover:scale-110"
        />
        <div className="absolute inset-0 bg-gradient-to-t from-black/40 via-transparent to-transparent" />
        <span className="absolute start-3 top-3 rounded-full bg-olive-950/90 px-2.5 py-1 text-[0.65rem] font-bold text-paper backdrop-blur">
          {typeLabel}
        </span>
      </div>

      <div className="flex flex-1 flex-col p-6">
        <div className="mb-2 flex items-center gap-2">
          <span className="badge badge-neutral">{typeLabel}</span>
          {service.is_featured ? (
            <span className="badge badge-gold animate-pulse">{d["common.featured"]}</span>
          ) : null}
        </div>
        <h3 className="display text-lg leading-snug text-olive-950 group-hover:text-vermilion transition-colors">{name}</h3>
        {description ? (
          <p className="mt-3 line-clamp-2 flex-1 text-sm leading-6 text-ink-soft">{description}</p>
        ) : (
          <div className="flex-1" />
        )}

        <div className="mt-6 flex items-end justify-between gap-3 border-t border-line/70 pt-4">
          <div>
            <div className="text-[0.65rem] font-bold uppercase tracking-widest text-ink-soft/60">
              {d["service.priceLabel"]}
            </div>
            <div className="text-lg font-extrabold text-vermilion">
              {formatPrice(service.price_ils, locale)}
            </div>
          </div>
          {service.is_bookable && service.duration_minutes ? (
            <div className="text-end text-xs text-ink-soft">
              <div className="font-bold text-olive-900">
                {formatDuration(service.duration_minutes, locale)}
              </div>
              <div className="text-ink-soft/60">{d["cta.bookThis"]}</div>
            </div>
          ) : null}
        </div>
      </div>
    </Link>
  );
}

/** بطاقة حزمة بصور للرجال فقط */
function RichPackageCard({ pkg, locale, image }) {
  const d = dict(locale);
  const name = field(pkg, "name", locale);
  const description = field(pkg, "short_description", locale);
  const imgUrl = image || pkg.featured_media?.url || MEN_IMAGES.package1;
  const isLocalApi = /^https?:\/\/(localhost|127\.0\.0\.1)/.test(imgUrl);

  return (
    <Link
      href={`/services/${pkg.slug}`}
      className="group relative flex flex-col overflow-hidden rounded-[24px] border border-white/10 bg-white/[0.04] p-7 transition-all hover:border-gold/60 hover:bg-white/[0.10] hover:-translate-y-[6px] press-shrink"
    >
      <div
        aria-hidden="true"
        className="absolute inset-0 opacity-20"
        style={{
          backgroundImage:
            "radial-gradient(circle at 30% 20%, rgba(185,150,67,0.3), transparent 45%), radial-gradient(circle at 75% 80%, rgba(200,56,36,0.25), transparent 40%)",
        }}
      />
      <div className="relative h-44 overflow-hidden rounded-[20px] border border-white/15 bg-white/[0.05] mb-5">
        <Image
          src={imgUrl}
          alt={name}
          fill
          unoptimized={isLocalApi}
          sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 33vw"
          className="object-cover transition-transform duration-700 group-hover:scale-110"
        />
      </div>

      <div className="flex flex-col gap-3">
        <div className="flex items-start justify-between gap-3">
          <span className="badge badge-gold">{d["service.type.package"]}</span>
          <span className="text-end text-2xl font-extrabold text-gold-soft">
            {formatPrice(pkg.price_ils, locale)}
          </span>
        </div>
        <h3 className="display text-xl text-paper">{name}</h3>
        <p className="mt-2 flex-1 text-sm leading-7 text-paper/75 line-clamp-3">{description}</p>
        <div className="mt-auto pt-6 flex items-center justify-between border-t border-white/10 text-xs font-semibold text-paper/60">
          <span>{formatDuration(pkg.duration_minutes, locale)}</span>
          <span className="inline-flex items-center gap-1.5 text-gold transition group-hover:gap-2 group">
            {d["cta.bookThis"]}
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true" className="rtl:rotate-180 transition-transform group-hover:translate-x-1">
              <path d="M5 12h14m0 0-5-5m5 5-5 5" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round" />
            </svg>
          </span>
        </div>
      </div>
    </Link>
  );
}

export default async function HomePage() {
  const locale = await getLocale();
  const d = dict(locale);

  const [homeResult, branchesResult] = await Promise.all([
    apiGet("/home", { locale }),
    apiGet("/branches", { locale }),
  ]);

  const home = requireApiData(homeResult, "home");
  const hero = home.hero || {};
  const branches = branchesResult.ok ? branchesResult.data || [] : [];
  const stats = home.stats || {};
  const title =
    pick(locale, hero.title_ar, hero.title_en) || d["meta.home.title"];
  const subtitle = pick(locale, hero.subtitle_ar, hero.subtitle_en) || d["meta.home.description"];
  const primaryLabel =
    pick(locale, hero.primary_cta_label_ar, hero.primary_cta_label_en) || d["cta.book"];
  const secondaryLabel =
    pick(locale, hero.secondary_cta_label_ar, hero.secondary_cta_label_en) ||
    d["cta.viewServices"];
  const eyebrow = pick(locale, hero.eyebrow_ar, hero.eyebrow_en) || d["home.eyebrow"];

  return (
    <>
      {/* تدرج لوني متحرك في خلفية الصفحة */}
      <div
        className="fixed inset-0 -z-10 overflow-hidden pointer-events-none"
        style={{
          background: `
            radial-gradient(circle at 10% 20%, rgba(185,150,67,0.15), transparent 25%),
            radial-gradient(circle at 90% 80%, rgba(200,56,36,0.1), transparent 25%),
            radial-gradient(circle at 50% 10%, rgba(11,33,24,0.08), transparent 25%)
          `,
        }}
      />

      {hero.is_active !== false ? (
        <section className="relative overflow-hidden border-b border-line/70 bg-[#f7f2e6]">
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -top-60 -left-20 h-[700px] w-[700px] rounded-full bg-gold/8 blur-[120px] sm:h-[800px] sm:w-[800px] animate-pulse"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -bottom-40 -right-20 h-[500px] w-[500px] rounded-full bg-vermilion/8 blur-[100px] sm:h-[600px] sm:w-[600px] animate-pulse"
            style={{ animationDelay: "2s" }}
          />
          <div className="mx-auto grid max-w-7xl items-center gap-12 px-4 py-20 sm:px-6 sm:py-28 lg:grid-cols-[1.15fr_0.9fr] lg:py-32">
            <div className="fade-up">
              <span className="inline-flex items-center gap-2 rounded-full border border-olive-900/15 bg-white/70 px-3.5 py-1.5 text-[0.72rem] font-bold text-olive-900 backdrop-blur shadow-sm">
                <span className="h-2 w-2 animate-pulse rounded-full bg-vermilion" />
                {d["home.hero.badge"]}
              </span>

              <p className="eyebrow mt-6">{eyebrow}</p>
              <h1 className="display mt-4 max-w-xl text-balance text-[2.8rem] leading-[1.08] text-olive-950 sm:text-7xl font-extrabold tracking-tight">
                {title}
              </h1>
              <p className="lede mt-6 text-lg leading-relaxed text-ink-soft/90">
                {subtitle}
              </p>

              <div className="mt-10 flex flex-wrap items-center gap-5">
                <Link
                  href={hero.primary_cta_url || "/book"}
                  className="btn btn-accent px-8 py-4 text-base font-extrabold shadow-[0_20px_40px_-16px_rgba(200,56,36,0.7)] hover:-translate-y-[4px] hover:shadow-[0_30px_60px_-20px_rgba(200,56,36,0.8)] transition-all"
                >
                  {primaryLabel}
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true" className="rtl:rotate-180 transition-transform group-hover:translate-x-1 group">
                    <path d="M5 12h14m0 0-5-5m5 5-5 5" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round" />
                  </svg>
                </Link>
                <Link
                  href={hero.secondary_cta_url || "/services"}
                  className="btn btn-ghost px-8 py-4 text-base font-bold border border-line/80 hover:bg-gold/10 hover:border-gold/50 transition-all"
                >
                  {secondaryLabel}
                </Link>
              </div>

              <div className="mt-12 flex w-fit max-w-full items-center gap-3 p-4 rounded-full bg-white/80 backdrop-blur-xl border border-white/40 shadow-card">
                <div className="flex items-center gap-2 p-2 rounded-full bg-white/60 backdrop-blur border border-white/50">
                  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" aria-hidden="true" className="text-olive-700">
                    <path d="m5 13 4 4L19 7" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round" />
                  </svg>
                  <span className="text-sm font-semibold text-ink-soft/80">{d["home.hero.trust"]}</span>
                </div>
              </div>
            </div>

            <div className="relative mx-auto w-full max-w-md lg:max-w-none">
              <Seal className="absolute -top-4 -start-4 z-20 hidden sm:grid" />
              <div className="absolute -inset-2 rotate-3 rounded-[28px] border border-olive-900/15 bg-white/30" aria-hidden="true" />
              <div className="relative overflow-hidden rounded-[28px] border border-olive-900/20 bg-olive-900 shadow-[0_30px_60px_-20px_rgba(0,0,0,0.5)]">
                <div className="relative aspect-[4/3] sm:aspect-[5/4]">
                  <Image
                    src={MEN_IMAGES.hero}
                    alt={pick(locale, "حلاقة لحية رجالية احترافية في قصّة ستوديو", "Professional men's beard trim at Qasah Studio")}
                    fill
                    preload
                    loading="eager"
                    fetchPriority="high"
                    sizes="(max-width: 1024px) 92vw, 44vw"
                    className="object-cover"
                  />
                  <div
                    aria-hidden="true"
                    className="absolute inset-0 bg-gradient-to-t from-olive-950/70 via-olive-950/10 to-transparent"
                  />
                </div>
                <div className="absolute inset-x-4 bottom-4 flex items-center justify-between gap-3 rounded-2xl border border-white/15 bg-olive-950/90 px-4 py-3 backdrop-blur shadow-sm">
                  <div>
                    <div className="text-[0.6rem] font-bold uppercase tracking-[0.2em] text-gold">
                      {pick(locale, "رام الله · نابلس", "Ramallah · Nablus")}
                    </div>
                    <div className="text-sm font-bold text-paper">
                      {d["service.bookNote"]}
                    </div>
                  </div>
                  <div className="text-end">
                    <div className="display text-2xl text-gold-soft">4.9</div>
                    <div className="text-[0.6rem] text-paper/60">{d["home.stats.rating"]}</div>
                  </div>
                </div>
              </div>
              {/* صورة عائمة متداخلة — لحظة حركة واحدة مقصودة */}
              <div className="absolute top-1/4 -end-7 hidden w-40 rotate-[3deg] overflow-hidden rounded-2xl border-4 border-white shadow-lift sm:block">
                <div className="relative aspect-[4/3]">
                  <Image
                    src={MEN_IMAGES.service2}
                    alt=""
                    fill
                    sizes="176px"
                    className="object-cover"
                  />
                </div>
              </div>
              {/* شارة تقييم زجاجية */}
              <div className="absolute -top-4 end-4 flex items-center gap-2 rounded-full border border-white/60 bg-white/90 px-3.5 py-2 shadow-lift backdrop-blur">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" className="text-gold">
                  <path d="m12 2.5 2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4 6.1 20.5l1.2-6.5L2.5 9.4l6.6-.9 2.9-6Z" />
                </svg>
                <span className="text-sm font-extrabold text-olive-950">4.9</span>
                <span className="text-[0.65rem] font-semibold text-ink-soft">{d["home.stats.rating"]}</span>
              </div>
            </div>
          </div>
        </section>
      ) : null}

      <section className="border-b border-line/70 bg-[#fcf9f1] py-10 sm:py-12">
        <div className="mx-auto grid max-w-5xl grid-cols-2 gap-y-4 px-4 py-1 sm:grid-cols-4 sm:px-6">
          <Stat value={formatNumber(stats.branches_count ?? 2, locale)} label={d["home.stats.branches"]} suffix="+" />
          <Stat value={formatNumber(stats.barbers_count ?? 4, locale)} label={d["home.stats.barbers"]} />
          <Stat value={formatNumber(stats.services_count ?? 8, locale)} label={d["home.stats.services"]} />
          <Stat value="4.9" label={d["home.stats.rating"]} suffix="/5" />
        </div>
      </section>

      <Marquee locale={locale} />

      {/* قسم الخدمات بصور للرجال */}
      <section className="mx-auto max-w-6xl px-4 py-24 sm:px-6 sm:py-28">
        <Reveal>
          <SectionHeading
            eyebrow={d["home.services.eyebrow"]}
            title={d["home.services.title"]}
            subtitle={d["home.services.subtitle"]}
            action={
              <Link href="/services" className="btn btn-ghost btn-sm">
                {d["cta.viewAll"]}
              </Link>
            }
          />
        </Reveal>
        <Stagger baseDelay={40} step={60}>
          <div className="mt-12 grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
            {(home.top_services || []).map((service) => (
              <RichServiceCard key={service.id} service={service} locale={locale} image={serviceImageFor(service.slug)} />
            ))}
          </div>
        </Stagger>
      </section>

      {/* قسم الباقات بصور للرجال */}
      {(home.featured_packages || []).length ? (
        <section className="relative overflow-hidden bg-olive-950 py-24 text-paper sm:py-28">
          <div
            aria-hidden="true"
            className="pointer-events-none absolute inset-0 opacity-20"
            style={{
              backgroundImage:
                "radial-gradient(circle at 12% 20%, rgba(185,150,67,0.25), transparent 40%), radial-gradient(circle at 88% 80%, rgba(200,56,36,0.2), transparent 40%)",
            }}
          />
          <div className="relative mx-auto max-w-6xl px-4 sm:px-6">
            <Reveal>
              <SectionHeading
                tone="dark"
                eyebrow={d["home.packages.eyebrow"]}
                title={d["home.packages.title"]}
                subtitle={d["home.packages.subtitle"]}
              />
            </Reveal>
            <Stagger baseDelay={60} step={60}>
              <div className="mt-14 grid gap-8 sm:grid-cols-2 lg:grid-cols-3">
                {home.featured_packages.map((pkg) => (
                  <RichPackageCard
                    key={pkg.id}
                    pkg={pkg}
                    locale={locale}
                    image={pkg.slug?.includes("groom") ? MEN_IMAGES.package2 : MEN_IMAGES.package1}
                  />
                ))}
              </div>
            </Stagger>
          </div>
        </section>
      ) : null}

      {/* قسم لماذا نحن */}
      <section className="mx-auto max-w-6xl px-4 py-24 sm:px-6 sm:py-28">
        <div className="grid gap-12 lg:grid-cols-[0.85fr_1.15fr]">
          <div>
            <Ornament className="mb-6 text-olive-900" />
            <h2 className="display text-3xl text-olive-950 sm:text-4xl font-extrabold tracking-tight">
              {d["home.why.title"]}
            </h2>
            <p className="lede mt-5 text-lg leading-relaxed text-ink-soft/90">
              {pick(
                locale,
                "نؤمن أن الحلاقة الجيدة تبدأ بالإنصات — ثم التفاصيل. هذا ما نلتزم به في كل كرسي.",
                "A good cut starts with listening — then the details. That's what every chair promises."
              )}
            </p>
          </div>
          <Reveal delay={60}>
            <div className="grid gap-px overflow-hidden rounded-[24px] border border-line bg-line sm:grid-cols-2">
              {[1, 2, 3, 4].map((index) => (
                <div key={index} className="bg-[#fcf9f1] p-7 hover:bg-gold/10 transition-all duration-300 hover:shadow-[0_20px_40px_-10px_rgba(20,23,15,0.05)] group">
                  <div className="mb-5 flex items-center gap-3">
                    <div className="w-10 h-10 rounded-xl bg-gold/10 flex items-center justify-center text-vermilion-dark group-hover:bg-vermilion group-hover:text-white transition-colors">
                      <span className="text-sm font-extrabold">0{index}</span>
                    </div>
                    <span className="h-px flex-1 bg-line" />
                  </div>
                  <h3 className="text-base font-extrabold text-olive-950 group-hover:text-vermilion transition-colors">
                    {d[`home.why.${index}.title`]}
                  </h3>
                  <p className="mt-3 text-sm leading-7 text-ink-soft line-clamp-2">
                    {d[`home.why.${index}.text`]}
                  </p>
                </div>
              ))}
            </div>
          </Reveal>
        </div>
      </section>

      {/* الفروع */}
      {branches.length ? (
        <section className="border-y border-line/70 bg-[#f8f3e8] py-24 sm:py-28">
          <div className="mx-auto max-w-6xl px-4 sm:px-6">
            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-6 mb-12">
              <div>
                <Reveal>
                  <SectionHeading
                    eyebrow={d["home.branches.eyebrow"]}
                    title={d["home.branches.title"]}
                    subtitle={d["home.branches.subtitle"]}
                  />
                </Reveal>
              </div>
              <div className="flex gap-3">
                <Link href="/book" className="btn btn-accent">
                  {d["nav.book"]}
                </Link>
              </div>
            </div>
            <Stagger baseDelay={40} step={50}>
              <div className="mt-10 grid gap-8 sm:grid-cols-2 lg:grid-cols-2">
                {branches.map((branch) => (
                  <BranchCard key={branch.id} branch={branch} locale={locale} className="hover-lift press-shrink" />
                ))}
              </div>
            </Stagger>
          </div>
        </section>
      ) : null}

      {/* المراجعات بصور للرجال */}
      <section className="mx-auto max-w-6xl px-4 py-24 sm:px-6 sm:py-28">
        <Reveal>
          <SectionHeading
            eyebrow={pick(locale, "آراء الزبائن", "Guest words")}
            title={d["home.reviews.title"]}
          />
        </Reveal>
        <Stagger baseDelay={40} step={60}>
          <div className="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            {[1, 2, 3].map((index) => (
              <figure key={index} className="card card-pad hover-lift press-shrink relative overflow-hidden">
                <div
                  className="absolute top-0 right-0 w-24 h-24 bg-gold/5 rounded-full blur-[60px] -z-10"
                />
                <div className="mb-5 flex gap-1 text-gold" aria-label="5/5">
                  {[0, 1, 2, 3, 4].map((star) => (
                    <svg key={star} width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                      <path d="m12 2.5 2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4 6.1 20.5l1.2-6.5L2.5 9.4l6.6-.9 2.9-6Z" />
                    </svg>
                  ))}
                </div>
                <blockquote className="text-sm leading-7 text-ink-soft line-clamp-3 italic">
                  “{d[`home.reviews.${index}.text`]}”
                </blockquote>
                <figcaption className="mt-6 flex items-center gap-4">
                  <Image
                    src={MEN_IMAGES[`review${index}`]}
                    alt={d[`home.reviews.${index}.author`]}
                    width={48}
                    height={48}
                    sizes="48px"
                    className="h-12 w-12 rounded-full object-cover border-2 border-gold/20 shadow-sm"
                  />
                  <div>
                    <div className="text-sm font-extrabold text-olive-950">
                      {d[`home.reviews.${index}.author`]}
                    </div>
                    <div className="text-[0.62rem] text-ink-soft/60">
                      {pick(locale, " زبون", "Client")}
                    </div>
                  </div>
                </figcaption>
              </figure>
            ))}
          </div>
        </Stagger>
      </section>

      {/* المدونة بصور للرجال */}
      {(home.latest_posts || []).length ? (
        <section className="mx-auto max-w-6xl px-4 py-24 sm:px-6 sm:py-28">
          <Reveal>
            <SectionHeading
              eyebrow={d["home.journal.eyebrow"]}
              title={d["home.journal.title"]}
              subtitle={d["home.journal.subtitle"]}
              action={
                <Link href="/blog" className="btn btn-ghost btn-sm">
                  {d["cta.viewAll"]}
                </Link>
              }
            />
          </Reveal>
          <Stagger baseDelay={40} step={50}>
            <div className="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
              {home.latest_posts.map((post, idx) => (
                <PostCard key={post.id} post={post} locale={locale} image={MEN_IMAGES[`blog${idx + 1}`] || MEN_IMAGES.blog1} />
              ))}
            </div>
          </Stagger>
        </section>
      ) : null}

      {/* CTA نهائي */}
      <section className="mx-auto max-w-6xl px-4 py-28 sm:px-6 sm:py-32">
        <div className="relative overflow-hidden rounded-[32px] bg-gradient-to-br from-olive-900 to-vermilion/90 px-6 py-16 text-center text-white sm:px-12 sm:py-24">
          <div
            aria-hidden="true"
            className="absolute inset-0 opacity-30"
            style={{
              backgroundImage:
                "radial-gradient(circle at 15% 20%, rgba(255,255,255,0.2), transparent 40%), radial-gradient(circle at 85% 80%, rgba(0,0,0,0.2), transparent 40%)",
            }}
          />
          <Reveal className="relative mx-auto max-w-2xl">
            <h2 className="display text-3xl sm:text-4xl font-extrabold tracking-tight">
              {d["home.cta.title"]}
            </h2>
            <p className="mt-4 text-sm leading-7 text-white/80 max-w-xl mx-auto">
              {d["home.cta.text"]}
            </p>
            <div className="mt-10 flex flex-wrap justify-center gap-4">
              <Link href="/book" className="btn btn-accent px-10 py-4 text-base font-bold shadow-[0_20px_40px_-16px_rgba(200,56,36,0.6)] hover:-translate-y-[3px] hover:shadow-[0_35px_70px_-25px_rgba(200,56,36,0.8)] transition-all">
                {d["cta.book"]}
              </Link>
              <Link href="/contact" className="btn btn-ghost px-10 py-4 text-base font-bold border border-white/30 hover:bg-white/10 transition-all">
                {d["nav.contact"]}
              </Link>
            </div>
          </Reveal>
        </div>
      </section>
    </>
  );
}

