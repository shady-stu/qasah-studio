"use client";

import { useCallback, useEffect, useRef, useState } from "react";
import { apiClient, uploadMedia, ApiError } from "@/lib/api";
import {
  useAdmin,
  useNotice,
  PageHeader,
  Modal,
  Field,
  LoadingBlock,
  ErrorBlock,
  EmptyBlock,
  Notice,
  Icon,
} from "@/components/admin/ui";
import { formatDate } from "@/lib/format";
import { pick } from "@/lib/locale";

export default function AdminMediaPage() {
  const { locale } = useAdmin();
  const ar = locale === "ar";
  const { notice, show, clear } = useNotice();

  const [rows, setRows] = useState([]);
  const [meta, setMeta] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [query, setQuery] = useState("");
  const [search, setSearch] = useState("");
  const [page, setPage] = useState(1);

  const [editing, setEditing] = useState(null);
  const [form, setForm] = useState({ alt_ar: "", alt_en: "", title: "" });
  const [saving, setSaving] = useState(false);

  const [uploadOpen, setUploadOpen] = useState(false);
  const [uploading, setUploading] = useState(false);
  const [uploadFile, setUploadFile] = useState(null);
  const [uploadMeta, setUploadMeta] = useState({ alt_ar: "", alt_en: "", title: "" });
  const fileRef = useRef(null);

  const load = useCallback(async () => {
    setLoading(true);
    try {
      const params = new URLSearchParams({ per_page: "24", page: String(page), sort: "newest" });
      if (search) params.set("q", search);
      const payload = await apiClient(`/admin/media?${params.toString()}`, { locale });
      setRows(payload.data || []);
      setMeta(payload.meta || null);
      setError(null);
    } catch (err) {
      setError(err?.message || "load error");
    } finally {
      setLoading(false);
    }
  }, [locale, page, search]);

  useEffect(() => {
    load();
  }, [load]);

  async function upload() {
    if (!uploadFile) {
      show(ar ? "اختر صورة أولاً." : "Choose an image first.", "error");
      return;
    }
    setUploading(true);
    try {
      await uploadMedia(uploadFile, uploadMeta, locale);
      show(ar ? "تم رفع الصورة." : "Image uploaded.");
      setUploadOpen(false);
      setUploadFile(null);
      setUploadMeta({ alt_ar: "", alt_en: "", title: "" });
      if (fileRef.current) fileRef.current.value = "";
      setPage(1);
      load();
    } catch (err) {
      show(
        err instanceof ApiError && err.status === 415
          ? ar
            ? "الملف ليس صورة مدعومة (JPG أو PNG أو WebP)."
            : "Unsupported image type (JPG, PNG or WebP)."
          : err?.message || (ar ? "تعذّر الرفع." : "Upload failed."),
        "error"
      );
    } finally {
      setUploading(false);
    }
  }

  function openEdit(row) {
    setEditing(row);
    setForm({ alt_ar: row.alt_ar || "", alt_en: row.alt_en || "", title: row.title || "" });
  }

  async function saveEdit() {
    setSaving(true);
    try {
      await apiClient(`/admin/media/${editing.id}`, { method: "PATCH", body: form, locale });
      show(ar ? "تم التحديث." : "Updated.");
      setEditing(null);
      load();
    } catch (err) {
      show(err?.message || "save error", "error");
    } finally {
      setSaving(false);
    }
  }

  async function remove(row) {
    if (!window.confirm(ar ? "حذف الصورة نهائياً؟" : "Delete this image permanently?")) return;
    try {
      await apiClient(`/admin/media/${row.id}`, { method: "DELETE", locale });
      show(ar ? "تم الحذف." : "Deleted.");
      load();
    } catch (err) {
      show(
        err?.code === "MEDIA_IN_USE"
          ? ar
            ? "الصورة مستخدمة في المحتوى ولا يمكن حذفها."
            : "This image is used by content and cannot be deleted."
          : err?.message || "delete error",
        "error"
      );
    }
  }

  return (
    <div>
      <PageHeader
        title={ar ? "مكتبة الوسائط" : "Media library"}
        subtitle={ar ? "الصور المستخدمة في الصفحات والمقالات والخدمات." : "Images used across pages, posts, and services."}
        actions={
          <button type="button" className="btn btn-primary btn-sm" onClick={() => setUploadOpen(true)}>
            <Icon name="plus" size={14} />
            {ar ? "رفع صورة" : "Upload image"}
          </button>
        }
      />

      {notice ? (
        <Notice kind={notice.kind} onClose={clear}>
          {notice.message}
        </Notice>
      ) : null}

      <form
        className="mb-4 flex gap-2"
        onSubmit={(event) => {
          event.preventDefault();
          setPage(1);
          setSearch(query.trim());
        }}
      >
        <input className="input" placeholder={ar ? "ابحث بالاسم أو الوصف…" : "Search by name or alt…"} value={query} onChange={(event) => setQuery(event.target.value)} />
        <button type="submit" className="btn btn-ghost btn-sm">{ar ? "بحث" : "Search"}</button>
      </form>

      {loading ? (
        <LoadingBlock />
      ) : error ? (
        <ErrorBlock message={error} onRetry={load} retryLabel={ar ? "إعادة" : "Retry"} />
      ) : rows.length === 0 ? (
        <EmptyBlock message={ar ? "لا توجد صور." : "No images yet."} />
      ) : (
        <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5">
          {rows.map((row) => (
            <article key={row.id} className="admin-card overflow-hidden">
              <img src={row.url} alt={pick(locale, row.alt_ar, row.alt_en) || row.original_name} className="h-36 w-full object-cover" loading="lazy" />
              <div className="p-3">
                <p className="truncate text-xs font-bold text-olive-950" title={row.original_name}>{row.original_name}</p>
                <p className="mt-0.5 text-[0.62rem] text-ink-soft/60">
                  {row.width}×{row.height} · {Math.round((row.size_bytes || 0) / 1024)} KB
                </p>
                <div className="mt-1 flex items-center justify-between gap-2 text-[0.62rem]">
                  <span className={row.usages_count ? "badge badge-gold" : "badge badge-neutral"}>
                    {ar ? `${row.usages_count} استخدام` : `${row.usages_count} usages`}
                  </span>
                  <span className="text-ink-soft/60">{formatDate(row.created_at, locale)}</span>
                </div>
                <div className="mt-2 flex gap-1.5">
                  <button type="button" className="btn btn-ghost btn-sm flex-1 !px-2 !text-[0.65rem]" onClick={() => openEdit(row)}>
                    {ar ? "تعديل" : "Edit"}
                  </button>
                  <button type="button" className="btn btn-danger btn-sm flex-1 !px-2 !text-[0.65rem]" onClick={() => remove(row)}>
                    {ar ? "حذف" : "Delete"}
                  </button>
                </div>
              </div>
            </article>
          ))}
        </div>
      )}

      {meta && meta.last_page > 1 ? (
        <div className="mt-5 flex justify-center gap-2">
          <button type="button" className="btn btn-ghost btn-sm" disabled={page <= 1} onClick={() => setPage(page - 1)}>
            {ar ? "السابق" : "Previous"}
          </button>
          <span className="grid place-items-center px-2 text-xs text-ink-soft">
            {page} / {meta.last_page}
          </span>
          <button type="button" className="btn btn-ghost btn-sm" disabled={page >= meta.last_page} onClick={() => setPage(page + 1)}>
            {ar ? "التالي" : "Next"}
          </button>
        </div>
      ) : null}

      <Modal open={uploadOpen} title={ar ? "رفع صورة" : "Upload image"} onClose={() => setUploadOpen(false)} footer={
        <>
          <button type="button" className="btn btn-ghost btn-sm" onClick={() => setUploadOpen(false)}>{ar ? "إلغاء" : "Cancel"}</button>
          <button type="button" className="btn btn-primary btn-sm" onClick={upload} disabled={uploading}>
            {uploading ? "…" : ar ? "رفع" : "Upload"}
          </button>
        </>
      }>
        <div className="space-y-4">
          <Field label={ar ? "الملف (JPG/PNG/WebP، حتى 5MB)" : "File (JPG/PNG/WebP, max 5MB)"}>
            <input
              ref={fileRef}
              type="file"
              accept="image/jpeg,image/png,image/webp"
              className="input"
              onChange={(event) => setUploadFile(event.target.files?.[0] || null)}
            />
          </Field>
          <Field label={ar ? "وصف بديل (عربي)" : "Alt text (Arabic)"}>
            <input className="input" value={uploadMeta.alt_ar} onChange={(event) => setUploadMeta({ ...uploadMeta, alt_ar: event.target.value })} />
          </Field>
          <Field label={ar ? "وصف بديل (إنجليزي)" : "Alt text (English)"}>
            <input className="input" dir="ltr" value={uploadMeta.alt_en} onChange={(event) => setUploadMeta({ ...uploadMeta, alt_en: event.target.value })} />
          </Field>
          <Field label={ar ? "عنوان" : "Title"}>
            <input className="input" value={uploadMeta.title} onChange={(event) => setUploadMeta({ ...uploadMeta, title: event.target.value })} />
          </Field>
          {uploadFile ? (
            <img src={URL.createObjectURL(uploadFile)} alt="" className="max-h-52 w-full rounded-xl object-contain" />
          ) : null}
        </div>
      </Modal>

      <Modal open={!!editing} title={ar ? "بيانات الصورة" : "Image metadata"} onClose={() => setEditing(null)} footer={
        <>
          <button type="button" className="btn btn-ghost btn-sm" onClick={() => setEditing(null)}>{ar ? "إلغاء" : "Cancel"}</button>
          <button type="button" className="btn btn-primary btn-sm" onClick={saveEdit} disabled={saving}>
            {saving ? "…" : ar ? "حفظ" : "Save"}
          </button>
        </>
      }>
        {editing ? (
          <div className="space-y-4">
            <img src={editing.url} alt="" className="max-h-56 w-full rounded-xl object-contain" />
            <Field label={ar ? "وصف بديل (عربي)" : "Alt text (Arabic)"}>
              <input className="input" value={form.alt_ar} onChange={(event) => setForm({ ...form, alt_ar: event.target.value })} />
            </Field>
            <Field label={ar ? "وصف بديل (إنجليزي)" : "Alt text (English)"}>
              <input className="input" dir="ltr" value={form.alt_en} onChange={(event) => setForm({ ...form, alt_en: event.target.value })} />
            </Field>
            <Field label={ar ? "عنوان" : "Title"}>
              <input className="input" value={form.title} onChange={(event) => setForm({ ...form, title: event.target.value })} />
            </Field>
            {editing.usages?.length ? (
              <div className="rounded-lg bg-paper-2/70 px-3 py-2 text-[0.7rem] text-ink-soft">
                {ar ? "مستخدمة في:" : "Used in:"}{" "}
                {editing.usages.map((usage) => `${usage.type}:${usage.title || usage.id}`).join(", ")}
              </div>
            ) : null}
          </div>
        ) : null}
      </Modal>
    </div>
  );
}
