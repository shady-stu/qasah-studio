import Header from "@/components/site/Header";
import Footer from "@/components/site/Footer";
import { apiGet } from "@/lib/api";
import { getLocale } from "@/lib/locale-server";

export default async function SiteLayout({ children }) {
  const locale = await getLocale();
  const site = await apiGet("/site", { locale });

  return (
    <div className="flex min-h-svh flex-col">
      <a
        href="#main"
        className="sr-only focus:not-sr-only focus:absolute focus:start-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-olive-950 focus:px-4 focus:py-2 focus:text-paper"
      >
        {locale === "ar" ? "تخطّي إلى المحتوى" : "Skip to content"}
      </a>
      <Header site={site.data} locale={locale} />
      <main id="main" className="flex-1">
        {children}
      </main>
      <Footer site={site.data} locale={locale} />
    </div>
  );
}
