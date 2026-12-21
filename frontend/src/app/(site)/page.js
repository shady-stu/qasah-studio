import Link from "next/link";
import ServiceCard from "@/components/site/ServiceCard";
import PostCard from "@/components/site/PostCard";
import { BranchCard } from "@/components/site/BranchCard";
import Marquee from "@/components/site/Marquee";
import Reveal from "@/components/ui/Reveal";
import {
  ErrorPanel,
  Ornament,
  Seal,
  SectionHeading,
} from "@/components/site/Bits";
import { apiGet } from "@/lib/api";
import { dict } from "@/lib/dictionary";
import { field, pick } from "@/lib/locale";
import { getLocale } from "@/lib/locale-server";
import { formatDuration, formatNumber, formatPrice } from "@/lib/format";

export async function generateMetadata() {
  const locale = await getLocale();
  const d = dict(locale);
  return {
    title: { absolute: d["meta.home.title"] },
    description: d["meta.home.description"],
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

export default async function HomePage() {
  const locale = await getLocale();
  const d = dict(locale);

  const [homeResult, branchesResult] = await Promise.all([
    apiGet("/home", { locale }),
    apiGet("/branches", { locale }),
  ]);

  if (!homeResult.ok || !homeResult.data) {
    return (
      <div className="mx-auto max-w-6xl px-4 py-24 sm:px-6">
        <ErrorPanel locale={locale} retryHref="/" />
      </div>
    );
  }

  const home = homeResult.data;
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
        <section className="paper-texture relative overflow-hidden border-b border-line/70 bg-[#f7f2e6]">
          <div
            aria-hidden="true"
            className="pointer-events-none absolute -end-32 -top-24 h-96 w-96 rounded-full bg-gold/10 blur-3xl"
          />
          <div className="mx-auto grid max-w-6xl items-center gap-12 px-4 py-16 sm:px-6 sm:py-20 lg:grid-cols-[1.06fr_0.94fr] lg:py-24">
            <div className="fade-up">
              <span className="inline-flex items-center gap-2 rounded-full border border-olive-900/15 bg-white/60 px-3.5 py-1.5 text-[0.72rem] font-bold text-olive-900 backdrop-blur">
                <span className="h-2 w-2 animate-pulse rounded-full bg-vermilion" />
                {d["home.hero.badge"]}
              </span>

              <p className="eyebrow mt-6">{eyebrow}</p>
              <h1 className="display mt-3 max-w-xl text-[2.6rem] leading-[1.12] text-olive-950 sm:text-6xl">
                {title}
              </h1>
              <p className="lede mt-5">{subtitle}</p>

              <div className="mt-8 flex flex-wrap items-center gap-3">
                <Link
                  href={hero.primary_cta_url || "/book"}
                  className="btn btn-accent px-6 py-3 text-base"
                >
                  {primaryLabel}
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true" className="rtl:rotate-180">
                    <path d="M5 12h14m0 0-5-5m5 5-5 5" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" />
                  </svg>
                </Link>
                <Link
                  href={hero.secondary_cta_url || "/services"}
                  className="btn btn-ghost px-6 py-3 text-base"
                >
                  {secondaryLabel}
                </Link>
              </div>

              <div className="mt-7 flex items-center gap-2.5 text-xs font-semibold text-ink-soft/75">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" aria-hidden="true" className="text-olive-700">
                  <path d="m5 13 4 4L19 7" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round" />
                </svg>
                {d["home.hero.trust"]}
              </div>
            </div>

            <div className="relative mx-auto w-full max-w-md lg:max-w-none">
              <Seal className="absolute -top-6 -start-4 z-20 hidden sm:grid" />
              <div className="absolute -inset-2 rotate-2 rounded-[28px] border border-olive-900/15 bg-white/30" aria-hidden="true" />
              <div className="relative overflow-hidden rounded-[24px] border border-olive-900/20 bg-olive-900 shadow-lift">
                {hero.media?.url ? (
                  <img
                    src={hero.media.url}
                    alt={pick(locale, hero.media.alt_ar, hero.media.alt_en) || title}
                    className="h-[340px] w-full object-cover sm:h-[430px]"
                  />
                ) : (
                  <div className="relative flex h-[340px] w-full flex-col items-center justify-center gap-3 sm:h-[430px]">
                    <span className="display text-8xl text-gold-soft/80">ق</span>
                    <span className="text-[0.68rem] font-bold uppercase tracking-[0.35em] text-paper/45">
                      Qasah Studio
                    </span>
                  </div>
                )}
                <div className="absolute inset-x-4 bottom-4 flex items-center justify-between gap-3 rounded-2xl border border-white/15 bg-olive-950/80 px-4 py-3 backdrop-blur">
                  <div>
                    <div className="text-[0.62rem] font-bold uppercase tracking-[0.18em] text-gold">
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

      <section className="border-b border-line/70 bg-[#fcf9f1]">
        <div className="mx-auto grid max-w-5xl grid-cols-2 gap-y-6 px-4 py-7 sm:grid-cols-4 sm:px-6">
          <Stat value={formatNumber(stats.branches_count ?? 2, locale)} label={d["home.stats.branches"]} suffix="+" />
          <Stat value={formatNumber(stats.barbers_count ?? 4, locale)} label={d["home.stats.barbers"]} />
          <Stat value={formatNumber(stats.services_count ?? 8, locale)} label={d["home.stats.services"]} />
          <Stat value="4.9" label={d["home.stats.rating"]} suffix="/5" />
        </div>
      </section>

      <Marquee locale={locale} />

      <section className="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-20">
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
        <Reveal delay={90}>
          <div className="mt-9 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            {(home.top_services || []).map((service) => (
              <ServiceCard key={service.id} service={service} locale={locale} />
            ))}
          </div>
        </Reveal>
      </section>

      {(home.featured_packages || []).length ? (
        <section className="relative overflow-hidden bg-olive-950 py-16 text-paper sm:py-20">
          <div
            aria-hidden="true"
            className="pointer-events-none absolute inset-0 opacity-40"
            style={{
              backgroundImage:
                "radial-gradient(circle at 12% 20%, rgba(185,150,67,0.18), transparent 35%), radial-gradient(circle at 88% 80%, rgba(200,56,36,0.16), transparent 40%)",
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
            <Reveal delay={90}>
              <div className="mt-9 grid gap-5 md:grid-cols-3">
              {home.featured_packages.map((pkg) => {
                const name = field(pkg, "name", locale);
                const description = field(pkg, "short_description", locale);
                return (
                  <Link
                    key={pkg.id}
                    href={`/services/${pkg.slug}`}
                    className="group relative flex flex-col overflow-hidden rounded-[18px] border border-white/10 bg-white/[0.04] p-6 transition hover:border-gold/50 hover:bg-white/[0.07]"
                  >
                    <div className="flex items-start justify-between gap-3">
                      <span className="badge badge-gold">{d["service.type.package"]}</span>
                      <span className="text-end text-2xl font-extrabold text-gold-soft">
                        {formatPrice(pkg.price_ils, locale)}
                      </span>
                    </div>
                    <h3 className="display mt-5 text-xl text-paper">{name}</h3>
                    <p className="mt-2 flex-1 text-sm leading-7 text-paper/60">{description}</p>
                    <div className="mt-6 flex items-center justify-between border-t border-white/10 pt-4 text-xs font-semibold text-paper/60">
                      <span>{formatDuration(pkg.duration_minutes, locale)}</span>
                      <span className="inline-flex items-center gap-1.5 text-gold transition group-hover:gap-2.5">
                        {d["cta.bookThis"]}
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true" className="rtl:rotate-180">
                          <path d="M5 12h14m0 0-5-5m5 5-5 5" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" />
                        </svg>
                      </span>
                    </div>
                  </Link>
                );
              })}
              </div>
            </Reveal>
          </div>
        </section>
      ) : null}

      <section className="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-20">
        <div className="grid gap-10 lg:grid-cols-[0.8fr_1.2fr]">
          <div>
            <Ornament className="mb-5 text-olive-900" />
            <h2 className="display text-3xl text-olive-950 sm:text-4xl">
              {d["home.why.title"]}
            </h2>
            <p className="lede mt-4">
              {pick(
                locale,
                "نؤمن أن الحلاقة الجيدة تبدأ بالإنصات — ثم التفاصيل. هذا ما نلتزم به في كل كرسي.",
                "A good cut starts with listening — then the details. That's what every chair promises."
              )}
            </p>
          </div>
          <Reveal delay={90}>
            <div className="grid gap-px overflow-hidden rounded-2xl border border-line bg-line sm:grid-cols-2">
              {[1, 2, 3, 4].map((index) => (
                <div key={index} className="bg-[#fcf9f1] p-6">
                  <div className="mb-3 flex items-center gap-3">
                    <span className="display text-2xl text-vermilion">0{index}</span>
                    <span className="h-px flex-1 bg-line" />
                  </div>
                  <h3 className="text-base font-extrabold text-olive-950">
                    {d[`home.why.${index}.title`]}
                  </h3>
                  <p className="mt-1.5 text-sm leading-7 text-ink-soft">
                    {d[`home.why.${index}.text`]}
                  </p>
                </div>
              ))}
            </div>
          </Reveal>
        </div>
      </section>

      {branches.length ? (
        <section className="border-y border-line/70 bg-[#f8f3e8] py-16 sm:py-20">
          <div className="mx-auto max-w-6xl px-4 sm:px-6">
            <Reveal>
              <SectionHeading
                eyebrow={d["home.branches.eyebrow"]}
                title={d["home.branches.title"]}
                subtitle={d["home.branches.subtitle"]}
              />
            </Reveal>
            <Reveal delay={90}>
              <div className="mt-9 grid gap-6 md:grid-cols-2">
                {branches.map((branch) => (
                  <BranchCard key={branch.id} branch={branch} locale={locale} />
                ))}
              </div>
            </Reveal>
          </div>
        </section>
      ) : null}

      <section className="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-20">
        <Reveal>
          <SectionHeading
            eyebrow={pick(locale, "آراء الزبائن", "Guest words")}
            title={d["home.reviews.title"]}
          />
        </Reveal>
        <Reveal delay={90}>
          <div className="mt-9 grid gap-5 md:grid-cols-3">
            {[1, 2, 3].map((index) => (
            <figure key={index} className="card card-pad">
              <div className="mb-3 flex gap-1 text-gold" aria-label="5/5">
                {[0, 1, 2, 3, 4].map((star) => (
                  <svg key={star} width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="m12 2.5 2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4 6.1 20.5l1.2-6.5L2.5 9.4l6.6-.9 2.9-6Z" />
                  </svg>
                ))}
              </div>
              <blockquote className="text-sm leading-7 text-ink-soft">
                “{d[`home.reviews.${index}.text`]}”
              </blockquote>
              <figcaption className="mt-4 flex items-center gap-2.5 text-xs font-bold text-olive-900">
                <span className="grid h-8 w-8 place-items-center rounded-full bg-olive-100 text-olive-800">
                  {d[`home.reviews.${index}.author`].charAt(0)}
                </span>
                {d[`home.reviews.${index}.author`]}
              </figcaption>
            </figure>
          ))}
          </div>
        </Reveal>
      </section>

      {(home.latest_posts || []).length ? (
        <section className="mx-auto max-w-6xl px-4 pb-16 sm:px-6 sm:pb-20">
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
          <Reveal delay={90}>
            <div className="mt-9 grid gap-5 md:grid-cols-3">
              {home.latest_posts.map((post) => (
                <PostCard key={post.id} post={post} locale={locale} />
              ))}
            </div>
          </Reveal>
        </section>
      ) : null}

      <section className="mx-auto max-w-6xl px-4 pb-20 sm:px-6">
        <div className="relative overflow-hidden rounded-[26px] bg-olive-900 px-6 py-12 text-center text-paper sm:px-12">
          <div
            aria-hidden="true"
            className="absolute inset-0 opacity-60"
            style={{
              backgroundImage:
                "radial-gradient(circle at 15% 20%, rgba(200,56,36,0.25), transparent 40%), radial-gradient(circle at 85% 85%, rgba(185,150,67,0.25), transparent 40%)",
            }}
          />
          <Reveal className="relative mx-auto max-w-2xl">
            <h2 className="display text-3xl text-paper sm:text-4xl">{d["home.cta.title"]}</h2>
            <p className="mt-3 text-sm leading-7 text-paper/70">{d["home.cta.text"]}</p>
            <div className="mt-7 flex flex-wrap justify-center gap-3">
              <Link href="/book" className="btn btn-accent px-6 py-3">
                {d["cta.book"]}
              </Link>
              <Link href="/contact" className="btn btn-light px-6 py-3">
                {d["nav.contact"]}
              </Link>
            </div>
          </Reveal>
        </div>
      </section>
    </>
  );
}
