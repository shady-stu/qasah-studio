"use client";

import { useEffect, useState } from "react";
import { useRouter } from "next/navigation";
import { apiClient, ApiError } from "@/lib/api";
import { useAdmin, useNotice, Field, LoadingBlock, ErrorBlock, Notice } from "@/components/admin/ui";
import {
  EditorShell,
  EditorStatusBar,
  FeaturedMediaField,
  SectionCard,
  SeoFields,
} from "@/components/admin/ContentEditorBits";
import { formatDate } from "@/lib/format";

function emptyForm() {
  return {
    slug: "",
    title_ar: "",
    title_en: "",
    excerpt_ar: "",
    excerpt_en: "",
    body_ar: "",
    body_en: "",
    featured_media_id: "",
    seo: { title_ar: "", title_en: "", description_ar: "", description_en: "" },
  };
}

export default function PageEditor({ pageId = null }) {
  const { locale } = useAdmin();
  const router = useRouter();
  const ar = locale === "ar";
  const { notice, show, clear } = useNotice();

  const [form, setForm] = useState(emptyForm());
  const [current, setCurrent] = useState(null);
  const [loading, setLoading] = useState(!!pageId);
  const [loadError, setLoadError] = useState(null);
  const [saving, setSaving] = useState(null);
  const [errors, setErrors] = useState({});

  useEffect(() => {
    if (!pageId) return;
    let alive = true;
    setLoading(true);
    apiClient(`/admin/pages/${pageId}`, { locale })
      .then((payload) => {
        if (!alive) return;
        const page = payload.data.page;
        setCurrent(page);
        setForm({
          slug: page.slug || "",
          title_ar: page.title_ar || "",
          title_en: page.title_en || "",
          excerpt_ar: page.excerpt_ar || "",
          excerpt_en: page.excerpt_en || "",
          body_ar: page.body_ar || "",
          body_en: page.body_en || "",
          featured_media_id: page.featured_media?.id || "",
          seo: {
            title_ar: page.seo?.title_ar || "",
            title_en: page.seo?.title_en || "",
            description_ar: page.seo?.description_ar || "",
            description_en: page.seo?.description_en || "",
          },
        });
        setLoadError(null);
      })
      .catch((err) => alive && setLoadError(err?.message || "load error"))
      .finally(() => alive && setLoading(false));
    return () => {
      alive = false;
    };
  }, [pageId, locale]);

  function update(key, value) {
    setForm((currentForm) => ({ ...currentForm, [key]: value }));
  }

  async function save(status) {
    setSaving(status);
    setErrors({});
    const payload = {
      slug: form.slug.trim(),
      title_ar: form.title_ar.trim(),
      title_en: form.title_en.trim() || null,
      excerpt_ar: form.excerpt_ar.trim() || null,
      excerpt_en: form.excerpt_en.trim() || null,
      body_ar: form.body_ar || null,
      body_en: form.body_en || null,
      featured_media_id: form.featured_media_id ? Number(form.featured_media_id) : null,
      seo_title_ar: form.seo.title_ar || null,
      seo_title_en: form.seo.title_en || null,
      seo_description_ar: form.seo.description_ar || null,
      seo_description_en: form.seo.description_en || null,
      status,
    };

    try {
      const response = pageId
        ? await apiClient(`/admin/pages/${pageId}`, { method: "PATCH", body: payload, locale })
        : await apiClient("/admin/pages", { method: "POST", body: payload, locale });

      const page = response.data.page;
      setCurrent(page);
      show(status === "published" ? (ar ? "تم النشر." : "Published.") : ar ? "تم حفظ المسودة." : "Draft saved.");
      if (!pageId) {
        router.replace(`/admin/pages/${page.id}`);
      } else {
        router.refresh();
      }
    } catch (err) {
      if (err instanceof ApiError && err.errors) {
        setErrors(err.errors);
        const first = Object.values(err.errors).flat()[0];
        show(String(first || err.message), "error");
      } else {
        show(err?.message || (ar ? "تعذّر الحفظ." : "Could not save."), "error");
      }
    } finally {
      setSaving(null);
    }
  }

  async function remove() {
    if (!pageId || !window.confirm(ar ? "حذف الصفحة نهائياً؟" : "Delete this page permanently?")) return;
    try {
      await apiClient(`/admin/pages/${pageId}`, { method: "DELETE", locale });
      router.replace("/admin/pages");
      router.refresh();
    } catch (err) {
      show(err?.payload?.message || err?.message || "delete error", "error");
    }
  }

  if (loading) return <LoadingBlock />;
  if (loadError) return <ErrorBlock message={loadError} />;

  const status = current?.status || "draft";

  return (
    <EditorShell
      title={
        pageId
          ? ar
            ? "تعديل صفحة"
            : "Edit page"
          : ar
            ? "صفحة جديدة"
            : "New page"
      }
      aside={
        <>
          <SectionCard title={ar ? "النشر" : "Publishing"}>
            <dl className="space-y-2 text-xs text-ink-soft">
              <div className="flex justify-between gap-3">
                <dt>{ar ? "الحالة" : "Status"}</dt>
                <dd className="font-bold text-olive-950">
                  {status === "published" ? (ar ? "منشور" : "Published") : ar ? "مسودة" : "Draft"}
                </dd>
              </div>
              <div className="flex justify-between gap-3">
                <dt>{ar ? "آخر تحديث" : "Updated"}</dt>
                <dd className="font-bold text-olive-950">
                  {formatDate(current?.updated_at, locale)}
                </dd>
              </div>
              {current?.is_system ? (
                <p className="mt-2 rounded-lg bg-gold-soft/40 px-3 py-2 text-[0.68rem] leading-5 text-olive-900">
                  {ar
                    ? "هذه صفحة نظام محمية من الحذف."
                    : "This is a protected system page."}
                </p>
              ) : null}
            </dl>
          </SectionCard>

          <SectionCard title={ar ? "الصورة البارزة" : "Featured image"}>
            <FeaturedMediaField
              value={form.featured_media_id}
              onChange={(id) => update("featured_media_id", id)}
              locale={locale}
            />
          </SectionCard>

          <SectionCard title="SEO">
            <SeoFields
              seo={form.seo}
              onChange={(seo) => setForm({ ...form, seo })}
              locale={locale}
            />
          </SectionCard>
        </>
      }
    >
      {notice ? (
        <Notice kind={notice.kind} onClose={clear}>
          {notice.message}
        </Notice>
      ) : null}

      <SectionCard title={ar ? "المحتوى" : "Content"}>
        <div className="grid gap-4 sm:grid-cols-2">
          <Field label={ar ? "المعرّف (slug)" : "Slug"} error={errors.slug}>
            <input
              className="input font-mono"
              dir="ltr"
              value={form.slug}
              disabled={current?.is_system}
              onChange={(event) => update("slug", event.target.value)}
              placeholder="about"
              data-testid="page-slug"
            />
            {current?.is_system ? (
              <p className="hint">{ar ? "لا يمكن تغيير معرّف صفحة النظام." : "System page slugs cannot change."}</p>
            ) : null}
          </Field>

          <Field label={ar ? "العنوان (عربي)" : "Title (Arabic)"} error={errors.title_ar}>
            <input
              className="input"
              value={form.title_ar}
              onChange={(event) => update("title_ar", event.target.value)}
              data-testid="page-title-ar"
            />
          </Field>

          <Field label={ar ? "العنوان (إنجليزي)" : "Title (English)"} error={errors.title_en}>
            <input
              className="input"
              dir="ltr"
              value={form.title_en}
              onChange={(event) => update("title_en", event.target.value)}
            />
          </Field>

          <Field label={ar ? "مقتطف قصير (عربي)" : "Short excerpt (Arabic)"} error={errors.excerpt_ar}>
            <input
              className="input"
              value={form.excerpt_ar}
              onChange={(event) => update("excerpt_ar", event.target.value)}
            />
          </Field>

          <Field label={ar ? "مقتطف قصير (إنجليزي)" : "Short excerpt (English)"} error={errors.excerpt_en} className="sm:col-span-2">
            <input
              className="input"
              dir="ltr"
              value={form.excerpt_en}
              onChange={(event) => update("excerpt_en", event.target.value)}
            />
          </Field>

          <Field label={ar ? "المحتوى (عربي) — يدعم Markdown" : "Body (Arabic) — Markdown supported"} error={errors.body_ar} className="sm:col-span-2">
            <textarea
              className="textarea font-mono text-[0.85rem]"
              rows={14}
              value={form.body_ar}
              onChange={(event) => update("body_ar", event.target.value)}
              placeholder={"## عنوان\n\nنص الفقرة…"}
              data-testid="page-body-ar"
            />
          </Field>

          <Field label={ar ? "المحتوى (إنجليزي) — يدعم Markdown" : "Body (English) — Markdown supported"} error={errors.body_en} className="sm:col-span-2">
            <textarea
              className="textarea font-mono text-[0.85rem]"
              rows={10}
              dir="ltr"
              value={form.body_en}
              onChange={(event) => update("body_en", event.target.value)}
            />
          </Field>
        </div>
      </SectionCard>

      <EditorStatusBar
        status={status}
        saving={saving}
        onSaveDraft={() => save("draft")}
        onPublish={() => save("published")}
        onUnpublish={() => save("draft")}
        backHref="/admin/pages"
        locale={locale}
        onDelete={pageId && !current?.is_system ? remove : null}
      />
    </EditorShell>
  );
}
