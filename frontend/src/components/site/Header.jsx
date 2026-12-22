import Link from "next/link";
import LocaleToggle from "@/components/site/LocaleToggle";
import NavLink from "@/components/site/NavLink";
import { dict } from "@/lib/dictionary";
import { field, pick } from "@/lib/locale";
import { openStatus } from "@/lib/hours";

const FALLBACK_NAV = [
  { slug: "home", url: "/", label_ar: "الرئيسية", label_en: "Home" },
  { slug: "services", url: "/services", label_ar: "الخدمات", label_en: "Services" },
  { slug: "blog", url: "/blog", label_ar: "المدوّنة", label_en: "Journal" },
  { slug: "about", url: "/about", label_ar: "من نحن", label_en: "About" },
  { slug: "contact", url: "/contact", label_ar: "تواصل", label_en: "Contact" },
];

function BrandMark({ brand, locale, compact = false }) {
  const name = pick(locale, brand?.name_ar, brand?.name_en) || dict(locale)["brand.name"];
  const tagline =
    pick(locale, brand?.tagline_ar, brand?.tagline_en) || dict(locale)["brand.tagline"];

  return (
    <Link href="/" className="group flex items-center gap-3" aria-label={name}>
      {brand?.logo?.url ? (
        <img
          src={brand.logo.url}
          alt={pick(locale, brand.logo.alt_ar, brand.logo.alt_en) || name}
          className="h-11 w-11 rounded-full object-cover ring-1 ring-white/25"
        />
      ) : (
        <span className="grid h-11 w-11 place-items-center rounded-full bg-gold text-olive-950 shadow-inner">
          <span
            className="display text-xl leading-none"
            style={{ fontFamily: "var(--font-display)" }}
          >
            ق
          </span>
        </span>
      )}
      <span className="leading-tight">
        <span className="display block text-lg text-paper">{name}</span>
        {!compact && (
          <span className="block text-[0.66rem] font-semibold uppercase tracking-[0.18em] text-paper/55">
            {tagline}
          </span>
        )}
      </span>
    </Link>
  );
}

