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
  CheckboxList,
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
    type: "service",
    name_ar: "",
    name_en: "",
    slug: "",
    short_description_ar: "",
    short_description_en: "",
    description_ar: "",
    description_en: "",
    price_ils: "",
    duration_minutes: 30,
    featured_media_id: "",
    gallery_media_ids: [],
    barber_ids: [],
    is_featured: false,
    sort_order: 0,
    seo: { title_ar: "", title_en: "", description_ar: "", description_en: "" },
  };
}

const TYPES = [
  { value: "service", ar: "خدمة", en: "Service" },
  { value: "package", ar: "باقة", en: "Package" },
  { value: "product", ar: "منتج", en: "Product" },
];

export default function ServiceEditor({ serviceId = null }) {
  const { locale } = useAdmin();
  const router = useRouter();
  const ar = locale === "ar";
  const { notice, show, clear } = useNotice();

  const [categories, setCategories] = useState([]);
  const [barbers, setBarbers] = useState([]);
  const [form, setForm] = useState(emptyForm());
  const [current, setCurrent] = useState(null);
  const [loading, setLoading] = useState(!!serviceId);
  const [loadError, setLoadError] = useState(null);
  const [saving, setSaving] = useState(null);
  const [errors, setErrors] = useState({});

  useEffect(() => {
    apiClient("/admin/categories?type=service&per_page=100", { locale })
      .then((payload) => {
        const list = payload.data || [];
        setCategories(list);
        setForm((currentForm) =>
          !serviceId && !currentForm.category_id && list[0]
            ? { ...currentForm, category_id: list[0].id }
            : currentForm
        );
      })
      .catch(() => setCategories([]));

    apiClient("/admin/barbers?per_page=100&is_active=1", { locale })
      .then((payload) => setBarbers(payload.data || []))
      .catch(() => setBarbers([]));
  }, [locale, serviceId]);

  useEffect(() => {
    if (!serviceId) return;
    let alive = true;
    setLoading(true);
    apiClient(`/admin/services/${serviceId}`, { locale })
      .then((payload) => {
        if (!alive) return;
        const service = payload.data.service;
        setCurrent(service);
        setForm({
          category_id: service.category_id,
          type: service.type,
          name_ar: service.name_ar || "",
          name_en: service.name_en || "",
          slug: service.slug || "",
          short_description_ar: service.short_description_ar || "",
          short_description_en: service.short_description_en || "",
          description_ar: service.description_ar || "",
          description_en: service.description_en || "",
          price_ils: service.price_ils || "",
          duration_minutes: service.duration_minutes ?? "",
          featured_media_id: service.featured_media?.id || "",
          gallery_media_ids: (service.gallery || []).map((media) => media.id),
          barber_ids: (service.barbers || []).map((barber) => barber.id),
          is_featured: !!service.is_featured,
          sort_order: service.sort_order ?? 0,
          seo: {
            title_ar: service.seo?.title_ar || "",
            title_en: service.seo?.title_en || "",
            description_ar: service.seo?.description_ar || "",
            description_en: service.seo?.description_en || "",
          },
        });
        setLoadError(null);
      })
      .catch((err) => alive && setLoadError(err?.message || "load error"))
      .finally(() => alive && setLoading(false));
    return () => {
      alive = false;
    };
  }, [serviceId, locale]);

  function update(key, value) {
    setForm((currentForm) => ({ ...currentForm, [key]: value }));
  }

  async function save(status) {
    setSaving(status);
    setErrors({});
    if (!form.category_id) {
      show(ar ? "اختر تصنيفاً للخدمة." : "Choose a service category.", "error");
      setSaving(null);
      return;
    }

    const isProduct = form.type === "product";
    const payload = {
      category_id: Number(form.category_id),
      type: form.type,
      name_ar: form.name_ar.trim(),
      name_en: form.name_en.trim() || null,
      slug: form.slug.trim(),
      short_description_ar: form.short_description_ar.trim() || null,
      short_description_en: form.short_description_en.trim() || null,
      description_ar: form.description_ar || null,
      description_en: form.description_en || null,
      price_ils: String(form.price_ils || "0"),
      duration_minutes: isProduct ? null : Number(form.duration_minutes || 0),
      featured_media_id: form.featured_media_id ? Number(form.featured_media_id) : null,
      gallery_media_ids: form.gallery_media_ids,
      is_featured: !!form.is_featured,
      sort_order: Number(form.sort_order || 0),
      seo_title_ar: form.seo.title_ar || null,
      seo_title_en: form.seo.title_en || null,
      seo_description_ar: form.seo.description_ar || null,
      seo_description_en: form.seo.description_en || null,
      status,
    };
    if (!isProduct) payload.barber_ids = form.barber_ids;

    try {
      const response = serviceId
        ? await apiClient(`/admin/services/${serviceId}`, { method: "PATCH", body: payload, locale })
        : await apiClient("/admin/services", { method: "POST", body: payload, locale });
      const service = response.data.service;
      setCurrent(service);
      show(status === "published" ? (ar ? "تم النشر." : "Published.") : ar ? "تم حفظ المسودة." : "Draft saved.");
      if (!serviceId) router.replace(`/admin/services/${service.id}`);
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
    if (!serviceId || !window.confirm(ar ? "حذف الخدمة نهائياً؟" : "Delete this service permanently?")) return;
    try {
      await apiClient(`/admin/services/${serviceId}`, { method: "DELETE", locale });
      router.replace("/admin/services");
      router.refresh();
    } catch (err) {
      show(err?.payload?.message || err?.message || "delete error", "error");
    }
  }

  if (loading) return <LoadingBlock />;
  if (loadError) return <ErrorBlock message={loadError} />;

  const status = current?.status || "draft";
  const isProduct = form.type === "product";
  const barberOptions = barbers.map((barber) => ({
    id: barber.id,
    label: `${field(barber, "name", locale)} — ${field(barber.branch, "name", locale)}`,
  }));

  return (
    <EditorShell
      title={serviceId ? (ar ? "تعديل خدمة" : "Edit service") : ar ? "خدمة جديدة" : "New service"}
      aside={
        <>
          <SectionCard title={ar ? "التصنيف والنوع" : "Category & type"}>
            <div className="space-y-4">
              <Field label={ar ? "التصنيف" : "Category"} error={errors.category_id}>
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

              <Field label={ar ? "النوع" : "Type"} error={errors.type}>
                <div className="flex flex-wrap gap-1.5">
                  {TYPES.map((type) => (
                    <button
                      key={type.value}
                      type="button"
                      className="chip"
                      data-active={form.type === type.value}
                      onClick={() => update("type", type.value)}
                    >
                      {ar ? type.ar : type.en}
                    </button>
                  ))}
                </div>
              </Field>
            </div>
          </SectionCard>

          <SectionCard title={ar ? "النشر" : "Publishing"}>
            <dl className="space-y-2 text-xs text-ink-soft">
              <div className="flex justify-between gap-3">
                <dt>{ar ? "الحالة" : "Status"}</dt>
                <dd className="font-bold text-olive-950">
                  {status === "published" ? (ar ? "منشورة" : "Published") : ar ? "مسودة" : "Draft"}
                </dd>
              </div>
              <div className="flex justify-between gap-3">
                <dt>{ar ? "آخر تحديث" : "Updated"}</dt>
                <dd className="font-bold text-olive-950">{formatDate(current?.updated_at, locale)}</dd>
              </div>
            </dl>
            {!isProduct ? (
              <p className="mt-3 rounded-lg bg-paper-2/70 px-3 py-2 text-[0.66rem] leading-5 text-ink-soft">
                {ar
                  ? "لا يمكن نشر خدمة أو باقة قبل ربطها بحلّاق نشط واحد على الأقل."
                  : "A service or package needs at least one active barber before publishing."}
              </p>
            ) : null}
            <div className="mt-4">
              <Toggle
                checked={form.is_featured}
                onChange={(value) => update("is_featured", value)}
                label={ar ? "مميّزة على الموقع" : "Featured on the site"}
              />
            </div>
          </SectionCard>

          <SectionCard title={ar ? "الصورة البارزة" : "Featured image"}>
            <FeaturedMediaField value={form.featured_media_id} onChange={(id) => update("featured_media_id", id)} locale={locale} />
          </SectionCard>

          {!isProduct ? (
            <SectionCard title={ar ? "الحلّاقون" : "Barbers"}>
              <CheckboxList
                options={barberOptions}
                value={form.barber_ids}
                onChange={(ids) => update("barber_ids", ids)}
                emptyLabel={ar ? "لا يوجد حلّاقون نشطون." : "No active barbers."}
              />
              {errors.barber_ids ? (
                <p className="field-error">{String(errors.barber_ids)}</p>
              ) : null}
            </SectionCard>
          ) : null}

          <SectionCard title={ar ? "معرض الصور" : "Gallery"}>
            <MultiMediaPicker
              value={form.gallery_media_ids}
              onChange={(ids) => update("gallery_media_ids", ids)}
              locale={locale}
              label={ar ? "حتى 10 صور" : "Up to 10 images"}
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

      <SectionCard title={ar ? "البيانات الأساسية" : "Basics"}>
        <div className="grid gap-4 sm:grid-cols-2">
          <Field label={ar ? "الاسم (عربي)" : "Name (Arabic)"} error={errors.name_ar}>
            <input className="input" value={form.name_ar} onChange={(event) => update("name_ar", event.target.value)} />
          </Field>

          <Field label={ar ? "الاسم (إنجليزي)" : "Name (English)"} error={errors.name_en}>
            <input className="input" dir="ltr" value={form.name_en} onChange={(event) => update("name_en", event.target.value)} />
          </Field>

          <Field label={ar ? "المعرّف (slug)" : "Slug"} error={errors.slug}>
            <input className="input font-mono" dir="ltr" value={form.slug} onChange={(event) => update("slug", event.target.value)} placeholder="classic-haircut" />
          </Field>

          <Field label={ar ? "السعر (شيكل)" : "Price (ILS)"} error={errors.price_ils}>
            <input className="input" type="number" min="0" step="0.5" dir="ltr" value={form.price_ils} onChange={(event) => update("price_ils", event.target.value)} />
          </Field>

          {!isProduct ? (
            <Field label={ar ? "المدّة (دقائق، مضاعفات 5)" : "Duration (minutes, multiples of 5)"} error={errors.duration_minutes}>
              <input
                className="input"
                type="number"
                min="5"
                max="600"
                step="5"
                dir="ltr"
                value={form.duration_minutes}
                onChange={(event) => update("duration_minutes", event.target.value)}
              />
            </Field>
          ) : null}

          <Field label={ar ? "ترتيب العرض" : "Sort order"} error={errors.sort_order}>
            <input className="input" type="number" min="0" max="9999" dir="ltr" value={form.sort_order} onChange={(event) => update("sort_order", event.target.value)} />
          </Field>

          <Field label={ar ? "وصف قصير (عربي)" : "Short description (Arabic)"} error={errors.short_description_ar} className="sm:col-span-2">
            <textarea className="textarea" rows={2} maxLength={500} value={form.short_description_ar} onChange={(event) => update("short_description_ar", event.target.value)} />
          </Field>

          <Field label={ar ? "وصف قصير (إنجليزي)" : "Short description (English)"} error={errors.short_description_en} className="sm:col-span-2">
            <textarea className="textarea" rows={2} maxLength={500} dir="ltr" value={form.short_description_en} onChange={(event) => update("short_description_en", event.target.value)} />
          </Field>

          <Field label={ar ? "الوصف الكامل (عربي) — Markdown" : "Full description (Arabic) — Markdown"} error={errors.description_ar} className="sm:col-span-2">
            <textarea className="textarea font-mono text-[0.85rem]" rows={12} value={form.description_ar} onChange={(event) => update("description_ar", event.target.value)} />
          </Field>

          <Field label={ar ? "الوصف الكامل (إنجليزي) — Markdown" : "Full description (English) — Markdown"} error={errors.description_en} className="sm:col-span-2">
            <textarea className="textarea font-mono text-[0.85rem]" rows={8} dir="ltr" value={form.description_en} onChange={(event) => update("description_en", event.target.value)} />
          </Field>
        </div>
      </SectionCard>

      <EditorStatusBar
        status={status}
        saving={saving}
        onSaveDraft={() => save("draft")}
        onPublish={() => save("published")}
        onUnpublish={() => save("draft")}
        backHref="/admin/services"
        locale={locale}
        onDelete={serviceId ? remove : null}
      />
    </EditorShell>
  );
}
