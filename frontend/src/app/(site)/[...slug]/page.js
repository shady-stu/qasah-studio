import { notFound } from "next/navigation";
import PageView from "@/components/site/PageView";
import { apiGet } from "@/lib/api";
import { getLocale } from "@/lib/locale-server";
import { field, pick } from "@/lib/locale";

/**
 * Any single-segment path can be a CMS-managed page (about, privacy, terms,
 * or a page created in the admin). Deeper unknown paths render the 404.
 */
export async function generateMetadata({ params }) {
  const locale = await getLocale();
  const { slug } = await params;
  const segment = Array.isArray(slug) ? slug[0] : slug;

  if (!segment || (Array.isArray(slug) && slug.length !== 1)) {
    return { title: locale === "ar" ? "الصفحة غير موجودة" : "Page not found" };
  }

  const result = await apiGet(`/pages/${encodeURIComponent(segment)}`, { locale });
  if (!result.ok) {
    if (result.status === 404) notFound();
    return { title: locale === "ar" ? "الصفحة غير موجودة" : "Page not found" };
  }

  const page = result.data;
  const title =
    pick(locale, page.seo?.title_ar, page.seo?.title_en) || field(page, "title", locale);
  const description =
    pick(locale, page.seo?.description_ar, page.seo?.description_en) ||
    field(page, "excerpt", locale);

  return {
    title,
    description,
    alternates: { canonical: `/${page.slug}` },
    openGraph: {
      title,
      description,
      images: page.featured_media?.url ? [page.featured_media.url] : [],
    },
  };
}

export default async function CmsPageRoute({ params }) {
  const locale = await getLocale();
  const { slug } = await params;

  if (!Array.isArray(slug) || slug.length !== 1 || !slug[0]) {
    notFound();
  }

  return <PageView slug={slug[0]} locale={locale} />;
}
