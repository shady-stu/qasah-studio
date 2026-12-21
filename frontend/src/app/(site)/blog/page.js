import Link from "next/link";
import PostCard from "@/components/site/PostCard";
import { EmptyPanel, ErrorPanel, PageHero } from "@/components/site/Bits";
import { apiGet } from "@/lib/api";
import { dict, translate } from "@/lib/dictionary";
import { field } from "@/lib/locale";
import { getLocale } from "@/lib/locale-server";

const PER_PAGE = 9;

function hrefFor({ q, category, page }) {
  const params = new URLSearchParams();
  if (q) params.set("q", q);
  if (category) params.set("category", category);
  if (page && page > 1) params.set("page", String(page));
  const query = params.toString();
  return query ? `/blog?${query}` : "/blog";
}

function pageNumbers(current, last) {
  const start = Math.max(1, Math.min(current - 2, last - 4));
  const end = Math.min(last, start + 4);
  return Array.from({ length: end - start + 1 }, (_, index) => start + index);
}

export async function generateMetadata() {
  const locale = await getLocale();
  const d = dict(locale);
  return {
    title: d["blog.title"],
    description: d["blog.subtitle"],
    alternates: { canonical: "/blog" },
  };
}

export default async function BlogPage({ searchParams }) {
  const locale = await getLocale();
  const d = dict(locale);
  const params = await searchParams;
  const category = typeof params?.category === "string" ? params.category : "";
  const q = typeof params?.q === "string" ? params.q.trim().slice(0, 80) : "";
  const page = Math.max(1, Number.parseInt(String(params?.page || "1"), 10) || 1);

  const query = new URLSearchParams({
    per_page: String(PER_PAGE),
    page: String(page),
  });
  if (category) query.set("category", category);
  if (q) query.set("q", q);

  const [postsResult, categoriesResult] = await Promise.all([
    apiGet(`/posts?${query.toString()}`, { locale }),
    apiGet("/categories?type=post", { locale }),
  ]);

  const posts = postsResult.ok ? postsResult.data || [] : [];
  const meta = postsResult.meta || {};
  const categories = categoriesResult.ok ? categoriesResult.data || [] : [];
  const lastPage = Math.max(1, Number(meta.last_page || 1));
  const total = Number(meta.total ?? posts.length);
  const showFeatured = page === 1 && !q;
  const featured = showFeatured ? posts.find((post) => post.is_featured) || posts[0] : null;
  const rest = featured ? posts.filter((post) => post.id !== featured.id) : posts;

  return (
    <>
      <PageHero
        eyebrow={d["blog.eyebrow"]}
        title={d["blog.title"]}
        subtitle={d["blog.subtitle"]}
      />

      <section className="mx-auto max-w-6xl px-4 py-12 sm:px-6 sm:py-16">
        <div className="mb-7 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
          <div className="no-scrollbar -mx-1 flex gap-2 overflow-x-auto px-1 pb-1">
            <Link href={hrefFor({ q })} className="chip" data-active={!category} scroll={false}>
              {d["common.all"]}
            </Link>
            {categories.map((item) => (
              <Link
                key={item.id}
                href={hrefFor({ q, category: item.slug })}
                className="chip"
                data-active={category === item.slug}
                scroll={false}
              >
                {field(item, "name", locale)}
              </Link>
            ))}
          </div>

          <form
            action="/blog"
            method="get"
            className="flex w-full items-center gap-2 lg:w-auto"
            role="search"
          >
            {category ? <input type="hidden" name="category" value={category} /> : null}
            <input
              className="input lg:w-64"
              type="search"
              name="q"
              defaultValue={q}
              placeholder={d["common.searchArticles"]}
              aria-label={d["common.searchArticles"]}
            />
            <button type="submit" className="btn btn-primary btn-sm">
              {d["common.search"]}
            </button>
            {q ? (
              <Link href={hrefFor({ category })} className="btn btn-ghost btn-sm" scroll={false}>
                {d["common.clear"]}
              </Link>
            ) : null}
          </form>
        </div>

        {!postsResult.ok ? (
          <ErrorPanel locale={locale} retryHref="/blog" />
        ) : posts.length === 0 ? (
          <EmptyPanel
            locale={locale}
            message={
              q
                ? locale === "ar"
                  ? `لا توجد مقالات تطابق «${q}».`
                  : `No articles match “${q}”.`
                : d["blog.empty"]
            }
          >
            {q ? (
              <Link href="/blog" className="btn btn-ghost btn-sm mt-4">
                {d["common.clear"]}
              </Link>
            ) : null}
          </EmptyPanel>
        ) : (
          <>
            <p className="mb-5 text-xs font-semibold uppercase tracking-[0.18em] text-ink-soft/60">
              {translate(locale, "common.resultsCount", { n: total })}
              {q ? (
                <span className="ms-2 normal-case tracking-normal text-ink-soft/80">· «{q}»</span>
              ) : null}
            </p>

            {featured ? (
              <div className="grid gap-5 md:grid-cols-2">
                <PostCard post={featured} locale={locale} featured />
                {rest.slice(0, 2).map((post) => (
                  <PostCard key={post.id} post={post} locale={locale} />
                ))}
              </div>
            ) : null}

            {(featured ? rest.slice(2) : rest).length ? (
              <div className={`grid gap-5 sm:grid-cols-2 lg:grid-cols-3 ${featured ? "mt-10" : ""}`}>
                {(featured ? rest.slice(2) : rest).map((post) => (
                  <PostCard key={post.id} post={post} locale={locale} />
                ))}
              </div>
            ) : null}

            {lastPage > 1 ? (
              <nav
                className="mt-10 flex flex-wrap items-center justify-center gap-2"
                aria-label={locale === "ar" ? "ترقيم الصفحات" : "Pagination"}
              >
                <Link
                  href={hrefFor({ q, category, page: page - 1 })}
                  className={`btn btn-ghost btn-sm ${page <= 1 ? "pointer-events-none opacity-40" : ""}`}
                  aria-disabled={page <= 1}
                  scroll={false}
                >
                  {d["common.previous"]}
                </Link>
                {pageNumbers(page, lastPage).map((number) => (
                  <Link
                    key={number}
                    href={hrefFor({ q, category, page: number })}
                    className={`grid h-9 min-w-9 place-items-center rounded-full border px-2 text-sm font-bold ${
                      number === page
                        ? "border-olive-900 bg-olive-900 text-paper"
                        : "border-line bg-[#fcf9f1] text-olive-900 hover:border-olive-500"
                    }`}
                    aria-current={number === page ? "page" : undefined}
                    scroll={false}
                  >
                    {number}
                  </Link>
                ))}
                <Link
                  href={hrefFor({ q, category, page: page + 1 })}
                  className={`btn btn-ghost btn-sm ${page >= lastPage ? "pointer-events-none opacity-40" : ""}`}
                  aria-disabled={page >= lastPage}
                  scroll={false}
                >
                  {d["common.next"]}
                </Link>
              </nav>
            ) : null}
          </>
        )}
      </section>
    </>
  );
}
