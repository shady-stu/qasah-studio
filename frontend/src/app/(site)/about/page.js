import PageView from "@/components/site/PageView";
import { apiGet } from "@/lib/api";
import { getLocale } from "@/lib/locale-server";
import { dict } from "@/lib/dictionary";
import { field } from "@/lib/locale";

export async function generateMetadata() {
  const locale = await getLocale();
  const result = await apiGet("/pages/about", { locale });
  if (!result.ok) return { title: dict(locale)["nav.about"] };
  return {
    title: field(result.data, "title", locale),
    description: field(result.data, "excerpt", locale),
    alternates: { canonical: "/about" },
  };
}

export default async function AboutPage() {
  const locale = await getLocale();
  return <PageView slug="about" locale={locale} eyebrow={dict(locale)["nav.about"]} />;
}
