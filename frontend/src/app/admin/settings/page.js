"use client";

import { useCallback, useEffect, useState } from "react";
import { apiClient } from "@/lib/api";
import {
  useAdmin,
  useNotice,
  PageHeader,
  LoadingBlock,
  ErrorBlock,
  Notice,
  Field,
  Toggle,
  MediaPicker,
} from "@/components/admin/ui";

const GROUPS = [
  { key: "brand", ar: "الهوية", en: "Brand" },
  { key: "home_hero", ar: "الواجهة", en: "Home hero" },
  { key: "contact", ar: "التواصل", en: "Contact" },
  { key: "booking", ar: "الحجز", en: "Booking" },
  { key: "seo", ar: "SEO", en: "SEO" },
  { key: "footer", ar: "التذييل", en: "Footer" },
];

const FIELDS = {
  brand: [
    { key: "name_ar", ar: "الاسم (عربي)", en: "Name (Arabic)" },
    { key: "name_en", ar: "الاسم (إنجليزي)", en: "Name (English)", ltr: true },
    { key: "tagline_ar", ar: "الشعار (عربي)", en: "Tagline (Arabic)" },
    { key: "tagline_en", ar: "الشعار (إنجليزي)", en: "Tagline (English)", ltr: true },
    { key: "primary_color", ar: "اللون الأساسي", en: "Primary color", type: "color" },
    { key: "accent_color", ar: "لون التمييز", en: "Accent color", type: "color" },
    { key: "contact_email", ar: "بريد التواصل", en: "Contact email", ltr: true },
    { key: "logo_media_id", ar: "الشعار", en: "Logo", type: "media" },
  ],
  home_hero: [
    { key: "is_active", ar: "إظهار الواجهة", en: "Show hero", type: "boolean" },
    { key: "eyebrow_ar", ar: "السطر العلوي (عربي)", en: "Eyebrow (Arabic)" },
    { key: "eyebrow_en", ar: "السطر العلوي (إنجليزي)", en: "Eyebrow (English)", ltr: true },
    { key: "title_ar", ar: "العنوان (عربي)", en: "Title (Arabic)" },
    { key: "title_en", ar: "العنوان (إنجليزي)", en: "Title (English)", ltr: true },
    { key: "subtitle_ar", ar: "الوصف (عربي)", en: "Subtitle (Arabic)", type: "textarea" },
    { key: "subtitle_en", ar: "الوصف (إنجليزي)", en: "Subtitle (English)", type: "textarea", ltr: true },
    { key: "primary_cta_label_ar", ar: "زر الحجز (عربي)", en: "Primary CTA (Arabic)" },
    { key: "primary_cta_label_en", ar: "زر الحجز (إنجليزي)", en: "Primary CTA (English)", ltr: true },
    { key: "primary_cta_url", ar: "رابط زر الحجز", en: "Primary CTA URL", ltr: true },
    { key: "secondary_cta_label_ar", ar: "الزر الثانوي (عربي)", en: "Secondary CTA (Arabic)" },
    { key: "secondary_cta_label_en", ar: "الزر الثانوي (إنجليزي)", en: "Secondary CTA (English)", ltr: true },
    { key: "secondary_cta_url", ar: "رابط الزر الثانوي", en: "Secondary CTA URL", ltr: true },
    { key: "media_id", ar: "صورة الواجهة", en: "Hero image", type: "media" },
  ],
  contact: [
    { key: "phone", ar: "الهاتف", en: "Phone", ltr: true },
    { key: "whatsapp", ar: "واتساب", en: "WhatsApp", ltr: true },
    { key: "email", ar: "البريد الإلكتروني", en: "Email", ltr: true },
    { key: "instagram_url", ar: "إنستغرام", en: "Instagram", ltr: true },
    { key: "facebook_url", ar: "فيسبوك", en: "Facebook", ltr: true },
    { key: "tiktok_url", ar: "تيك توك", en: "TikTok", ltr: true },
  ],
  booking: [
    { key: "min_notice_minutes", ar: "أقل مهلة مسبقة (دقائق)", en: "Minimum notice (minutes)", type: "number" },
    { key: "max_advance_days", ar: "أقصى تقدّم (أيام)", en: "Max advance (days)", type: "number" },
    { key: "cancellation_hours", ar: "مهلة الإلغاء (ساعات)", en: "Cancellation window (hours)", type: "number" },
    { key: "policy_ar", ar: "سياسة الحجز (عربي)", en: "Booking policy (Arabic)", type: "textarea" },
    { key: "policy_en", ar: "سياسة الحجز (إنجليزي)", en: "Booking policy (English)", type: "textarea", ltr: true },
  ],
  seo: [
    { key: "default_title_ar", ar: "عنوان الموقع (عربي)", en: "Default title (Arabic)" },
    { key: "default_title_en", ar: "عنوان الموقع (إنجليزي)", en: "Default title (English)", ltr: true },
    { key: "default_description_ar", ar: "وصف الموقع (عربي)", en: "Default description (Arabic)", type: "textarea" },
    { key: "default_description_en", ar: "وصف الموقع (إنجليزي)", en: "Default description (English)", type: "textarea", ltr: true },
    { key: "og_media_id", ar: "صورة المشاركة", en: "Social share image", type: "media" },
  ],
  footer: [
    { key: "about_ar", ar: "نبذة التذييل (عربي)", en: "Footer about (Arabic)", type: "textarea" },
    { key: "about_en", ar: "نبذة التذييل (إنجليزي)", en: "Footer about (English)", type: "textarea", ltr: true },
    { key: "copyright_ar", ar: "حقوق النشر (عربي)", en: "Copyright (Arabic)" },
    { key: "copyright_en", ar: "حقوق النشر (إنجليزي)", en: "Copyright (English)", ltr: true },
  ],
};

