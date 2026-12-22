import Link from "next/link";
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

/** Pure CSS placeholder image when no media is set. */
function PlaceholderImage({ label, className = "", aspect = "4/3" }) {
  return (
    <div
      className={`relative overflow-hidden rounded-[20px] bg-gradient-to-br from-olive-50 to-paper-2 border border-line/60 ${className}`}
      style={{ aspectRatio: aspect }}
      aria-hidden="true"
    >
      <div className="absolute inset-0 opacity-100" style={{
        backgroundImage:
          "radial-gradient(circle at 30% 20%, rgba(185,150,67,0.12), transparent 45%), radial-gradient(circle at 75% 80%, rgba(200,56,36,0.10), transparent 40%)",
      }} />
      <div className="absolute bottom-4 start-4 flex flex-col">
        <span className="text-[0.6rem] font-bold uppercase tracking-[0.25em] text-paper/50 backdrop-blur-sm px-2 py-1 rounded-full bg-white/40">
          {label}
        </span>
      </div>
    </div>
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
      {hero.is_active !== false ? (
        <section className="relative overflow-hidden border-b border-line/70 bg-[#f7f2e6]">
          {/* Decorative blobs */}
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -top-48 -left-48 h-[560px] w-[560px] rounded-full bg-gold/10 blur-[100px] sm:h-[640px] sm:w-[640px]"
          />
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -bottom-40 -right-40 h-[400px] w-[400px] rounded-full bg-vermilion/10 blur-[80px] sm:h-[480px] sm:w-[480px]"
          />
          <div className="mx-auto grid max-w-7xl items-center gap-10 px-4 py-16 sm:px-6 sm:py-24 lg:grid-cols-[1.15fr_0.9fr] lg:py-28">
            <div className="fade-up">
              <span className="inline-flex items-center gap-2 rounded-full border border-olive-900/15 bg-white/70 px-3.5 py-1.5 text-[0.72rem] font-bold text-olive-900 backdrop-blur shadow-sm">
                <span className="h-2 w-2 animate-pulse rounded-full bg-vermilion" />
                {d["home.hero.badge"]}
              </span>

              <p className="eyebrow mt-6">{eyebrow}</p>
              <h1 className="display mt-4 max-w-xl text-[2.7rem] leading-[1.1] text-olive-950 sm:text-7xl">
                {title}
              </h1>
              <p className="lede mt-6 text-lg leading-relaxed">
                {subtitle}
              </p>

              <div className="mt-10 flex flex-wrap items-center gap-4">
                <Link
                  href={hero.primary_cta_url || "/book"}
                  className="btn btn-accent px-7 py-3.5 text-base font-extrabold shadow-lift hover:-translate-y-1 hover:shadow-[0_20px_40px_-16px_rgba(200,56,36,0.8)]"
                >
                  {primaryLabel}
                  <svg width="17" height="17" viewBox="0 0 24 24" fill="none" aria-hidden="true" className="rtl:rotate-180 transition-transform group-hover:translate-x-1 group">
                    <path d="M5 12h14m0 0-5-5m5 5-5 5" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round" />
                  </svg>
                </Link>
                <Link
                  href={hero.secondary_cta_url || "/services"}
                  className="btn btn-ghost px-7 py-3.5 text-base font-bold border border-line/80 hover:bg-gold/10 hover:border-gold/50"
                >
                  {secondaryLabel}
                </Link>
              </div>

              <div className="mt-10 flex items-center gap-2.5 text-xs font-semibold text-ink-soft/75">
                <div className="flex items-center gap-2 p-1.5 rounded-full bg-white/60 backdrop-blur border border-white/40">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true" className="text-olive-700">
                    <path d="m5 13 4 4L19 7" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round" />
                  </svg>
                  <span>{d["home.hero.trust"]}</span>
                </div>
              </div>
            </div>

            <div className="relative mx-auto w-full max-w-md lg:max-w-none">
              <Seal className="absolute -top-4 -start-4 z-20 hidden sm:grid" />
              <div className="absolute -inset-2 rotate-3 rounded-[28px] border border-olive-900/15 bg-white/30" aria-hidden="true" />
              <div className="relative overflow-hidden rounded-[24px] border border-olive-900/20 bg-olive-900 shadow-lift">
                {hero.media?.url ? (
                  <img
                    src={hero.media.url}
                    alt={pick(locale, hero.media.alt_ar, hero.media.alt_en) || title}
                    className="h-[360px] w-full object-cover sm:h-[450px]"
                  />
                ) : (
                  <div className="relative flex h-[360px] w-full flex-col items-center justify-center gap-4 sm:h-[450px]">
                    <div className="w-24 h-24 rounded-full bg-gradient-to-br from-olive-600 to-vermilion shadow-[0_0_40px_rgba(18,51,38,0.4)]">
                      <span className="display text-4xl text-paper">ق</span>
                    </div>
                    <PlaceholderImage label={pick(locale, "قصّة متقنة", "Considered Cut")} className="absolute inset-0 opacity-40" />
                    <span className="text-[0.7rem] font-bold uppercase tracking-[0.3em] text-paper/50 backdrop-blur">
                      Qasah Studio
                    </span>
                  </div>
                )}
                <div className="absolute inset-x-4 bottom-4 flex items-center justify-between gap-3 rounded-2xl border border-white/15 bg-olive-950/85 px-4 py-3 backdrop-blur shadow-sm">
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
            </div>
          </div>
        </section>
      ) : null}

      <section className="border-b border-line/70 bg-[#fcf9f1] py-8 sm:py-10">
        <div className="mx-auto grid max-w-5xl grid-cols-2 gap-y-4 px-4 py-1 sm:grid-cols-4 sm:px-6">
          <Stat value={formatNumber(stats.branches_count ?? 2, locale)} label={d["home.stats.branches"]} suffix="+" />
          <Stat value={formatNumber(stats.barbers_count ?? 4, locale)} label={d["home.stats.barbers"]} />
          <Stat value={formatNumber(stats.services_count ?? 8, locale)} label={d["home.stats.services"]} />
          <Stat value="4.9" label={d["home.stats.rating"]} suffix="/5" />
        </div>
      </section>

      <Marquee locale={locale} />

      {/* Services grid with richer cards */}
      <section className="mx-auto max-w-6xl px-4 py-20 sm:px-6 sm:py-24">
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
        <Stagger baseDelay={40} step={50}>
          <div className="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            {(home.top_services || []).map((service) => (
              <ServiceCard key={service.id} service={service} locale={locale} className="hover-lift press-shrink" />
            ))}
          </div>
        </Stagger>
      </section>

      {/* Featured packages - rich dark section */}
      {(home.featured_packages || []).length ? (
        <section className="relative overflow-hidden bg-olive-950 py-20 text-paper sm:py-24">
          <div
            aria-hidden="true"
            className="pointer-events-none absolute inset-0 opacity-30"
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
              <div className="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                {home.featured_packages.map((pkg) => {
                  const name = field(pkg, "name", locale);
                  const description = field(pkg, "short_description", locale);
                  return (
                    <Link
                      key={pkg.id}
                      href={`/services/${pkg.slug}`}
                      className="group relative flex flex-col overflow-hidden rounded-[22px] border border-white/10 bg-white/[0.03] p-7 transition-all hover:border-gold/60 hover:bg-white/[0.08] hover:-translate-y-2 press-shrink"
                    >
                      <div className="flex items-start justify-between gap-3">
                        <span className="badge badge-gold">{d["service.type.package"]}</span>
                        <span className="text-end text-2xl font-extrabold text-gold-soft">
                          {formatPrice(pkg.price_ils, locale)}
                        </span>
                      </div>
                      <h3 className="display mt-6 text-xl text-paper">{name}</h3>
                      <p className="mt-3 flex-1 text-sm leading-7 text-paper/60 line-clamp-3">{description}</p>
                      <div className="mt-auto pt-6 flex items-center justify-between border-t border-white/10 text-xs font-semibold text-paper/60">
                        <span>{formatDuration(pkg.duration_minutes, locale)}</span>
                        <span className="inline-flex items-center gap-1.5 text-gold transition group-hover:gap-2 group">
                          {d["cta.bookThis"]}
                          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true" className="rtl:rotate-180 transition-transform group-hover:translate-x-1">
                            <path d="M5 12h14m0 0-5-5m5 5-5 5" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round" />
                          </svg>
                        </span>
                      </div>
                    </Link>
                  );
                })}
              </div>
            </Stagger>
          </div>
        </section>
      ) : null}

      {/* Why us / features - cleaner */}
      <section className="mx-auto max-w-6xl px-4 py-20 sm:px-6 sm:py-24">
        <div className="grid gap-12 lg:grid-cols-[0.85fr_1.15fr]">
          <div>
            <Ornament className="mb-6 text-olive-900" />
            <h2 className="display text-3xl text-olive-950 sm:text-4xl">
              {d["home.why.title"]}
            </h2>
            <p className="lede mt-5 text-lg">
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
                <div key={index} className="bg-[#fcf9f1] p-6 hover:bg-olive-50/50 transition-colors">
                  <div className="mb-4 flex items-center gap-3">
                    <div className="w-8 h-8 rounded-xl bg-gold/10 flex items-center justify-center text-vermilion-dark">
                      <span className="text-sm font-extrabold">0{index}</span>
                    </div>
                    <span className="h-px flex-1 bg-line" />
                  </div>
                  <h3 className="text-base font-extrabold text-olive-950">
                    {d[`home.why.${index}.title`]}
                  </h3>
                  <p className="mt-2 text-sm leading-7 text-ink-soft line-clamp-2">
                    {d[`home.why.${index}.text`]}
                  </p>
                </div>
              ))}
            </div>
          </Reveal>
        </div>
      </section>

      {/* Branches with cards */}
      {branches.length ? (
        <section className="border-y border-line/70 bg-[#f8f3e8] py-20 sm:py-24">
          <div className="mx-auto max-w-6xl px-4 sm:px-6">
            <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-6 mb-10">
              <div>
                <Reveal>
                  <SectionHeading
                    eyebrow={d["home.branches.eyebrow"]}
                    title={d["home.branches.title"]}
                    subtitle={d["home.branches.subtitle"]}
                  />
                </Reveal>
              </div>
              <div className="flex gap-2">
                <Link href="/book" className="btn btn-accent">
                  {d["nav.book"]}
                </Link>
              </div>
            </div>
            <Stagger baseDelay={40} step={50}>
              <div className="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-2">
                {branches.map((branch) => (
                  <BranchCard key={branch.id} branch={branch} locale={locale} className="hover-lift press-shrink" />
                ))}
              </div>
            </Stagger>
          </div>
        </section>
      ) : null}

      {/* Reviews */}
      <section className="mx-auto max-w-6xl px-4 py-20 sm:px-6 sm:py-24">
        <Reveal>
          <SectionHeading
            eyebrow={pick(locale, "آراء الزبائن", "Guest words")}
            title={d["home.reviews.title"]}
          />
        </Reveal>
        <Stagger baseDelay={40} step={60}>
          <div className="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            {[1, 2, 3].map((index) => (
              <figure key={index} className="card card-pad hover-lift press-shrink">
                <div className="mb-4 flex gap-1 text-gold" aria-label="5/5">
                  {[0, 1, 2, 3, 4].map((star) => (
                    <svg key={star} width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                      <path d="m12 2.5 2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4 6.1 20.5l1.2-6.5L2.5 9.4l6.6-.9 2.9-6Z" />
                    </svg>
                  ))}
                </div>
                <blockquote className="text-sm leading-7 text-ink-soft line-clamp-3">
                  “{d[`home.reviews.${index}.text`]}”
                </blockquote>
                <figcaption className="mt-5 flex items-center gap-3">
                  <span className="grid h-9 w-9 place-items-center rounded-full bg-gold text-olive-950">
                    {d[`home.reviews.${index}.author`].charAt(0)}
                  </span>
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

      {/* Latest posts */}
      {(home.latest_posts || []).length ? (
        <section className="mx-auto max-w-6xl px-4 py-20 sm:px-6 sm:py-24">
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
            <div className="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
              {home.latest_posts.map((post) => (
                <PostCard key={post.id} post={post} locale={locale} />
              ))}
            </div>
          </Stagger>
        </section>
      ) : null}

      {/* Final CTA */}
      <section className="mx-auto max-w-6xl px-4 py-24 sm:px-6 sm:py-28">
        <div className="relative overflow-hidden rounded-[28px] bg-olive-900 px-6 py-14 text-center text-paper sm:px-12 sm:py-20">
          <div
            aria-hidden="true"
            className="absolute inset-0 opacity-40"
            style={{
              backgroundImage:
                "radial-gradient(circle at 15% 20%, rgba(200,56,36,0.25), transparent 40%), radial-gradient(circle at 85% 85%, rgba(185,150,67,0.25), transparent 40%)",
            }}
          />
          <Reveal className="relative mx-auto max-w-2xl">
            <h2 className="display text-3xl text-paper sm:text-4xl">{d["home.cta.title"]}</h2>
            <p className="mt-4 text-sm leading-7 text-paper/70">{d["home.cta.text"]}</p>
            <div className="mt-8 flex flex-wrap justify-center gap-4">
              <Link href="/book" className="btn btn-accent px-8 py-3.5 text-base font-bold shadow-lift hover:-translate-y-1">
                {d["cta.book"]}
              </Link>
              <Link href="/contact" className="btn btn-light px-8 py-3.5 text-base font-bold border border-white/20 hover:border-paper">
                {d["nav.contact"]}
              </Link>
            </div>
          </Reveal>
        </div>
      </section>
    </>
  );
}