export default function Header({ site, locale, branches = [] }) {
  const d = dict(locale);
  const headerItems =
    site?.navigation?.header?.filter((item) => item.is_active !== false) ??
    FALLBACK_NAV;
  const items = headerItems.length ? headerItems : FALLBACK_NAV;
  const brand = site?.settings?.brand;
  const contact = site?.settings?.contact;
  const status = openStatus(branches[0]?.weekly_hours, locale);

  return (
    <header className="sticky top-0 z-40">
      <div className="bg-olive-950 text-paper/80">
        <div className="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-1.5 text-[0.7rem] sm:px-6">
          <div className="flex min-w-0 items-center gap-2.5">
            {status ? (
              <span
                className="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-white/10 bg-white/[0.04] px-2 py-0.5 font-bold"
                data-open={status.open}
              >
                <span
                  className={`h-1.5 w-1.5 rounded-full ${
                    status.open ? "bg-emerald-400 shadow-[0_0_8px_rgba(52,211,153,0.8)]" : "bg-vermilion"
                  }`}
                />
                <span className="truncate">{status.label}</span>
              </span>
            ) : null}
            <span className="hidden truncate sm:inline">{dict(locale)["home.hero.trust"]}</span>
          </div>
          {contact?.phone ? (
            <a
              href={`tel:${contact.phone}`}
              className="hidden font-bold text-gold hover:text-gold-soft sm:inline"
              dir="ltr"
            >
              {contact.phone}
            </a>
          ) : null}
        </div>
      </div>

      <div className="border-b border-olive-900/15 bg-olive-900/95 text-paper shadow-[0_16px_40px_-30px_rgba(0,0,0,0.9)] backdrop-blur supports-[backdrop-filter]:bg-olive-900/85">
        <div className="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
          <BrandMark brand={brand} locale={locale} />

          <nav className="hidden items-center gap-1 lg:flex" aria-label="Primary">
            {items.map((item) => (
              <div key={item.id ?? item.url} className="group relative">
                <NavLink
                  href={item.url || "/"}
                  target={item.target === "blank" ? "_blank" : undefined}
                  rel={item.target === "blank" ? "noopener noreferrer" : undefined}
                  className="inline-flex items-center gap-1 rounded-full px-3 py-2 text-sm font-semibold text-paper/85 transition hover:bg-white/10 hover:text-white"
                >
                  {field(item, "label", locale)}
                  {item.children?.some((child) => child.is_active !== false) ? (
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                      <path d="m6 9 6 6 6-6" stroke="currentColor" strokeWidth="2" strokeLinecap="round" />
                    </svg>
                  ) : null}
                </NavLink>
                {item.children?.some((child) => child.is_active !== false) ? (
                  <div className="invisible absolute start-0 top-full z-50 w-56 translate-y-1 pt-2 opacity-0 transition group-hover:visible group-hover:translate-y-0 group-hover:opacity-100 group-focus-within:visible group-focus-within:translate-y-0 group-focus-within:opacity-100">
                    <div className="overflow-hidden rounded-xl border border-line bg-[#fcf9f1] p-1.5 text-ink shadow-lift">
                      {item.children.filter((child) => child.is_active !== false).map((child) => (
                        <NavLink
                          key={child.id ?? child.url}
                          href={child.url || "/"}
                          target={child.target === "blank" ? "_blank" : undefined}
                          rel={child.target === "blank" ? "noopener noreferrer" : undefined}
                          className="block rounded-lg px-3 py-2 text-sm font-medium text-ink-soft transition hover:bg-paper-2 hover:text-olive-900"
                        >
                          {field(child, "label", locale)}
                        </NavLink>
                      ))}
                    </div>
                  </div>
                ) : null}
              </div>
            ))}
          </nav>

          <div className="flex items-center gap-2">
            <LocaleToggle locale={locale} className="hidden sm:inline-flex" />
            <Link href="/book" className="btn btn-accent btn-sm hidden sm:inline-flex">
              {d["nav.book"]}
            </Link>

            <details className="group relative lg:hidden">
              <summary
                className="inline-flex cursor-pointer list-none items-center justify-center rounded-full border border-white/25 p-2.5 text-paper [&::-webkit-details-marker]:hidden"
                aria-label={d["nav.menu"]}
              >
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                  <path d="M4 7h16M4 12h16M4 17h16" stroke="currentColor" strokeWidth="2" strokeLinecap="round" />
                </svg>
              </summary>
              <div className="absolute end-0 top-full z-50 mt-3 w-[min(19rem,calc(100vw-2rem))] overflow-hidden rounded-2xl border border-line bg-[#fcf9f1] p-2 text-ink shadow-lift">
                <div className="flex items-center justify-between px-2 pb-2 pt-1">
                  <LocaleToggle locale={locale} className="border-line text-olive-900" />
                  <span className="text-[0.7rem] font-bold uppercase tracking-widest text-ink-soft">
                    {d["nav.menu"]}
                  </span>
                </div>
                <hr className="rule mb-2" />
                {items.map((item) => (
                  <div key={item.id ?? item.url}>
                    <NavLink
                      href={item.url || "/"}
                  target={item.target === "blank" ? "_blank" : undefined}
                  rel={item.target === "blank" ? "noopener noreferrer" : undefined}
                      className="block rounded-lg px-3 py-2 text-sm font-semibold text-olive-900 transition hover:bg-paper-2"
                    >
                      {field(item, "label", locale)}
                    </NavLink>
                    {item.children?.filter((child) => child.is_active !== false).map((child) => (
                      <NavLink
                        key={child.id ?? child.url}
                        href={child.url || "/"}
                          target={child.target === "blank" ? "_blank" : undefined}
                          rel={child.target === "blank" ? "noopener noreferrer" : undefined}
                        className="block rounded-lg px-6 py-1.5 text-sm text-ink-soft transition hover:bg-paper-2"
                      >
                        {field(child, "label", locale)}
                      </NavLink>
                    ))}
                  </div>
                ))}
                <Link href="/book" className="btn btn-accent mt-2 w-full">
                  {d["nav.book"]}
                </Link>
              </div>
            </details>
          </div>
        </div>
      </div>
    </header>
  );
}

