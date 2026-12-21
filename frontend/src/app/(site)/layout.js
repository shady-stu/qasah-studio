import Header from "@/components/site/Header";
import Footer from "@/components/site/Footer";
import { apiGet, SITE_URL } from "@/lib/api";
import { getSite } from "@/lib/site";
import { getLocale } from "@/lib/locale-server";
import { pick } from "@/lib/locale";

export default async function SiteLayout({ children }) {
  const locale = await getLocale();
  const [siteResult, branchesResult] = await Promise.all([
    getSite(locale),
    apiGet("/branches", { locale }),
  ]);

  const site = siteResult.data;
  const branches = branchesResult.ok ? branchesResult.data || [] : [];
  const settings = site?.settings;
  const brand = settings?.brand;
  const contact = settings?.contact;
  const branch = branches[0];

  const jsonLd = {
    "@context": "https://schema.org",
    "@type": "HairSalon",
    name: pick(locale, brand?.name_ar, brand?.name_en) || "Qasah Studio",
    description: pick(locale, brand?.tagline_ar, brand?.tagline_en) || "Barbershop in Ramallah and Nablus.",
    url: SITE_URL,
    image: brand?.logo?.url || undefined,
    telephone: contact?.phone || undefined,
    email: contact?.email || undefined,
    priceRange: "₪",
    areaServed: ["Ramallah", "Nablus", "Palestine"],
    address: branch
      ? {
          "@type": "PostalAddress",
          streetAddress: pick(locale, branch.address_ar, branch.address_en),
          addressLocality: pick(locale, branch.city_ar, branch.city_en),
          addressCountry: "PS",
        }
      : undefined,
    sameAs: [contact?.instagram_url, contact?.facebook_url, contact?.tiktok_url].filter(Boolean),
  };

  return (
    <div className="flex min-h-svh flex-col">
      <a
        href="#main"
        className="sr-only focus:not-sr-only focus:absolute focus:start-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-olive-950 focus:px-4 focus:py-2 focus:text-paper"
      >
        {locale === "ar" ? "تخطّي إلى المحتوى" : "Skip to content"}
      </a>
      <script
        type="application/ld+json"
        dangerouslySetInnerHTML={{
          __html: JSON.stringify(jsonLd).replaceAll("<", "\\u003c"),
        }}
      />
      <Header site={site} branches={branches} locale={locale} />
      <main id="main" className="flex-1">
        {children}
      </main>
      <Footer site={site} locale={locale} />
    </div>
  );
}
