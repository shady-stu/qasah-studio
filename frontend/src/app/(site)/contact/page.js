import Link from "next/link";
import ContactForm from "@/components/site/ContactForm";
import { BranchCard } from "@/components/site/BranchCard";
import { ErrorPanel, PageHero } from "@/components/site/Bits";
import { apiGet } from "@/lib/api";
import { dict } from "@/lib/dictionary";
import { pick } from "@/lib/locale";
import { getLocale } from "@/lib/locale-server";

export async function generateMetadata() {
  const locale = await getLocale();
  const d = dict(locale);
  return {
    title: d["contact.title"],
    description: d["contact.subtitle"],
    alternates: { canonical: "/contact" },
  };
}

export default async function ContactPage() {
  const locale = await getLocale();
  const d = dict(locale);
  const [branchesResult, siteResult] = await Promise.all([
    apiGet("/branches", { locale }),
    apiGet("/site", { locale }),
  ]);

  const branches = branchesResult.ok ? branchesResult.data || [] : [];
  const contact = siteResult.data?.settings?.contact || {};
  const socials = [
    ["instagram_url", "Instagram"],
    ["facebook_url", "Facebook"],
    ["tiktok_url", "TikTok"],
  ].filter(([key]) => contact[key]);

  return (
    <>
      <PageHero
        eyebrow={d["contact.eyebrow"]}
        title={d["contact.title"]}
        subtitle={d["contact.subtitle"]}
      >
        <div className="flex flex-wrap gap-3">
          {contact.phone ? (
            <a href={`tel:${contact.phone}`} className="btn btn-primary" dir="ltr">
              {contact.phone}
            </a>
          ) : null}
          {contact.whatsapp ? (
            <a
              href={`https://wa.me/${contact.whatsapp.replace(/[^\d]/g, "")}`}
              target="_blank"
              rel="noopener noreferrer"
              className="btn btn-ghost"
            >
              WhatsApp
            </a>
          ) : null}
        </div>
      </PageHero>

      <section className="mx-auto max-w-6xl px-4 py-12 sm:px-6 sm:py-16">
        <div className="grid items-start gap-8 lg:grid-cols-[1.25fr_0.75fr]">
          {branchesResult.ok ? (
            <ContactForm branches={branches} locale={locale} />
          ) : (
            <ErrorPanel locale={locale} retryHref="/contact" />
          )}

          <aside className="space-y-5">
            <div className="card p-5">
              <h2 className="text-sm font-extrabold text-olive-950">{d["contact.follow"]}</h2>
              <div className="mt-3 space-y-2 text-sm text-ink-soft">
                {contact.email ? (
                  <a href={`mailto:${contact.email}`} className="block hover:text-vermilion">
                    {contact.email}
                  </a>
                ) : null}
                {socials.map(([key, label]) => (
                  <a
                    key={key}
                    href={contact[key]}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="block hover:text-vermilion"
                  >
                    {label}
                  </a>
                ))}
              </div>
            </div>

            <div className="rounded-2xl bg-olive-900 p-5 text-paper">
              <h2 className="text-sm font-extrabold">{pick(locale, "ملاحظة سريعة", "Quick note")}</h2>
              <p className="mt-2 text-xs leading-7 text-paper/70">
                {pick(
                  locale,
                  "للحجز الفوري استخدم صفحة الحجز. للاستفسارات الخاصة بالمناسبات، اكتب لنا وسنعود إليك خلال ساعات العمل.",
                  "For instant appointments use the booking page. For event inquiries, write to us and we'll reply during working hours."
                )}
              </p>
              <Link href="/book" className="btn btn-light btn-sm mt-4">
                {d["cta.book"]}
              </Link>
            </div>
          </aside>
        </div>

        {branches.length ? (
          <div className="mt-14">
            <h2 className="display text-2xl text-olive-950">{d["contact.branches"]}</h2>
            <div className="mt-6 grid gap-5 md:grid-cols-2">
              {branches.map((branch) => (
                <BranchCard key={branch.id} branch={branch} locale={locale} />
              ))}
            </div>
          </div>
        ) : null}
      </section>
    </>
  );
}
