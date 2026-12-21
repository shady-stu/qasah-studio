import PageView from "@/components/site/PageView";
import { apiGet } from "@/lib/api";
import { getLocale } from "@/lib/locale-server";
import { dict } from "@/lib/dictionary";
import { field } from "@/lib/locale";

export async function generateMetadata() {
  const locale = await getLocale();
  const result = await apiGet("/pages/terms", { locale });
  if (!result.ok) return { title: locale === "ar" ? "الشروط والأحكام" : "Terms" };
  return {
    title: field(result.data, "title", locale),
    description: field(result.data, "excerpt", locale),
    alternates: { canonical: "/terms" },
  };
}

export default async function TermsPage() {
  const locale = await getLocale();
  return (
    <PageView
      slug="terms"
      locale={locale}
      eyebrow={locale === "ar" ? "الشروط والأحكام" : "Terms"}
    />
  );
}
