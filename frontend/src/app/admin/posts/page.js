"use client";

import Link from "next/link";
import { useEffect, useState } from "react";
import ResourceTable, { RowActions } from "@/components/admin/ResourceTable";
import { useAdmin } from "@/components/admin/ui";
import { apiClient } from "@/lib/api";
import { formatDate } from "@/lib/format";
import { field, pick } from "@/lib/locale";
import { ContentStatusBadge } from "@/components/site/StatusBadge";

export default function AdminPostsListPage() {
  const { locale } = useAdmin();
  const [categories, setCategories] = useState([]);

  useEffect(() => {
    apiClient("/admin/categories?type=post&per_page=100", { locale })
      .then((payload) => setCategories(payload.data || []))
      .catch(() => setCategories([]));
  }, [locale]);

  return (
    <ResourceTable
      resource="posts"
      title={locale === "ar" ? "المدوّنة" : "Journal"}
      subtitle={
        locale === "ar"
          ? "مقالات العناية والاتجاهات وأخبار المواسم."
          : "Grooming articles, trends, and seasonal news."
      }
      createHref="/admin/posts/new"
      createLabel={locale === "ar" ? "مقال جديد" : "New post"}
      columns={[
        locale === "ar" ? "العنوان" : "Title",
        locale === "ar" ? "التصنيف" : "Category",
        locale === "ar" ? "الحالة" : "Status",
        locale === "ar" ? "النشر" : "Published",
        "",
      ]}
      filters={[
        {
          name: "status",
          label: locale === "ar" ? "كل الحالات" : "All statuses",
          options: [
            { value: "published", label: locale === "ar" ? "منشور" : "Published" },
            { value: "draft", label: locale === "ar" ? "مسودة" : "Draft" },
          ],
        },
        {
          name: "category_id",
          label: locale === "ar" ? "كل التصنيفات" : "All categories",
          options: categories.map((category) => ({
            value: String(category.id),
            label: field(category, "name", locale),
          })),
        },
      ]}
      renderCells={(row, { d, deleting, remove }) => (
        <>
          <td>
            <Link href={`/admin/posts/${row.id}`} className="font-semibold text-olive-950 hover:text-vermilion">
              {pick(locale, row.title_ar, row.title_en)}
            </Link>
            <div className="font-mono text-[0.65rem] text-ink-soft/60" dir="ltr">
              {row.slug}
            </div>
            {row.is_featured ? (
              <span className="badge badge-gold mt-1">{locale === "ar" ? "مميّز" : "Featured"}</span>
            ) : null}
          </td>
          <td className="text-xs text-ink-soft">
            {row.category ? field(row.category, "name", locale) : "—"}
          </td>
          <td>
            <ContentStatusBadge status={row.status} locale={locale} />
          </td>
          <td className="text-xs text-ink-soft">{formatDate(row.published_at, locale)}</td>
          <td>
            <RowActions
              editHref={`/admin/posts/${row.id}`}
              onDelete={() => remove(row.id)}
              deleting={deleting === row.id}
              d={d}
            />
          </td>
        </>
      )}
    />
  );
}
