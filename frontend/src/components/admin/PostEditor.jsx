"use client";

import { useEffect, useState } from "react";
import { useRouter } from "next/navigation";
import { apiClient, ApiError } from "@/lib/api";
import {
  useAdmin,
  useNotice,
  Field,
  LoadingBlock,
  ErrorBlock,
  Notice,
  MultiMediaPicker,
  Toggle,
} from "@/components/admin/ui";
import {
  EditorShell,
  EditorStatusBar,
  FeaturedMediaField,
  SectionCard,
  SeoFields,
} from "@/components/admin/ContentEditorBits";
import { field } from "@/lib/locale";
import { formatDate } from "@/lib/format";

function emptyForm(categoryId = "") {
  return {
    category_id: categoryId,
    title_ar: "",
    title_en: "",
    slug: "",
    excerpt_ar: "",
    excerpt_en: "",
    body_ar: "",
    body_en: "",
    featured_media_id: "",
    gallery_media_ids: [],
    is_featured: false,
    seo: { title_ar: "", title_en: "", description_ar: "", description_en: "" },
  };
}

export default function PostEditor({ postId = null }) {
  const { locale } = useAdmin();
  const router = useRouter();
  const ar = locale === "ar";
  const { notice, show, clear } = useNotice();

  const [categories, setCategories] = useState([]);
  const [form, setForm] = useState(emptyForm());
  const [current, setCurrent] = useState(null);
  const [loading, setLoading] = useState(!!postId);
  const [loadError, setLoadError] = useState(null);
  const [saving, setSaving] = useState(null);
  const [errors, setErrors] = useState({});

  useEffect(() => {
    apiClient("/admin/categories?type=post&per_page=100", { locale })
      .then((payload) => {
        const list = payload.data || [];
        setCategories(list);
        setForm((currentForm) =>
          !postId && !currentForm.category_id && list[0]
            ? { ...currentForm, category_id: list[0].id }
            : currentForm
        );
      })
      .catch(() => setCategories([]));
  }, [locale, postId]);

  useEffect(() => {
    if (!postId) return;
    let alive = true;
    setLoading(true);
    apiClient(`/admin/posts/${postId}`, { locale })
      .then((payload) => {
        if (!alive) return;
        const post = payload.data.post;
        setCurrent(post);
        setForm({
          category_id: post.category_id,
          title_ar: post.title_ar || "",
          title_en: post.title_en || "",
          slug: post.slug || "",
          excerpt_ar: post.excerpt_ar || "",
          excerpt_en: post.excerpt_en || "",
          body_ar: post.body_ar || "",
          body_en: post.body_en || "",
          featured_media_id: post.featured_media?.id || "",
          gallery_media_ids: (post.gallery || []).map((media) => media.id),
          is_featured: !!post.is_featured,
          seo: {
            title_ar: post.seo?.title_ar || "",
            title_en: post.seo?.title_en || "",
            description_ar: post.seo?.description_ar || "",
            description_en: post.seo?.description_en || "",
          },
        });
        setLoadError(null);
      })
      .catch((err) => alive && setLoadError(err?.message || "load error"))
      .finally(() => alive && setLoading(false));
    return () => {
      alive = false;
    };
  }, [postId, locale]);

  function update(key, value) {
    setForm((currentForm) => ({ ...currentForm, [key]: value }));
  }

  async function save(status) {
    setSaving(status);
    setErrors({});
    if (!form.category_id) {
      show(ar ? "اختر تصنيفاً للمقال." : "Choose a post category.", "error");
      setSaving(null);
      return;
    }
    const payload = {
      category_id: Number(form.category_id),
      title_ar: form.title_ar.trim(),
      title_en: form.title_en.trim() || null,
      slug: form.slug.trim(),
      excerpt_ar: form.excerpt_ar.trim() || null,
      excerpt_en: form.excerpt_en.trim() || null,
      body_ar: form.body_ar || "",
      body_en: form.body_en || null,
      featured_media_id: form.featured_media_id ? Number(form.featured_media_id) : null,
      gallery_media_ids: form.gallery_media_ids,
      is_featured: !!form.is_featured,
      seo_title_ar: form.seo.title_ar || null,
      seo_title_en: form.seo.title_en || null,
      seo_description_ar: form.seo.description_ar || null,
      seo_description_en: form.seo.description_en || null,
      status,
    };

    try {
      const response = postId
        ? await apiClient(`/admin/posts/${postId}`, { method: "PATCH", body: payload, locale })
        : await apiClient("/admin/posts", { method: "POST", body: payload, locale });
      const post = response.data.post;
      setCurrent(post);
      show(status === "published" ? (ar ? "تم النشر." : "Published.") : ar ? "تم حفظ المسودة." : "Draft saved.");
      if (!postId) router.replace(`/admin/posts/${post.id}`);
      else router.refresh();
    } catch (err) {
      if (err instanceof ApiError && err.errors) {
        setErrors(err.errors);
        show(String(Object.values(err.errors).flat()[0] || err.message), "error");
      } else {
        show(err?.message || (ar ? "تعذّر الحفظ." : "Could not save."), "error");
      }
    } finally {
      setSaving(null);
    }
  }

  async function remove() {
    if (!postId || !window.confirm(ar ? "حذف المقال نهائياً؟" : "Delete this post permanently?")) return;
    try {
      await apiClient(`/admin/posts/${postId}`, { method: "DELETE", locale });
      router.replace("/admin/posts");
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
      title={postId ? (ar ? "تعديل مقال" : "Edit post") : ar ? "مقال جديد" : "New post"}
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
                <dt>{ar ? "النشر" : "Published at"}</dt>
                <dd className="font-bold text-olive-950">{formatDate(current?.published_at, locale)}</dd>
              </div>
              <div className="flex justify-between gap-3">
                <dt>{ar ? "دقائق القراءة" : "Reading time"}</dt>
                <dd className="font-bold text-olive-950">{current?.reading_minutes ?? "—"}</dd>
              </div>
            </dl>
            <div className="mt-4">
              <Toggle
                checked={form.is_featured}
                onChange={(value) => update("is_featured", value)}
                label={ar ? "مقال مميّز" : "Featured post"}
              />
            </div>
          </SectionCard>

          <SectionCard title={ar ? "التصنيف" : "Category"}>
            <Field error={errors.category_id}>
              <select
                className="select"
                value={form.category_id || ""}
                onChange={(event) => update("category_id", event.target.value)}
              >
                <option value="">{ar ? "اختر تصنيفاً" : "Choose a category"}</option>
                {categories.map((category) => (
                  <option key={category.id} value={category.id}>
                    {field(category, "name", locale)}
                  </option>
                ))}
              </select>
            </Field>
          </SectionCard>

          <SectionCard title={ar ? "الصورة البارزة" : "Featured image"}>
            <FeaturedMediaField
              value={form.featured_media_id}
              onChange={(id) => update("featured_media_id", id)}
              locale={locale}
            />
          </SectionCard>

          <SectionCard title={ar ? "معرض الصور" : "Gallery"}>
            <MultiMediaPicker
              value={form.gallery_media_ids}
              onChange={(ids) => update("gallery_media_ids", ids)}
              locale={locale}
              label={ar ? "حتى 8 صور" : "Up to 8 images"}
            />
          </SectionCard>

          <SectionCard title="SEO">
            <SeoFields seo={form.seo} onChange={(seo) => setForm({ ...form, seo })} locale={locale} />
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
          <Field label={ar ? "العنوان (عربي)" : "Title (Arabic)"} error={errors.title_ar} className="sm:col-span-2">
            <input className="input" value={form.title_ar} onChange={(event) => update("title_ar", event.target.value)} />
          </Field>

          <Field label={ar ? "العنوان (إنجليزي)" : "Title (English)"} error={errors.title_en}>
            <input className="input" dir="ltr" value={form.title_en} onChange={(event) => update("title_en", event.target.value)} />
          </Field>

          <Field label={ar ? "المعرّف (slug)" : "Slug"} error={errors.slug}>
            <input className="input font-mono" dir="ltr" value={form.slug} onChange={(event) => update("slug", event.target.value)} placeholder="winter-beard-care" />
          </Field>

          <Field label={ar ? "مقتطف (عربي)" : "Excerpt (Arabic)"} error={errors.excerpt_ar} className="sm:col-span-2">
            <textarea className="textarea" rows={2} maxLength={600} value={form.excerpt_ar} onChange={(event) => update("excerpt_ar", event.target.value)} />
          </Field>

          <Field label={ar ? "مقتطف (إنجليزي)" : "Excerpt (English)"} error={errors.excerpt_en} className="sm:col-span-2">
            <textarea className="textarea" rows={2} maxLength={600} dir="ltr" value={form.excerpt_en} onChange={(event) => update("excerpt_en", event.target.value)} />
          </Field>

          <Field label={ar ? "النص (عربي) — Markdown" : "Body (Arabic) — Markdown"} error={errors.body_ar} className="sm:col-span-2">
            <textarea className="textarea font-mono text-[0.85rem]" rows={16} value={form.body_ar} onChange={(event) => update("body_ar", event.target.value)} />
          </Field>

          <Field label={ar ? "النص (إنجليزي) — Markdown" : "Body (English) — Markdown"} error={errors.body_en} className="sm:col-span-2">
            <textarea className="textarea font-mono text-[0.85rem]" rows={12} dir="ltr" value={form.body_en} onChange={(event) => update("body_en", event.target.value)} />
          </Field>
        </div>
      </SectionCard>

      <EditorStatusBar
        status={status}
        saving={saving}
        onSaveDraft={() => save("draft")}
        onPublish={() => save("published")}
        onUnpublish={() => save("draft")}
        backHref="/admin/posts"
        locale={locale}
        onDelete={postId ? remove : null}
      />
    </EditorShell>
  );
}
