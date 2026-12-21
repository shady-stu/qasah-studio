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
  Icon,
} from "@/components/admin/ui";
import { field } from "@/lib/locale";

const EMPTY = {
  slug: "",
  name_ar: "",
  name_en: "",
  city_ar: "",
  city_en: "",
  address_ar: "",
  address_en: "",
  phone: "",
  whatsapp: "",
  email: "",
  map_url: "",
  photo_media_id: "",
  slot_interval_minutes: 30,
  is_active: true,
  sort_order: 0,
};

export default function AdminBranchesPage() {
  const { locale } = useAdmin();
  const ar = locale === "ar";
  const { notice, show, clear } = useNotice();

  const [rows, setRows] = useState([]);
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
      const payload = await apiClient("/admin/branches?per_page=100", { locale });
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
  }, [load]);

  function openCreate() {
    setEditing(null);
    setForm(EMPTY);
    setErrors({});
    setOpen(true);
  }

  function openEdit(row) {
    setEditing(row);
    setForm({
      slug: row.slug || "",
      name_ar: row.name_ar || "",
      name_en: row.name_en || "",
      city_ar: row.city_ar || "",
      city_en: row.city_en || "",
      address_ar: row.address_ar || "",
      address_en: row.address_en || "",
      phone: row.phone || "",
      whatsapp: row.whatsapp || "",
      email: row.email || "",
      map_url: row.map_url || "",
      photo_media_id: row.photo_media_id || "",
      slot_interval_minutes: row.slot_interval_minutes || 30,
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
      slug: form.slug.trim(),
      name_ar: form.name_ar.trim(),
      name_en: form.name_en.trim() || null,
      city_ar: form.city_ar.trim(),
      city_en: form.city_en.trim() || null,
      address_ar: form.address_ar.trim(),
      address_en: form.address_en.trim() || null,
      phone: form.phone.trim(),
      whatsapp: form.whatsapp.trim() || null,
      email: form.email.trim() || null,
      map_url: form.map_url.trim() || null,
      photo_media_id: form.photo_media_id ? Number(form.photo_media_id) : null,
      slot_interval_minutes: Number(form.slot_interval_minutes),
      is_active: !!form.is_active,
      sort_order: Number(form.sort_order || 0),
    };
    try {
      if (editing) {
        await apiClient(`/admin/branches/${editing.id}`, { method: "PATCH", body: payload, locale });
        show(ar ? "تم التحديث." : "Updated.");
      } else {
        await apiClient("/admin/branches", { method: "POST", body: payload, locale });
        show(ar ? "تم إنشاء الفرع مع ساعات افتراضية." : "Branch created with default hours.");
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
    if (!window.confirm(ar ? "حذف الفرع؟" : "Delete this branch?")) return;
    try {
      await apiClient(`/admin/branches/${row.id}`, { method: "DELETE", locale });
      show(ar ? "تم الحذف." : "Deleted.");
      load();
    } catch (err) {
      show(
        err?.code === "DEPENDENCY_CONFLICT"
          ? ar
            ? "الفرع مرتبط بحلّاقين أو حجوزات."
            : "This branch has barbers or bookings."
          : err?.message || "delete error",
        "error"
      );
    }
  }

  return (
    <div>
      <PageHeader
        title={ar ? "الفروع" : "Branches"}
        subtitle={ar ? "بيانات الفروع والتواصل وساعات العمل الأساسية." : "Branch details, contact, and default hours."}
        actions={
          <button type="button" className="btn btn-primary btn-sm" onClick={openCreate}>
            <Icon name="plus" size={14} />
            {ar ? "فرع جديد" : "New branch"}
          </button>
        }
      />

      {notice ? (
        <Notice kind={notice.kind} onClose={clear}>{notice.message}</Notice>
      ) : null}

      {loading ? (
        <LoadingBlock />
      ) : error ? (
        <ErrorBlock message={error} onRetry={load} retryLabel={ar ? "إعادة" : "Retry"} />
      ) : (
        <Table
          columns={["", ar ? "الفرع" : "Branch", ar ? "المدينة" : "City", ar ? "الهاتف" : "Phone", ar ? "الحلّاقون" : "Barbers", ar ? "فاصل المواعيد" : "Interval", ar ? "الحالة" : "Status", ""]}
          count={rows.length}
          empty={<EmptyBlock message={ar ? "لا توجد فروع." : "No branches."} />}
        >
          {rows.map((row) => (
            <tr key={row.id}>
              <td><MediaThumb media={row.photo} size={44} /></td>
              <td>
                <div className="font-semibold text-olive-950">{field(row, "name", locale)}</div>
                <div className="font-mono text-[0.65rem] text-ink-soft/60" dir="ltr">{row.slug}</div>
              </td>
              <td className="text-xs text-ink-soft">{field(row, "city", locale)}</td>
              <td className="text-xs text-ink-soft" dir="ltr">{row.phone}</td>
              <td className="font-bold">{row.barbers_count}</td>
              <td className="text-xs text-ink-soft" dir="ltr">{row.slot_interval_minutes} min</td>
              <td>
                <span className={`badge ${row.is_active ? "badge-olive" : "badge-neutral"}`}>
                  {row.is_active ? (ar ? "مفعّل" : "Active") : ar ? "موقوف" : "Inactive"}
                </span>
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

      <Modal open={open} title={editing ? (ar ? "تعديل فرع" : "Edit branch") : ar ? "فرع جديد" : "New branch"} onClose={() => setOpen(false)} wide footer={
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
          <Field label={ar ? "الترتيب" : "Sort order"} error={errors.sort_order}>
            <input className="input" type="number" min="0" dir="ltr" value={form.sort_order} onChange={(event) => setForm({ ...form, sort_order: event.target.value })} />
          </Field>
          <Field label={ar ? "المدينة (عربي)" : "City (Arabic)"} error={errors.city_ar}>
            <input className="input" value={form.city_ar} onChange={(event) => setForm({ ...form, city_ar: event.target.value })} />
          </Field>
          <Field label={ar ? "المدينة (إنجليزي)" : "City (English)"} error={errors.city_en}>
            <input className="input" dir="ltr" value={form.city_en} onChange={(event) => setForm({ ...form, city_en: event.target.value })} />
          </Field>
          <Field label={ar ? "العنوان (عربي)" : "Address (Arabic)"} error={errors.address_ar} className="sm:col-span-2">
            <input className="input" value={form.address_ar} onChange={(event) => setForm({ ...form, address_ar: event.target.value })} />
          </Field>
          <Field label={ar ? "العنوان (إنجليزي)" : "Address (English)"} error={errors.address_en} className="sm:col-span-2">
            <input className="input" dir="ltr" value={form.address_en} onChange={(event) => setForm({ ...form, address_en: event.target.value })} />
          </Field>
          <Field label={ar ? "الهاتف" : "Phone"} error={errors.phone}>
            <input className="input" dir="ltr" value={form.phone} onChange={(event) => setForm({ ...form, phone: event.target.value })} placeholder="0591234567" />
          </Field>
          <Field label={ar ? "واتساب" : "WhatsApp"} error={errors.whatsapp}>
            <input className="input" dir="ltr" value={form.whatsapp} onChange={(event) => setForm({ ...form, whatsapp: event.target.value })} />
          </Field>
          <Field label={ar ? "البريد الإلكتروني" : "Email"} error={errors.email}>
            <input className="input" type="email" dir="ltr" value={form.email} onChange={(event) => setForm({ ...form, email: event.target.value })} />
          </Field>
          <Field label={ar ? "رابط الخريطة (https)" : "Map URL (https)"} error={errors.map_url}>
            <input className="input" dir="ltr" value={form.map_url} onChange={(event) => setForm({ ...form, map_url: event.target.value })} />
          </Field>
          <Field label={ar ? "فاصل المواعيد" : "Slot interval"} error={errors.slot_interval_minutes}>
            <select className="select" value={form.slot_interval_minutes} onChange={(event) => setForm({ ...form, slot_interval_minutes: event.target.value })}>
              <option value={15}>15</option>
              <option value={30}>30</option>
              <option value={60}>60</option>
            </select>
          </Field>
          <div className="flex items-end pb-1">
            <Toggle checked={form.is_active} onChange={(value) => setForm({ ...form, is_active: value })} label={ar ? "فرع مفعّل" : "Branch active"} />
          </div>
          <div className="sm:col-span-2">
            <MediaPicker
              value={form.photo_media_id}
              onChange={(id) => setForm({ ...form, photo_media_id: id })}
              locale={locale}
              label={ar ? "صورة الفرع" : "Branch photo"}
            />
          </div>
        </div>
      </Modal>
    </div>
  );
}
