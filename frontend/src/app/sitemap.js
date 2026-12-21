import { apiGet, SITE_URL } from "@/lib/api";

export const dynamic = "force-dynamic";

const STATIC_ROUTES = [
  { path: "/", priority: 1 },
  { path: "/services", priority: 0.9 },
  { path: "/book", priority: 0.9 },
  { path: "/blog", priority: 0.8 },
  { path: "/about", priority: 0.6 },
  { path: "/contact", priority: 0.6 },
  { path: "/privacy", priority: 0.3 },
  { path: "/terms", priority: 0.3 },
];

const PAGE_SLUGS = new Set(["about", "privacy", "terms"]);

export default async function sitemap() {
  const result = await apiGet("/sitemap", { locale: "ar" });
  const data = result.ok ? result.data : null;

  const now = new Date();

  const entries = STATIC_ROUTES.map((route) => ({
    url: `${SITE_URL}${route.path}`,
    lastModified: now,
    changeFrequency: route.path === "/" ? "weekly" : "monthly",
    priority: route.priority,
  }));

  if (data) {
    for (const item of data.pages || []) {
      if (PAGE_SLUGS.has(item.slug)) continue;
      entries.push({
        url: `${SITE_URL}/${item.slug}`,
        lastModified: item.updated_at ? new Date(item.updated_at) : now,
        changeFrequency: "monthly",
        priority: 0.5,
      });
    }
    for (const item of data.services || []) {
      entries.push({
        url: `${SITE_URL}/services/${item.slug}`,
        lastModified: item.updated_at ? new Date(item.updated_at) : now,
        changeFrequency: "weekly",
        priority: 0.7,
      });
    }
    for (const item of data.posts || []) {
      entries.push({
        url: `${SITE_URL}/blog/${item.slug}`,
        lastModified: item.updated_at ? new Date(item.updated_at) : now,
        changeFrequency: "monthly",
        priority: 0.6,
      });
    }
  }

  return entries;
}
