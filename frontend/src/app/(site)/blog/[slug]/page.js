import Link from "next/link";
import { notFound } from "next/navigation";
import Markdown from "@/components/ui/Markdown";
import PostCard from "@/components/site/PostCard";
import { apiGet } from "@/lib/api";
import { dict } from "@/lib/dictionary";
import { field, pick } from "@/lib/locale";
import { getLocale } from "@/lib/locale-server";
import { formatDate, readingTime } from "@/lib/format";

export async function generateMetadata({ params }) {
  const locale = await getLocale();
  const { slug } = await params;
  const result = await apiGet(`/posts/${encodeURIComponent(slug)}`, { locale });
  if (!result.ok || !result.data) return { title: dict(locale)["blog.notFound"] };
  const post = result.data;
  const title =
    pick(locale, post.seo?.title_ar, post.seo?.title_en) || field(post, "title", locale);
  const description =
    pick(locale, post.seo?.description_ar, post.seo?.description_en) ||
    field(post, "excerpt", locale);

  return {
    title,
    description,
    alternates: { canonical: `/blog/${post.slug}` },
    openGraph: {
      type: "article",
      title,
      description,
      publishedTime: post.published_at,
      images: post.featured_media?.url ? [post.featured_media.url] : [],
    },
  };
}

export default async function BlogPostPage({ params }) {
  const locale = await getLocale();
  const d = dict(locale);
  const { slug } = await params;

  const result = await apiGet(`/posts/${encodeURIComponent(slug)}`, { locale });
  if (!result.ok || !result.data) notFound();

  const post = result.data;
  const title = field(post, "title", locale);
  const body = field(post, "body", locale);

  return (
    <>
      <article>
        <header className="paper-texture border-b border-line/70 bg-[#f8f3e8]">
          <div className="mx-auto max-w-3xl px-4 py-14 sm:px-6 sm:py-16">
            <nav aria-label="Breadcrumb" className="mb-6 text-xs font-semibold text-ink-soft/70">
              <Link href="/blog" className="hover:text-olive-900">
                {d["nav.blog"]}
              </Link>
              <span className="mx-2" aria-hidden="true">/</span>
              <span className="text-vermilion">
                {post.category ? field(post.category, "name", locale) : d["blog.eyebrow"]}
              </span>
            </nav>

            <h1 className="display text-3xl leading-[1.2] text-olive-950 sm:text-5xl">
              {title}
            </h1>

            <div className="mt-5 flex flex-wrap items-center gap-3 text-xs font-semibold text-ink-soft/70">
              {post.category ? (
                <span className="badge badge-olive">{field(post.category, "name", locale)}</span>
              ) : null}
              <time dateTime={post.published_at}>{formatDate(post.published_at, locale)}</time>
              <span aria-hidden="true">·</span>
              <span>{readingTime(post.reading_minutes, locale)}</span>
            </div>
          </div>
        </header>

        {post.featured_media?.url ? (
          <div className="mx-auto -mt-2 max-w-4xl px-4 pt-8 sm:px-6">
            <img
              src={post.featured_media.url}
              alt={pick(locale, post.featured_media.alt_ar, post.featured_media.alt_en) || title}
              className="h-[280px] w-full rounded-2xl object-cover shadow-card sm:h-[420px]"
            />
          </div>
        ) : null}

        <div className="mx-auto max-w-3xl px-4 py-12 sm:px-6">
          <Markdown source={body} />

          <div className="mt-12 flex flex-col items-start justify-between gap-4 rounded-2xl border border-line bg-[#fcf9f1] px-6 py-6 sm:flex-row sm:items-center">
            <div>
              <h2 className="display text-lg text-olive-950">{d["home.cta.title"]}</h2>
              <p className="mt-1 text-sm text-ink-soft">{d["service.bookNote"]}</p>
            </div>
            <Link href="/book" className="btn btn-accent">
              {d["cta.book"]}
            </Link>
          </div>
        </div>
      </article>

      {post.related?.length ? (
        <section className="mx-auto max-w-6xl px-4 pb-16 sm:px-6">
          <div className="mb-6 flex items-end justify-between gap-4">
            <h2 className="display text-2xl text-olive-950">{d["blog.related"]}</h2>
            <Link href="/blog" className="text-sm font-bold text-olive-900 hover:text-vermilion">
              {d["cta.viewAll"]}
            </Link>
          </div>
          <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            {post.related.map((item) => (
              <PostCard key={item.id} post={item} locale={locale} />
            ))}
          </div>
        </section>
      ) : null}
    </>
  );
}
