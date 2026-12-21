"use client";

import { useCallback, useEffect, useState } from "react";
import { apiClient, ApiError } from "@/lib/api";
import {
  useAdmin,
  useNotice,
  PageHeader,
  Modal,
  Field,
  Table,
  LoadingBlock,
  ErrorBlock,
  EmptyBlock,
  Notice,
  Icon,
} from "@/components/admin/ui";
import { field } from "@/lib/locale";

const EMPTY = {
  type: "service",
  name_ar: "",
  name_en: "",
  slug: "",
  description_ar: "",
  description_en: "",
  sort_order: 0,
};

export default function AdminCategoriesPage() {
  const { locale } = useAdmin();
  const ar = locale === "ar";
  const { notice, show, clear } = useNotice();

  const [rows, setRows] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [typeFilter, setTypeFilter] = useState("");
  const [modalOpen, setModalOpen] = useState(false);
  const [editing, setEditing] = useState(null);
  const [form, setForm] = useState(EMPTY);
  const [errors, setErrors] = useState({});
  const [saving, setSaving] = useState(false);

  const load = useCallback(async () => {
    setLoading(true);
    try {
      const params = new URLSearchParams({ per_page: "100" });
      if (typeFilter) params.set("type", typeFilter);
      const payload = await apiClient(`/admin/categories?${params.toString()}`, { locale });
      setRows(payload.data || []);
      setError(null);
    } catch (err) {
      setError(err?.message || "load error");
    } finally {
      setLoading(false);
    }
  }, [locale, typeFilter]);

  useEffect(() => {
    load();
  }, [load]);

  function openCreate() {
    setEditing(null);
    setForm(EMPTY);
    setErrors({});
    setModalOpen(true);
  }

  function openEdit(row) {
    setEditing(row);
    setForm({
      type: row.type,
      name_ar: row.name_ar || "",
      name_en: row.name_en || "",
      slug: row.slug || "",
      description_ar: row.description_ar || "",
      description_en: row.description_en || "",
      sort_order: row.sort_order || 0,
    });
    setErrors({});
    setModalOpen(true);
  }

  async function save() {
    setSaving(true);
    setErrors({});
    try {
      const payload = {
        type: form.type,
        name_ar: form.name_ar.trim(),
        name_en: form.name_en.trim() || null,
        slug: form.slug.trim(),
        description_ar: form.description_ar.trim() || null,
        description_en: form.description_en.trim() || null,
        sort_order: Number(form.sort_order || 0),
      };
      if (editing) {
        await apiClient(`/admin/categories/${editing.id}`, { method: "PATCH", body: payload, locale });
        show(ar ? "تم التحديث." : "Updated.");
      } else {
        await apiClient("/admin/categories", { method: "POST", body: payload, locale });
        show(ar ? "تم الإنشاء." : "Created.");
      }
      setModalOpen(false);
      load();
    } catch (err) {
      if (err instanceof ApiError && err.errors) {
        setErrors(err.errors);
        show(String(Object.values(err.errors).flat()[0] || err.message), "error");
      } else {
        show(err?.message || "save error", "error");
      }
    } finally {
      setSaving(false);
    }
  }

  async function remove(row) {
    if (!window.confirm(ar ? "حذف التصنيف؟" : "Delete this category?")) return;
    try {
      await apiClient(`/admin/categories/${row.id}`, { method: "DELETE", locale });
      show(ar ? "تم الحذف." : "Deleted.");
      load();
    } catch (err) {
      show(
        err?.payload?.message ||
          (err?.code === "DEPENDENCY_CONFLICT"
            ? ar
              ? "لا يمكن حذف تصنيف يحتوي عناصر."
              : "Categories with items cannot be deleted."
            : err?.message || "delete error"),
        "error"
      );
    }
  }

  return (
    <div>
      <PageHeader
        title={ar ? "التصنيفات" : "Categories"}
        subtitle={ar ? "تصنيفات الخدمات والمقالات." : "Service and journal categories."}
        actions={
          <button type="button" className="btn btn-primary btn-sm" onClick={openCreate}>
            <Icon name="plus" size={14} />
            {ar ? "تصنيف جديد" : "New category"}
          </button>
        }
      />

      {notice ? (
        <Notice kind={notice.kind} onClose={clear}>
          {notice.message}
        </Notice>
      ) : null}

      <div className="mb-4 flex gap-2">
        {[
          { value: "", label: ar ? "الكل" : "All" },
          { value: "service", label: ar ? "خدمات" : "Services" },
          { value: "post", label: ar ? "مقالات" : "Posts" },
        ].map((item) => (
          <button
            key={item.value}
            type="button"
            className="chip"
            data-active={typeFilter === item.value}
            onClick={() => setTypeFilter(item.value)}
          >
            {item.label}
          </button>
        ))}
      </div>

      {loading ? (
        <LoadingBlock />
      ) : error ? (
        <ErrorBlock message={error} onRetry={load} retryLabel={ar ? "إعادة" : "Retry"} />
      ) : (
        <Table
          columns={[ar ? "الاسم" : "Name", ar ? "النوع" : "Type", ar ? "العناصر" : "Items", ar ? "المعرّف" : "Slug", ""]}
          count={rows.length}
          empty={<EmptyBlock message={ar ? "لا توجد تصنيفات." : "No categories yet."} />}
        >
          {rows.map((row) => (
            <tr key={row.id}>
              <td>
                <div className="font-semibold text-olive-950">{field(row, "name", locale)}</div>
                <div className="text-[0.68rem] text-ink-soft/60">{field(row, "description", locale)}</div>
              </td>
              <td>
                <span className="badge badge-neutral">
                  {row.type === "service" ? (ar ? "خدمة" : "Service") : ar ? "مقال" : "Post"}
                </span>
              </td>
              <td className="font-bold">{row.items_count}</td>
              <td className="font-mono text-xs text-ink-soft" dir="ltr">{row.slug}</td>
              <td>
                <div className="flex justify-end gap-1.5">
                  <button type="button" className="btn btn-ghost btn-sm !px-2.5" onClick={() => openEdit(row)}>
                    {ar ? "تعديل" : "Edit"}
                  </button>
                  <button type="button" className="btn btn-danger btn-sm !px-2.5" onClick={() => remove(row)}>
                    {ar ? "حذف" : "Delete"}
                  </button>
                </div>
              </td>
            </tr>
          ))}
        </Table>
      )}

      <Modal
        open={modalOpen}
        title={editing ? (ar ? "تعديل تصنيف" : "Edit category") : ar ? "تصنيف جديد" : "New category"}
        onClose={() => setModalOpen(false)}
        footer={
          <>
            <button type="button" className="btn btn-ghost btn-sm" onClick={() => setModalOpen(false)}>
              {ar ? "إلغاء" : "Cancel"}
            </button>
            <button type="button" className="btn btn-primary btn-sm" onClick={save} disabled={saving}>
              {saving ? "…" : ar ? "حفظ" : "Save"}
            </button>
          </>
        }
      >
        <div className="grid gap-4 sm:grid-cols-2">
          <Field label={ar ? "النوع" : "Type"} error={errors.type}>
            <select className="select" value={form.type} onChange={(event) => setForm({ ...form, type: event.target.value })}>
              <option value="service">{ar ? "خدمات" : "Services"}</option>
              <option value="post">{ar ? "مقالات" : "Posts"}</option>
            </select>
          </Field>

          <Field label={ar ? "الترتيب" : "Sort order"} error={errors.sort_order}>
            <input className="input" type="number" min="0" dir="ltr" value={form.sort_order} onChange={(event) => setForm({ ...form, sort_order: event.target.value })} />
          </Field>

          <Field label={ar ? "الاسم (عربي)" : "Name (Arabic)"} error={errors.name_ar}>
            <input className="input" value={form.name_ar} onChange={(event) => setForm({ ...form, name_ar: event.target.value })} />
          </Field>

          <Field label={ar ? "الاسم (إنجليزي)" : "Name (English)"} error={errors.name_en}>
            <input className="input" dir="ltr" value={form.name_en} onChange={(event) => setForm({ ...form, name_en: event.target.value })} />
          </Field>

          <Field label={ar ? "المعرّف (slug)" : "Slug"} error={errors.slug} className="sm:col-span-2">
            <input className="input font-mono" dir="ltr" value={form.slug} onChange={(event) => setForm({ ...form, slug: event.target.value })} />
          </Field>

          <Field label={ar ? "الوصف (عربي)" : "Description (Arabic)"} error={errors.description_ar} className="sm:col-span-2">
            <textarea className="textarea" rows={2} value={form.description_ar} onChange={(event) => setForm({ ...form, description_ar: event.target.value })} />
          </Field>

          <Field label={ar ? "الوصف (إنجليزي)" : "Description (English)"} error={errors.description_en} className="sm:col-span-2">
            <textarea className="textarea" rows={2} dir="ltr" value={form.description_en} onChange={(event) => setForm({ ...form, description_en: event.target.value })} />
          </Field>
        </div>
      </Modal>
    </div>
  );
}
