"use client";

import Link from "next/link";
import { useEffect, useState } from "react";
import ResourceTable, { RowActions } from "@/components/admin/ResourceTable";
import { useAdmin } from "@/components/admin/ui";
import { apiClient } from "@/lib/api";
import { formatDuration, formatPrice } from "@/lib/format";
import { field, pick } from "@/lib/locale";
import { ContentStatusBadge } from "@/components/site/StatusBadge";

export default function AdminServicesListPage() {
  const { locale } = useAdmin();
  const [categories, setCategories] = useState([]);

  useEffect(() => {
    apiClient("/admin/categories?type=service&per_page=100", { locale })
      .then((payload) => setCategories(payload.data || []))
      .catch(() => setCategories([]));
  }, [locale]);

  const typeLabels = {
    service: locale === "ar" ? "خدمة" : "Service",
    package: locale === "ar" ? "باقة" : "Package",
    product: locale === "ar" ? "منتج" : "Product",
  };

  return (
    <ResourceTable
      resource="services"
      title={locale === "ar" ? "الخدمات والباقات" : "Services & packages"}
      subtitle={
        locale === "ar"
          ? "دفتر الأسعار والمدد والحلّاقين المتاحين."
          : "The ledger of prices, durations, and assigned barbers."
      }
      createHref="/admin/services/new"
      createLabel={locale === "ar" ? "خدمة جديدة" : "New service"}
      columns={[
        locale === "ar" ? "الاسم" : "Name",
        locale === "ar" ? "النوع" : "Type",
        locale === "ar" ? "السعر" : "Price",
        locale === "ar" ? "المدّة" : "Duration",
        locale === "ar" ? "الحالة" : "Status",
        "",
      ]}
      filters={[
        {
          name: "type",
          label: locale === "ar" ? "كل الأنواع" : "All types",
          options: [
            { value: "service", label: typeLabels.service },
            { value: "package", label: typeLabels.package },
            { value: "product", label: typeLabels.product },
          ],
        },
        {
          name: "status",
          label: locale === "ar" ? "كل الحالات" : "All statuses",
          options: [
            { value: "published", label: locale === "ar" ? "منشورة" : "Published" },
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
            <Link href={`/admin/services/${row.id}`} className="font-semibold text-olive-950 hover:text-vermilion">
              {pick(locale, row.name_ar, row.name_en)}
            </Link>
            <div className="font-mono text-[0.65rem] text-ink-soft/60" dir="ltr">
              {row.slug}
            </div>
          </td>
          <td>
            <span className="badge badge-neutral">{typeLabels[row.type] || row.type}</span>
          </td>
          <td className="font-extrabold text-vermilion">{formatPrice(row.price_ils, locale)}</td>
          <td className="text-xs text-ink-soft">
            {row.duration_minutes ? formatDuration(row.duration_minutes, locale) : "—"}
          </td>
          <td>
            <ContentStatusBadge status={row.status} locale={locale} />
          </td>
          <td>
            <RowActions
              editHref={`/admin/services/${row.id}`}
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