export default function AdminSettingsPage() {
  const { locale } = useAdmin();
  const ar = locale === "ar";
  const { notice, show, clear } = useNotice();

  const [groups, setGroups] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [active, setActive] = useState("brand");
  const [form, setForm] = useState({});
  const [saving, setSaving] = useState(false);
  const [fieldErrors, setFieldErrors] = useState({});

  const load = useCallback(async () => {
    setLoading(true);
    try {
      const payload = await apiClient("/admin/settings", { locale });
      setGroups(payload.data.groups);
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

  useEffect(() => {
    if (!groups) return;
    setForm(groups[active] || {});
    setFieldErrors({});
  }, [groups, active]);

  function update(key, value) {
    setForm((current) => ({ ...current, [key]: value }));
  }

  async function save() {
    setSaving(true);
    setFieldErrors({});
    const payload = {};
    for (const fieldDef of FIELDS[active]) {
      if (!(fieldDef.key in form)) continue;
      let value = form[fieldDef.key];
      if (fieldDef.type === "number") {
        value = value === "" || value === null ? null : Number(value);
      } else if (fieldDef.type === "boolean") {
        value = !!value;
      } else if (fieldDef.type === "media") {
        value = value ? Number(value) : null;
      } else if (typeof value === "string") {
        value = value.trim();
      }
      payload[fieldDef.key] = value;
    }

    try {
      const response = await apiClient(`/admin/settings/${active}`, {
        method: "PUT",
        locale,
        body: { settings: payload },
      });
      setGroups((current) => ({ ...current, [active]: response.data.settings }));
      show(ar ? "تم حفظ الإعدادات." : "Settings saved.");
    } catch (err) {
      if (err?.errors) {
        setFieldErrors(err.errors);
        show(String(Object.values(err.errors).flat()[0] || err.message), "error");
      } else {
        show(err?.message || "save error", "error");
      }
    } finally {
      setSaving(false);
    }
  }

  if (loading) return <LoadingBlock />;
  if (error) return <ErrorBlock message={error} onRetry={load} retryLabel={ar ? "إعادة" : "Retry"} />;

  return (
    <div>
      <PageHeader
        title={ar ? "إعدادات الموقع" : "Site settings"}
        subtitle={ar ? "الهوية، الواجهة، التواصل، الحجز، SEO، والتذييل." : "Brand, hero, contact, booking, SEO, and footer."}
        actions={
          <button type="button" className="btn btn-primary btn-sm" onClick={save} disabled={saving}>
            {saving ? (ar ? "جارٍ الحفظ…" : "Saving…") : ar ? "حفظ المجموعة" : "Save group"}
          </button>
        }
      />

      {notice ? <Notice kind={notice.kind} onClose={clear}>{notice.message}</Notice> : null}

      <div className="mb-5 flex flex-wrap gap-1.5">
        {GROUPS.map((group) => (
          <button
            key={group.key}
            type="button"
            className="chip"
            data-active={active === group.key}
            onClick={() => setActive(group.key)}
          >
            {ar ? group.ar : group.en}
          </button>
        ))}
      </div>

      <div className="admin-card p-5">
        <div className="grid gap-4 sm:grid-cols-2">
          {FIELDS[active].map((fieldDef) => {
            const value = form[fieldDef.key];
            const label = ar ? fieldDef.ar : fieldDef.en;

            if (fieldDef.type === "media") {
              return (
                <div key={fieldDef.key} className="sm:col-span-2">
                  <MediaPicker
                    value={value || ""}
                    onChange={(id) => update(fieldDef.key, id)}
                    locale={locale}
                    label={label}
                  />
                  {fieldErrors[`settings.${fieldDef.key}`] ? (
                    <p className="field-error">{String(fieldErrors[`settings.${fieldDef.key}`])}</p>
                  ) : null}
                </div>
              );
            }

            if (fieldDef.type === "boolean") {
              return (
                <div key={fieldDef.key} className="flex items-end pb-1">
                  <Toggle checked={!!value} onChange={(next) => update(fieldDef.key, next)} label={label} />
                </div>
              );
            }

            if (fieldDef.type === "textarea") {
              return (
                <Field key={fieldDef.key} label={label} error={fieldErrors[`settings.${fieldDef.key}`]} className="sm:col-span-2">
                  <textarea
                    className="textarea"
                    rows={4}
                    dir={fieldDef.ltr ? "ltr" : undefined}
                    value={value ?? ""}
                    onChange={(event) => update(fieldDef.key, event.target.value)}
                  />
                </Field>
              );
            }

            if (fieldDef.type === "color") {
              return (
                <Field key={fieldDef.key} label={label} error={fieldErrors[`settings.${fieldDef.key}`]}>
                  <div className="flex items-center gap-2">
                    <input
                      type="color"
                      className="h-10 w-12 rounded border border-line bg-white"
                      value={value || "#000000"}
                      onChange={(event) => update(fieldDef.key, event.target.value)}
                      aria-label={label}
                    />
                    <input
                      className="input font-mono"
                      dir="ltr"
                      value={value ?? ""}
                      onChange={(event) => update(fieldDef.key, event.target.value)}
                    />
                  </div>
                </Field>
              );
            }

            return (
              <Field key={fieldDef.key} label={label} error={fieldErrors[`settings.${fieldDef.key}`]}>
                <input
                  className="input"
                  type={fieldDef.type === "number" ? "number" : "text"}
                  dir={fieldDef.ltr ? "ltr" : undefined}
                  value={value ?? ""}
                  onChange={(event) => update(fieldDef.key, event.target.value)}
                />
              </Field>
            );
          })}
        </div>

        <div className="mt-6 flex justify-end">
          <button type="button" className="btn btn-primary" onClick={save} disabled={saving}>
            {saving ? (ar ? "جارٍ الحفظ…" : "Saving…") : ar ? "حفظ التغييرات" : "Save changes"}
          </button>
        </div>
      </div>
    </div>
  );
}
