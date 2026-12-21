"use client";

import { useCallback, useEffect, useState } from "react";
import { apiClient, ApiError } from "@/lib/api";
import {
  useAdmin,
  useNotice,
  PageHeader,
  Table,
  LoadingBlock,
  ErrorBlock,
  EmptyBlock,
  Notice,
  Modal,
  Field,
  MediaPicker,
  MediaThumb,
  Toggle,
  CheckboxList,
  Icon,
} from "@/components/admin/ui";
import { field } from "@/lib/locale";

const EMPTY = {
  branch_id: "",
  slug: "",
  name_ar: "",
  name_en: "",
  title_ar: "",
  title_en: "",
  bio_ar: "",
  bio_en: "",
  photo_media_id: "",
  service_ids: [],
  is_featured: false,
  is_active: true,
  sort_order: 0,
};

export default function AdminBarbersPage() {
  const { locale } = useAdmin();
  const ar = locale === "ar";
  const { notice, show, clear } = useNotice();

  const [rows, setRows] = useState([]);
  const [branches, setBranches] = useState([]);
  const [services, setServices] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [open, setOpen] = useState(false);
  const [editing, setEditing] = useState(null);
  const [form, setForm] = useState(EMPTY);
  const [errors, setErrors] = useState({});
  const [saving, setSaving] = useState(false);

  const load = useCallback(async () => {
    setLoading(true);
    try {
      const payload = await apiClient("/admin/barbers?per_page=100", { locale });
      setRows(payload.data || []);
      setError(null);
    } catch (err) {
      setError(err?.message || "load error");
    } finally {
      setLoading(false);
    }
  }, [locale]);

  useEffect(() => {
    load();
    apiClient("/admin/branches?per_page=100", { locale })
      .then((payload) => setBranches(payload.data || []))
      .catch(() => setBranches([]));
    apiClient("/admin/services?per_page=100", { locale })
      .then((payload) => setServices((payload.data || []).filter((service) => service.type !== "product")))
      .catch(() => setServices([]));
  }, [load, locale]);

  function openCreate() {
    setEditing(null);
    setForm({ ...EMPTY, branch_id: String(branches[0]?.id || "") });
    setErrors({});
    setOpen(true);
  }

  function openEdit(row) {
    setEditing(row);
    setForm({
      branch_id: String(row.branch_id || ""),
      slug: row.slug || "",
      name_ar: row.name_ar || "",
      name_en: row.name_en || "",
      title_ar: row.title_ar || "",
      title_en: row.title_en || "",
      bio_ar: row.bio_ar || "",
      bio_en: row.bio_en || "",
      photo_media_id: row.photo_media_id || "",
      service_ids: (row.services || []).map((service) => service.id),
      is_featured: !!row.is_featured,
      is_active: !!row.is_active,
      sort_order: row.sort_order || 0,
    });
    setErrors({});
    setOpen(true);
  }

  async function save() {
    setSaving(true);
    setErrors({});
    const payload = {
      branch_id: Number(form.branch_id),
      slug: form.slug.trim(),
      name_ar: form.name_ar.trim(),
      name_en: form.name_en.trim() || null,
      title_ar: form.title_ar.trim() || null,
      title_en: form.title_en.trim() || null,
      bio_ar: form.bio_ar.trim() || null,
      bio_en: form.bio_en.trim() || null,
      photo_media_id: form.photo_media_id ? Number(form.photo_media_id) : null,
      service_ids: form.service_ids,
      is_featured: !!form.is_featured,
      is_active: !!form.is_active,
      sort_order: Number(form.sort_order || 0),
    };
    try {
      if (editing) {
        await apiClient(`/admin/barbers/${editing.id}`, { method: "PATCH", body: payload, locale });
        show(ar ? "تم التحديث." : "Updated.");
      } else {
        await apiClient("/admin/barbers", { method: "POST", body: payload, locale });
        show(ar ? "تم إنشاء الحلّاق." : "Barber created.");
      }
      setOpen(false);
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
    if (!window.confirm(ar ? "حذف الحلّاق؟" : "Delete this barber?")) return;
    try {
      await apiClient(`/admin/barbers/${row.id}`, { method: "DELETE", locale });
      show(ar ? "تم الحذف." : "Deleted.");
      load();
    } catch (err) {
      show(
        err?.code === "DEPENDENCY_CONFLICT"
          ? ar
            ? "الحلّاق لديه حجوزات ولا يمكن حذفه."
            : "This barber has bookings and cannot be deleted."
          : err?.message || "delete error",
        "error"
      );
    }
  }

  const serviceOptions = services.map((service) => ({
    id: service.id,
    label: `${field(service, "name", locale)} (${service.type === "package" ? (ar ? "باقة" : "package") : ar ? "خدمة" : "service"})`,
  }));

  return (
    <div>
      <PageHeader
        title={ar ? "الحلّاقون" : "Barbers"}
        subtitle={ar ? "الفريق، الفروع، والخدمات المسندة لكل حلّاق." : "The team, their branches, and assigned services."}
        actions={
          <button type="button" className="btn btn-primary btn-sm" onClick={openCreate}>
            <Icon name="plus" size={14} />
            {ar ? "حلّاق جديد" : "New barber"}
          </button>
        }
      />

      {notice ? <Notice kind={notice.kind} onClose={clear}>{notice.message}</Notice> : null}

      {loading ? (
        <LoadingBlock />
      ) : error ? (
        <ErrorBlock message={error} onRetry={load} retryLabel={ar ? "إعادة" : "Retry"} />
      ) : (
        <Table
          columns={["", ar ? "الاسم" : "Name", ar ? "الفرع" : "Branch", ar ? "الخدمات" : "Services", ar ? "الحجوزات" : "Bookings", ar ? "الحالة" : "Status", ""]}
          count={rows.length}
          empty={<EmptyBlock message={ar ? "لا يوجد حلّاقون." : "No barbers."} />}
        >
          {rows.map((row) => (
            <tr key={row.id}>
              <td><MediaThumb media={row.photo} size={44} /></td>
              <td>
                <div className="font-semibold text-olive-950">{field(row, "name", locale)}</div>
                <div className="text-[0.68rem] text-ink-soft/60">{field(row, "title", locale) || row.slug}</div>
              </td>
              <td className="text-xs text-ink-soft">{field(row.branch, "name", locale)}</td>
              <td className="max-w-52">
                <div className="flex flex-wrap gap-1">
                  {(row.services || []).slice(0, 3).map((service) => (
                    <span key={service.id} className="badge badge-neutral">{field(service, "name", locale)}</span>
                  ))}
                  {row.services?.length > 3 ? (
                    <span className="badge badge-neutral">+{row.services.length - 3}</span>
                  ) : null}
                </div>
              </td>
              <td className="font-bold">{row.bookings_count}</td>
              <td>
                <div className="flex flex-wrap gap-1">
                  <span className={`badge ${row.is_active ? "badge-olive" : "badge-neutral"}`}>
                    {row.is_active ? (ar ? "نشط" : "Active") : ar ? "موقوف" : "Inactive"}
                  </span>
                  {row.is_featured ? <span className="badge badge-gold">{ar ? "مميّز" : "Featured"}</span> : null}
                </div>
              </td>
              <td>
                <div className="flex justify-end gap-1.5">
                  <button type="button" className="btn btn-ghost btn-sm !px-2.5" onClick={() => openEdit(row)}>{ar ? "تعديل" : "Edit"}</button>
                  <button type="button" className="btn btn-danger btn-sm !px-2.5" onClick={() => remove(row)}>{ar ? "حذف" : "Delete"}</button>
                </div>
              </td>
            </tr>
          ))}
        </Table>
      )}

      <Modal open={open} title={editing ? (ar ? "تعديل حلّاق" : "Edit barber") : ar ? "حلّاق جديد" : "New barber"} onClose={() => setOpen(false)} wide footer={
        <>
          <button type="button" className="btn btn-ghost btn-sm" onClick={() => setOpen(false)}>{ar ? "إلغاء" : "Cancel"}</button>
          <button type="button" className="btn btn-primary btn-sm" onClick={save} disabled={saving}>{saving ? "…" : ar ? "حفظ" : "Save"}</button>
        </>
      }>
        <div className="grid gap-4 sm:grid-cols-2">
          <Field label={ar ? "الاسم (عربي)" : "Name (Arabic)"} error={errors.name_ar}>
            <input className="input" value={form.name_ar} onChange={(event) => setForm({ ...form, name_ar: event.target.value })} />
          </Field>
          <Field label={ar ? "الاسم (إنجليزي)" : "Name (English)"} error={errors.name_en}>
            <input className="input" dir="ltr" value={form.name_en} onChange={(event) => setForm({ ...form, name_en: event.target.value })} />
          </Field>
          <Field label={ar ? "المعرّف (slug)" : "Slug"} error={errors.slug}>
            <input className="input font-mono" dir="ltr" value={form.slug} onChange={(event) => setForm({ ...form, slug: event.target.value })} />
          </Field>
          <Field label={ar ? "الفرع" : "Branch"} error={errors.branch_id}>
            <select className="select" value={form.branch_id} onChange={(event) => setForm({ ...form, branch_id: event.target.value })}>
              <option value="">…</option>
              {branches.map((branch) => (
                <option key={branch.id} value={branch.id}>{field(branch, "name", locale)}</option>
              ))}
            </select>
          </Field>
          <Field label={ar ? "المسمّى (عربي)" : "Title (Arabic)"} error={errors.title_ar}>
            <input className="input" value={form.title_ar} onChange={(event) => setForm({ ...form, title_ar: event.target.value })} />
          </Field>
          <Field label={ar ? "المسمّى (إنجليزي)" : "Title (English)"} error={errors.title_en}>
            <input className="input" dir="ltr" value={form.title_en} onChange={(event) => setForm({ ...form, title_en: event.target.value })} />
          </Field>
          <Field label={ar ? "نبذة (عربي)" : "Bio (Arabic)"} error={errors.bio_ar} className="sm:col-span-2">
            <textarea className="textarea" rows={2} value={form.bio_ar} onChange={(event) => setForm({ ...form, bio_ar: event.target.value })} />
          </Field>
          <Field label={ar ? "نبذة (إنجليزي)" : "Bio (English)"} error={errors.bio_en} className="sm:col-span-2">
            <textarea className="textarea" rows={2} dir="ltr" value={form.bio_en} onChange={(event) => setForm({ ...form, bio_en: event.target.value })} />
          </Field>
          <div className="sm:col-span-2">
            <MediaPicker
              value={form.photo_media_id}
              onChange={(id) => setForm({ ...form, photo_media_id: id })}
              locale={locale}
              label={ar ? "صورة الحلّاق" : "Barber photo"}
            />
          </div>
          <Field label={ar ? "الخدمات المسندة" : "Assigned services"} error={errors.service_ids} className="sm:col-span-2">
            <CheckboxList
              options={serviceOptions}
              value={form.service_ids}
              onChange={(ids) => setForm({ ...form, service_ids: ids })}
              emptyLabel={ar ? "لا توجد خدمات." : "No services."}
            />
          </Field>
          <Field label={ar ? "الترتيب" : "Sort order"} error={errors.sort_order}>
            <input className="input" type="number" min="0" dir="ltr" value={form.sort_order} onChange={(event) => setForm({ ...form, sort_order: event.target.value })} />
          </Field>
          <div className="flex flex-wrap items-center gap-5 pb-1">
            <Toggle checked={form.is_active} onChange={(value) => setForm({ ...form, is_active: value })} label={ar ? "نشط" : "Active"} />
            <Toggle checked={form.is_featured} onChange={(value) => setForm({ ...form, is_featured: value })} label={ar ? "مميّز" : "Featured"} />
          </div>
        </div>
      </Modal>
    </div>
  );
}
