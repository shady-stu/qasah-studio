import Link from "next/link";
import Image from "next/image";
import { dict } from "@/lib/dictionary";
import { field, pick } from "@/lib/locale";
import { formatDate, readingTime } from "@/lib/format";

export default function PostCard({ post, locale, featured = false, image = null }) {
  const d = dict(locale);
  const title = field(post, "title", locale);
  const excerpt = field(post, "excerpt", locale);
  const imgSrc = image || post.featured_media?.url;
  const isLocalApi = /^https?:\/\/(localhost|127\.0\.0\.1)/.test(imgSrc || "");

  return (
    <Link
      href={`/blog/${post.slug}`}
      className={`card group flex h-full flex-col overflow-hidden transition duration-200 hover:-translate-y-1 hover:shadow-lift ${
        featured ? "md:col-span-2 md:flex-row" : ""
      }`}
    >
      {imgSrc ? (
        <div
          className={`relative overflow-hidden ${
            featured ? "h-48 md:h-auto md:w-2/5" : "h-44"
          }`}
        >
          <Image
            src={imgSrc}
            alt={pick(locale, post.featured_media?.alt_ar, post.featured_media?.alt_en) || title}
            fill
            unoptimized={isLocalApi}
            sizes={featured ? "(max-width: 768px) 100vw, 40vw" : "(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 33vw"}
            className="object-cover transition duration-500 group-hover:scale-105"
          />
        </div>
      ) : (
        <div
          className={`relative flex items-center justify-center bg-olive-800 ${
            featured ? "h-48 md:h-auto md:w-2/5" : "h-44"
          }`}
        >
          <span className="display text-5xl text-gold-soft/70">ق</span>
        </div>
      )}

      <div className="flex flex-1 flex-col p-5">
        <div className="mb-2 flex flex-wrap items-center gap-2 text-[0.68rem] font-bold text-ink-soft/70">
          {post.category ? (
            <span className="badge badge-olive">{field(post.category, "name", locale)}</span>
          ) : null}
          <time dateTime={post.published_at}>{formatDate(post.published_at, locale)}</time>
          <span aria-hidden="true">·</span>
          <span>{readingTime(post.reading_minutes, locale)}</span>
        </div>

        <h3 className="display text-xl leading-snug text-olive-950 transition group-hover:text-vermilion-dark">
          {title}
        </h3>
        {excerpt ? (
          <p className="mt-2 line-clamp-3 flex-1 text-sm leading-7 text-ink-soft">{excerpt}</p>
        ) : null}

        <span className="mt-4 inline-flex items-center gap-1.5 text-sm font-bold text-olive-900">
          {d["cta.readMore"]}
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true" className="rtl:rotate-180">
            <path d="M5 12h14m0 0-5-5m5 5-5 5" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round" />
          </svg>
        </span>
      </div>
    </Link>
  );
}
