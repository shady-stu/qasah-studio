import Link from "next/link";
import { dict } from "@/lib/dictionary";
import { field, pick } from "@/lib/locale";

function Column({ title, links, locale }) {
  const activeLinks = links?.filter((link) => link.is_active !== false) || [];
  if (!activeLinks.length) return null;
  return (
    <div>
      <h3 className="mb-3 text-[0.7rem] font-bold uppercase tracking-[0.2em] text-gold">
        {title}
      </h3>
      <ul className="space-y-2 text-sm">
        {activeLinks.map((link) => (
          <li key={link.id ?? link.url}>
            <Link
              href={link.url || "/"}
              target={link.target === "blank" ? "_blank" : undefined}
              rel={link.target === "blank" ? "noopener noreferrer" : undefined}
              className="text-paper/70 transition hover:text-paper"
            >
              {field(link, "label", locale)}
            </Link>
          </li>
        ))}
      </ul>
    </div>
  );
}

export default function Footer({ site, locale }) {
  const d = dict(locale);
  const brand = site?.settings?.brand;
  const contact = site?.settings?.contact;
  const footerText = site?.settings?.footer;

  const quick = site?.navigation?.footer_quick ?? [
    { url: "/services", label_ar: "الخدمات", label_en: "Services" },
    { url: "/blog", label_ar: "المدوّنة", label_en: "Journal" },
    { url: "/book", label_ar: "احجز الآن", label_en: "Book now" },
    { url: "/contact", label_ar: "تواصل", label_en: "Contact" },
  ];
  const legal = site?.navigation?.footer_legal ?? [
    { url: "/privacy", label_ar: "سياسة الخصوصية", label_en: "Privacy" },
    { url: "/terms", label_ar: "الشروط والأحكام", label_en: "Terms" },
  ];

  const name = pick(locale, brand?.name_ar, brand?.name_en) || d["brand.name"];
  const about =
    pick(locale, footerText?.about_ar, footerText?.about_en) ||
    pick(locale, brand?.tagline_ar, brand?.tagline_en) ||
    d["brand.tagline"];
  const copyright =
    pick(locale, footerText?.copyright_ar, footerText?.copyright_en) ||
    `© ${new Date().getFullYear()} ${name}. ${d["footer.rights"]}`;

  const socials = [
    ["instagram_url", "Instagram"],
    ["facebook_url", "Facebook"],
    ["tiktok_url", "TikTok"],
  ].filter(([key]) => contact?.[key]);

  return (
    <footer className="mt-20 bg-olive-950 text-paper">
      <div className="mx-auto max-w-6xl px-4 py-14 sm:px-6">
        <div className="grid gap-10 md:grid-cols-[1.4fr_1fr_1fr_1.2fr]">
          <div>
            <div className="mb-4 flex items-center gap-3">
              {brand?.logo?.url ? (
                <img
                  src={brand.logo.url}
                  alt={name}
                  className="h-12 w-12 rounded-full object-cover ring-1 ring-white/20"
                />
              ) : (
                <span className="grid h-12 w-12 place-items-center rounded-full bg-gold text-olive-950">
                  <span className="display text-2xl leading-none">ق</span>
                </span>
              )}
              <div>
                <div className="display text-xl">{name}</div>
                <div className="text-[0.65rem] font-semibold uppercase tracking-[0.2em] text-paper/50">
                  {pick(locale, brand?.tagline_ar, brand?.tagline_en)}
                </div>
              </div>
            </div>
            <p className="max-w-sm text-sm leading-7 text-paper/65">{about}</p>
            <div className="mt-5 flex flex-wrap gap-2">
              {socials.map(([key, label]) => (
                <a
                  key={key}
                  href={contact[key]}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="rounded-full border border-white/20 px-3 py-1 text-xs font-semibold text-paper/75 transition hover:border-gold hover:text-gold"
                >
                  {label}
                </a>
              ))}
            </div>
          </div>

          <Column title={d["footer.explore"]} links={quick} locale={locale} />

          <Column title={d["footer.legal"]} links={legal} locale={locale} />

          <div>
            <h3 className="mb-3 text-[0.7rem] font-bold uppercase tracking-[0.2em] text-gold">
              {d["footer.contact"]}
            </h3>
            <ul className="space-y-2.5 text-sm text-paper/70">
              {contact?.phone && (
                <li>
                  <a href={`tel:${contact.phone}`} dir="ltr" className="hover:text-paper">
                    {contact.phone}
                  </a>
                </li>
              )}
              {contact?.whatsapp && (
                <li>
                  <a
                    href={`https://wa.me/${contact.whatsapp.replace(/[^\d]/g, "")}`}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="hover:text-paper"
                  >
                    WhatsApp
                  </a>
                </li>
              )}
              {contact?.email && (
                <li>
                  <a href={`mailto:${contact.email}`} className="hover:text-paper">
                    {contact.email}
                  </a>
                </li>
              )}
              <li className="pt-2 text-xs text-paper/45">{d["footer.bookNote"]}</li>
            </ul>
          </div>
        </div>

        <div className="mt-12 flex flex-col items-start justify-between gap-4 border-t border-white/10 pt-6 text-xs text-paper/45 sm:flex-row sm:items-center">
          <p>{copyright}</p>
          <div className="flex items-center gap-4">
            <Link href="/admin/login" className="transition hover:text-paper/80">
              {d["nav.admin"]}
            </Link>
            <span aria-hidden="true">·</span>
            <span>{pick(locale, "رام الله — نابلس", "Ramallah — Nablus")}</span>
          </div>
        </div>
      </div>
    </footer>
  );
}
