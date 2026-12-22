import "./globals.css";
import { SITE_URL } from "@/lib/api";
import { getSite } from "@/lib/site";
import { dirFor } from "@/lib/locale";
import { getLocale } from "@/lib/locale-server";
import { dict } from "@/lib/dictionary";

export async function generateMetadata() {
  const locale = await getLocale();
  const site = await getSite(locale);
  const seo = site.data?.settings?.seo;
  const brand = site.data?.settings?.brand;
  const d = dict(locale);

  const title =
    (locale === "en" ? seo?.default_title_en : seo?.default_title_ar) ||
    seo?.default_title_ar ||
    d["meta.home.title"];
  const description =
    (locale === "en" ? seo?.default_description_en : seo?.default_description_ar) ||
    seo?.default_description_ar ||
    d["meta.home.description"];
  const brandName =
    (locale === "en" ? brand?.name_en : brand?.name_ar) || d["brand.name"];

  return {
    metadataBase: new URL(SITE_URL),
    title: {
      default: title,
      template: `%s · ${brandName}`,
    },
    description,
    applicationName: brandName,
    openGraph: {
      type: "website",
      siteName: brandName,
      title,
      description,
      locale: locale === "ar" ? "ar_PS" : "en_US",
      images: seo?.og_media?.url ? [seo.og_media.url] : undefined,
    },
    twitter: {
      card: "summary_large_image",
      title,
      description,
      images: seo?.og_media?.url ? [seo.og_media.url] : undefined,
    },
    icons: {
      icon: "/favicon.ico",
    },
  };
}

export default async function RootLayout({ children }) {
  const locale = await getLocale();

  return (
    <html lang={locale} dir={dirFor(locale)} data-scroll-behavior="smooth">
      <body className="min-h-svh">{children}</body>
    </html>
  );
}
