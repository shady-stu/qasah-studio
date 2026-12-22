import Markdown from "@/components/ui/Markdown";
import { PageHero } from "@/components/site/Bits";
import { requireApiData } from "@/lib/api-result";
import { getCmsPage } from "@/lib/cms";
import { dict } from "@/lib/dictionary";
import { field, pick } from "@/lib/locale";
import { getLocale } from "@/lib/locale-server";
import { formatDate } from "@/lib/format";

export default async function PageView({ slug, locale, eyebrow = null }) {
  const page = requireApiData(await getCmsPage(slug, locale), "page");
  const d = dict(locale);

  return (
    <>
      <PageHero
        eyebrow={eyebrow}
        title={field(page, "title", locale)}
        subtitle={field(page, "excerpt", locale)}
      >
        <p className="text-xs font-semibold text-ink-soft/60">
          {pick(locale, "آخر تحديث", "Last updated")}: {formatDate(page.updated_at, locale)}
        </p>
      </PageHero>

      <article className="mx-auto max-w-3xl px-4 py-12 sm:px-6 sm:py-16">
        {page.featured_media?.url ? (
          <img
            src={page.featured_media.url}
            alt={pick(locale, page.featured_media.alt_ar, page.featured_media.alt_en) || field(page, "title", locale)}
            className="mb-10 h-64 w-full rounded-2xl object-cover shadow-card"
          />
        ) : null}
        <Markdown source={field(page, "body", locale)} />
      </article>
    </>
  );
}
