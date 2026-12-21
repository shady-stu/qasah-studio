"use client";

import Link from "next/link";
import ResourceTable, { RowActions } from "@/components/admin/ResourceTable";
import { useAdmin } from "@/components/admin/ui";
import { formatDate } from "@/lib/format";
import { pick } from "@/lib/locale";
import { ContentStatusBadge } from "@/components/site/StatusBadge";

export default function AdminPagesListPage() {
  const { locale } = useAdmin();

  return (
    <ResourceTable
      resource="pages"
      title={locale === "ar" ? "الصفحات" : "Pages"}
      subtitle={
        locale === "ar"
          ? "صفحات الموقع الثابتة مثل «من نحن» و«الخصوصية»."
          : "Static site pages such as About and Privacy."
      }
      createHref="/admin/pages/new"
      createLabel={locale === "ar" ? "صفحة جديدة" : "New page"}
      columns={[
        locale === "ar" ? "العنوان" : "Title",
        locale === "ar" ? "المعرّف" : "Slug",
        locale === "ar" ? "الحالة" : "Status",
        locale === "ar" ? "آخر تحديث" : "Updated",
        "",
      ]}
      filters={[
        {
          name: "status",
          label: locale === "ar" ? "كل الحالات" : "All statuses",
          options: [
            { value: "published", label: locale === "ar" ? "منشورة" : "Published" },
            { value: "draft", label: locale === "ar" ? "مسودة" : "Draft" },
          ],
        },
      ]}
      renderCells={(row, { d, deleting, remove }) => (
        <>
          <td>
            <Link href={`/admin/pages/${row.id}`} className="font-semibold text-olive-950 hover:text-vermilion">
              {pick(locale, row.title_ar, row.title_en)}
            </Link>
            <div className="text-[0.68rem] text-ink-soft/60">{row.title_en}</div>
            {row.is_system ? (
              <span className="badge badge-gold mt-1">
                {locale === "ar" ? "صفحة نظام" : "System"}
              </span>
            ) : null}
          </td>
          <td className="font-mono text-xs text-ink-soft" dir="ltr">
            {row.slug}
          </td>
          <td>
            <ContentStatusBadge status={row.status} locale={locale} />
          </td>
          <td className="text-xs text-ink-soft">{formatDate(row.updated_at, locale)}</td>
          <td>
            <RowActions
              editHref={`/admin/pages/${row.id}`}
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
