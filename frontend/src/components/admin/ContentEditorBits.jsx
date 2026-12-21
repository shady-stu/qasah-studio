"use client";

import { Field, MediaPicker } from "./ui";

export function SeoFields({ seo, onChange, locale }) {
  return (
    <div className="grid gap-4 sm:grid-cols-2">
      <Field label={locale === "ar" ? "عنوان SEO (عربي)" : "SEO title (Arabic)"}>
        <input
          className="input"
          value={seo.title_ar || ""}
          onChange={(event) => onChange({ ...seo, title_ar: event.target.value })}
        />
      </Field>
      <Field label={locale === "ar" ? "عنوان SEO (إنجليزي)" : "SEO title (English)"}>
        <input
          className="input"
          value={seo.title_en || ""}
          onChange={(event) => onChange({ ...seo, title_en: event.target.value })}
          dir="ltr"
        />
      </Field>
      <Field label={locale === "ar" ? "وصف SEO (عربي)" : "SEO description (Arabic)"}>
        <textarea
          className="textarea"
          rows={3}
          maxLength={320}
          value={seo.description_ar || ""}
          onChange={(event) => onChange({ ...seo, description_ar: event.target.value })}
        />
      </Field>
      <Field label={locale === "ar" ? "وصف SEO (إنجليزي)" : "SEO description (English)"}>
        <textarea
          className="textarea"
          rows={3}
          maxLength={320}
          value={seo.description_en || ""}
          onChange={(event) => onChange({ ...seo, description_en: event.target.value })}
          dir="ltr"
        />
      </Field>
    </div>
  );
}

export function FeaturedMediaField({ value, onChange, locale }) {
  return (
    <MediaPicker
      value={value}
      onChange={onChange}
      locale={locale}
      label={locale === "ar" ? "الصورة البارزة" : "Featured image"}
      hint={
        locale === "ar"
          ? "تظهر في البطاقات ورأس الصفحة."
          : "Used on cards and page headers."
      }
    />
  );
}

export function EditorStatusBar({
  status,
  saving,
  onSaveDraft,
  onPublish,
  onUnpublish,
  backHref,
  locale,
  onDelete = null,
  extra = null,
}) {
  const ar = locale === "ar";
  const busy = !!saving;
  return (
    <div className="sticky bottom-0 z-20 -mx-4 mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-line bg-[#f7f2e7]/95 px-4 py-3 backdrop-blur sm:-mx-6 sm:px-6">
      <div className="flex items-center gap-2">
        {backHref ? (
          <a href={backHref} className="btn btn-ghost btn-sm">
            ← {ar ? "القائمة" : "List"}
          </a>
        ) : null}
        {onDelete ? (
          <button type="button" className="btn btn-danger btn-sm" onClick={onDelete} disabled={busy} data-testid="delete-content">
            {ar ? "حذف" : "Delete"}
          </button>
        ) : null}
        <span className={`badge ${status === "published" ? "badge-olive" : "badge-neutral"}`}>
          {status === "published" ? (ar ? "منشور" : "Published") : ar ? "مسودة" : "Draft"}
        </span>
      </div>

      <div className="flex flex-wrap items-center gap-2">
        {extra}
        <button type="button" className="btn btn-ghost btn-sm" onClick={onSaveDraft} disabled={busy} data-testid="save-draft">
          {saving === "draft" ? (ar ? "جارٍ الحفظ…" : "Saving…") : ar ? "حفظ كمسودة" : "Save draft"}
        </button>
        {status === "published" ? (
          <button type="button" className="btn btn-danger btn-sm" onClick={onUnpublish} disabled={busy} data-testid="unpublish">
            {ar ? "إلغاء النشر" : "Unpublish"}
          </button>
        ) : (
          <button type="button" className="btn btn-primary btn-sm" onClick={onPublish} disabled={busy} data-testid="publish">
            {saving === "published" ? (ar ? "جارٍ النشر…" : "Publishing…") : ar ? "نشر" : "Publish"}
          </button>
        )}
      </div>
    </div>
  );
}

export function EditorShell({ title, children, aside = null }) {
  return (
    <div>
      <div className="mb-5">
        <h1 className="display text-2xl text-olive-950 sm:text-3xl">{title}</h1>
      </div>
      <div className={`grid items-start gap-5 ${aside ? "xl:grid-cols-[1.6fr_0.75fr]" : ""}`}>
        <div className="space-y-5">{children}</div>
        {aside ? <div className="space-y-5">{aside}</div> : null}
      </div>
    </div>
  );
}

export function SectionCard({ title, children, className = "" }) {
  return (
    <section className={`admin-card p-5 ${className}`}>
      {title ? (
        <h2 className="mb-4 text-sm font-extrabold text-olive-950">{title}</h2>
      ) : null}
      {children}
    </section>
  );
}
