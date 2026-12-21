import PageView from "@/components/site/PageView";
import { apiGet } from "@/lib/api";
import { getLocale } from "@/lib/locale-server";
import { dict } from "@/lib/dictionary";
import { field } from "@/lib/locale";

export async function generateMetadata() {
  const locale = await getLocale();
  const result = await apiGet("/pages/privacy", { locale });
  if (!result.ok) return { title: locale === "ar" ? "سياسة الخصوصية" : "Privacy" };
  return {
    title: field(result.data, "title", locale),
    description: field(result.data, "excerpt", locale),
    alternates: { canonical: "/privacy" },
  };
}

export default async function PrivacyPage() {
  const locale = await getLocale();
  return (
    <PageView
      slug="privacy"
      locale={locale}
      eyebrow={locale === "ar" ? "سياسة الخصوصية" : "Privacy"}
    />
  );
}
