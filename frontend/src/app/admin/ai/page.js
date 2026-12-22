"use client";

import Link from "next/link";
import { useCallback, useEffect, useState } from "react";
import { apiClient, ApiError } from "@/lib/api";
import {
  useAdmin,
  useNotice,
  PageHeader,
  LoadingBlock,
  Notice,
  Field,
  Modal,
  Icon,
} from "@/components/admin/ui";
import { dict } from "@/lib/dictionary";
import { field } from "@/lib/locale";
import { formatDateTime } from "@/lib/format";

const FEATURES = [
  "service_description",
  "article_draft",
  "summary",
  "seo_metadata",
  "improve_text",
];
const TONES = ["professional", "warm", "playful", "premium", "concise"];
const LENGTHS = ["short", "medium", "long"];

function slugify(value) {
  const slug = String(value || "")
    .toLowerCase()
    .trim()
    .replace(/[^a-z0-9]+/g, "-")
    .replace(/^-+|-+$/g, "")
    .slice(0, 100);
  return slug.length >= 3 ? slug : `draft-${Date.now().toString(36)}`;
}

export default function AdminAiPage() {
  const { locale, user } = useAdmin();
  const ar = locale === "ar";
  const d = dict(locale);
  const { notice, show, clear } = useNotice();

  const [form, setForm] = useState({
    feature: "service_description",
    content_type: "service",
    subject: "",
    category_id: "",
    tone: "warm",
    locale: "ar",
    length: "medium",
    keywords: "",
    audience: "",
    instructions: "",
    existing_text: "",
  });
  const [generating, setGenerating] = useState(false);
  const [variants, setVariants] = useState(null);
  const [variantIndex, setVariantIndex] = useState(0);
  const [generationId, setGenerationId] = useState(null);
  const [generationMeta, setGenerationMeta] = useState(null);

  const [categories, setCategories] = useState({ post: [], service: [] });
  const [savePanel, setSavePanel] = useState(false);
  const [draft, setDraft] = useState({ category_id: "", slug: "", price: "60", duration: "45", arabic_title: "", arabic_body: "" });
  const [savingDraft, setSavingDraft] = useState(false);
  const [createdDraft, setCreatedDraft] = useState(null);
  const [errors, setErrors] = useState({});

  const [history, setHistory] = useState([]);
  const [historyLoading, setHistoryLoading] = useState(true);
  const [historyDetail, setHistoryDetail] = useState(null);
  const [historyDetailLoading, setHistoryDetailLoading] = useState(false);

  const loadHistory = useCallback(async () => {
    setHistoryLoading(true);
    try {
      const payload = await apiClient("/admin/ai/generations?per_page=8", { locale });
      setHistory(payload.data || []);
    } catch {
      setHistory([]);
    } finally {
      setHistoryLoading(false);
    }
  }, [locale]);

  useEffect(() => {
    loadHistory();
    apiClient("/admin/categories?type=post&per_page=100", { locale })
      .then((payload) => setCategories((current) => ({ ...current, post: payload.data || [] })))
      .catch(() => {});
    apiClient("/admin/categories?type=service&per_page=100", { locale })
      .then((payload) => setCategories((current) => ({ ...current, service: payload.data || [] })))
      .catch(() => {});
  }, [loadHistory, locale]);

  function update(key, value) {
    setForm((current) => ({ ...current, [key]: value }));
  }

  async function openHistory(item) {
    setHistoryDetail({ id: item.id });
    setHistoryDetailLoading(true);
    try {
      const payload = await apiClient(`/admin/ai/generations/${item.id}`, { locale });
      setHistoryDetail(payload.data.generation);
    } catch (err) {
      show(err?.message || "load error", "error");
      setHistoryDetail(null);
    } finally {
      setHistoryDetailLoading(false);
    }
  }

  async function generate() {
    if (!form.subject.trim() && form.feature !== "improve_text") {
      show(d["admin.ai.needSubject"], "error");
      return;
    }
    if (form.feature === "improve_text" && !form.existing_text.trim()) {
      show(ar ? "أدخل النص المطلوب تحسينه." : "Add the text to improve.", "error");
      return;
    }

    setGenerating(true);
    setVariants(null);
    setSavePanel(false);
    setErrors({});
    try {
      const body = {
        feature: form.feature,
        content_type: form.content_type,
        subject: form.subject.trim() || null,
        tone: form.tone,
        locale: form.locale,
        length: form.length,
        ...(form.keywords.trim()
          ? { keywords: form.keywords.split(",").map((word) => word.trim()).filter(Boolean).slice(0, 10) }
          : {}),
        ...(form.audience.trim() ? { audience: form.audience.trim() } : {}),
        ...(form.instructions.trim() ? { instructions: form.instructions.trim() } : {}),
        ...(form.feature === "improve_text" ? { existing_text: form.existing_text.trim() } : {}),
        ...(form.category_id ? { category_id: Number(form.category_id) } : {}),
      };
      const payload = await apiClient("/admin/ai/generate", { method: "POST", locale, body });
      setVariants(payload.data.variants);
      setVariantIndex(0);
      setGenerationId(payload.data.generation_id);
      setGenerationMeta({ provider: payload.data.provider, model: payload.data.model });
      setDraft({
        category_id:
          form.content_type === "post"
            ? String(categories.post[0]?.id || "")
            : form.content_type === "service"
              ? String(categories.service[0]?.id || "")
              : "",
        slug: slugify(form.subject),
        price: "60",
        duration: "45",
        arabic_title: "",
        arabic_body: "",
      });
      show(ar ? "تم توليد الاقتراح. راجعه وعدّله قبل الحفظ." : "Suggestion generated. Review and edit before saving.");
      loadHistory();
    } catch (err) {
      if (err instanceof ApiError && err.code === "AI_REFUSED") {
        show(d["admin.ai.refused"], "error");
      } else if (err instanceof ApiError && err.code === "AI_LIMIT_EXCEEDED") {
        show(d["admin.ai.limit"], "error");
      } else if (err instanceof ApiError && err.code === "AI_GENERATION_FAILED") {
        show(d["admin.ai.failed"], "error");
      } else if (err?.status === 403) {
        show(d["admin.ai.permission"], "error");
      } else {
        show(err?.message || d["admin.ai.failed"], "error");
      }
    } finally {
      setGenerating(false);
    }
  }

  function updateVariant(fieldName, value) {
    setVariants((current) =>
      current.map((variant, index) =>
        index === variantIndex ? { ...variant, [fieldName]: value } : variant
      )
    );
  }

  const variant = variants?.[variantIndex] || null;
  const keywordList = Array.isArray(variant?.suggested_keywords) ? variant.suggested_keywords : [];

  async function saveDraft() {
    if (!variant) return;
    setSavingDraft(true);
    setErrors({});

    const subject = form.subject.trim() || (ar ? "مسودة جديدة" : "New draft");
    const title = (variant.meta_title || subject).trim();
    const isEnglish = variant.locale === "en";
    if (isEnglish) {
      const requiredErrors = {};
      if (!draft.arabic_title.trim()) {
        const key = form.content_type === "service" ? "name_ar" : "title_ar";
        requiredErrors[key] = [ar ? "أدخل عنواناً عربياً صريحاً للمسودة." : "Enter an explicit Arabic title for the draft."];
      }
      if (form.content_type === "post" && !draft.arabic_body.trim()) {
        requiredErrors.body_ar = [ar ? "أدخل المحتوى العربي؛ لن ننسخ النص الإنجليزي إلى الحقل العربي." : "Enter Arabic body content; English text is never copied into Arabic fields."];
      }
      if (Object.keys(requiredErrors).length) {
        setErrors(requiredErrors);
        show(ar ? "أكمل الحقول العربية المطلوبة قبل الحفظ." : "Complete the required Arabic fields before saving.", "error");
        setSavingDraft(false);
        return;
      }
    }
    const arabicTitle = isEnglish ? draft.arabic_title.trim() : subject;
    const arabicBody = isEnglish ? draft.arabic_body.trim() : null;
    const slug = draft.slug.trim() || slugify(subject);

    let path = "";
    let body = null;

    if (form.content_type === "post") {
      path = "/admin/posts";
      body = {
        category_id: Number(draft.category_id),
        slug,
        title_ar: arabicTitle,
        ...(isEnglish ? { title_en: title } : { title_en: null }),
        excerpt_ar: isEnglish ? null : variant.summary || null,
        body_ar: isEnglish ? arabicBody : variant.body || subject,
        ...(isEnglish ? { body_en: variant.body } : {}),
        seo_title_ar: isEnglish ? null : variant.meta_title || null,
        ...(isEnglish ? { seo_title_en: variant.meta_title } : {}),
        seo_description_ar: isEnglish ? null : variant.meta_description || null,
        ...(isEnglish ? { seo_description_en: variant.meta_description } : {}),
        ...(keywordList.length ? {} : {}),
        status: "draft",
      };
    } else if (form.content_type === "service") {
      path = "/admin/services";
      body = {
        category_id: Number(draft.category_id),
        type: "service",
        slug,
        name_ar: arabicTitle,
        ...(isEnglish ? { name_en: title } : { name_en: null }),
        short_description_ar: isEnglish ? null : variant.summary || null,
        description_ar: isEnglish ? arabicBody || null : variant.body || null,
        ...(isEnglish ? { description_en: variant.body } : {}),
        price_ils: String(Number(draft.price || 0)),
        duration_minutes: Number(draft.duration || 30),
        barber_ids: [],
        seo_title_ar: isEnglish ? null : variant.meta_title || null,
        ...(isEnglish ? { seo_title_en: variant.meta_title } : {}),
        seo_description_ar: isEnglish ? null : variant.meta_description || null,
        ...(isEnglish ? { seo_description_en: variant.meta_description } : {}),
        status: "draft",
      };
    } else {
      path = "/admin/pages";
      body = {
        slug,
        title_ar: arabicTitle,
        ...(isEnglish ? { title_en: title } : { title_en: null }),
        excerpt_ar: isEnglish ? null : variant.summary || null,
        body_ar: isEnglish ? arabicBody : variant.body || subject,
        ...(isEnglish ? { body_en: variant.body } : {}),
        seo_title_ar: isEnglish ? null : variant.meta_title || null,
        ...(isEnglish ? { seo_title_en: variant.meta_title } : {}),
        seo_description_ar: isEnglish ? null : variant.meta_description || null,
        ...(isEnglish ? { seo_description_en: variant.meta_description } : {}),
        status: "draft",
      };
    }

    try {
      const response = await apiClient(path, { method: "POST", locale, body });
      const created =
        response.data.post || response.data.service || response.data.page;
      show(ar ? `تم حفظ المسودة (#${created?.id}).` : `Draft saved (#${created?.id}).`);
      setCreatedDraft({ type: form.content_type, id: created?.id });
      setSavePanel(false);
    } catch (err) {
      if (err instanceof ApiError && err.errors) {
        setErrors(err.errors);
      }
      show(String(Object.values(err?.errors || {}).flat()[0] || err?.message || "save error"), "error");
    } finally {
      setSavingDraft(false);
    }
  }

  const categoryOptions = form.content_type === "post" ? categories.post : categories.service;
  const showCategory = form.content_type !== "page";

  return (
    <div>
      <PageHeader
        title={d["admin.ai.title"]}
        subtitle={d["admin.ai.subtitle"]}
      />

      {notice ? <Notice kind={notice.kind} onClose={clear}>{notice.message}</Notice> : null}

      <div className="grid items-start gap-5 xl:grid-cols-[0.9fr_1.3fr]">
        <section className="admin-card p-5">
          <div className="grid gap-4 sm:grid-cols-2">
            <Field label={d["admin.ai.feature"]} className="sm:col-span-2">
              <select
                className="select"
                value={form.feature}
                onChange={(event) => {
                  const feature = event.target.value;
                  update("feature", feature);
                  if (feature === "service_description") update("content_type", "service");
                  else if (feature !== "summary" && feature !== "seo_metadata" && feature !== "improve_text" && form.content_type === "service") update("content_type", "post");
                }}
              >
                {FEATURES.map((feature) => (
                  <option key={feature} value={feature}>{d[`admin.ai.feature.${feature}`]}</option>
                ))}
              </select>
            </Field>

            <Field label={d["admin.ai.contentType"]}>
              <select className="select" value={form.content_type} onChange={(event) => update("content_type", event.target.value)}>
                <option value="post">{d["admin.ai.contentType.post"]}</option>
                <option value="service">{d["admin.ai.contentType.service"]}</option>
                <option value="page">{d["admin.ai.contentType.page"]}</option>
              </select>
            </Field>

            {showCategory ? (
              <Field label={ar ? "التصنيف" : "Category"}>
                <select className="select" value={form.category_id} onChange={(event) => update("category_id", event.target.value)}>
                  <option value="">{ar ? "بدون" : "None"}</option>
                  {categoryOptions.map((category) => (
                    <option key={category.id} value={category.id}>{field(category, "name", locale)}</option>
                  ))}
                </select>
              </Field>
            ) : null}

            <Field label={d["admin.ai.subject"]} className="sm:col-span-2">
              <input
                className="input"
                value={form.subject}
                onChange={(event) => update("subject", event.target.value)}
                placeholder={ar ? "مثال: باقة العريس، العناية باللحية شتاءً" : "e.g. Groom package, winter beard care"}
              />
            </Field>

            {form.feature === "improve_text" ? (
              <Field label={d["admin.ai.existing"]} className="sm:col-span-2">
                <textarea className="textarea" rows={5} value={form.existing_text} onChange={(event) => update("existing_text", event.target.value)} />
              </Field>
            ) : null}

            <Field label={d["admin.ai.tone"]}>
              <select className="select" value={form.tone} onChange={(event) => update("tone", event.target.value)}>
                {TONES.map((tone) => (
                  <option key={tone} value={tone}>{d[`admin.ai.tone.${tone}`]}</option>
                ))}
              </select>
            </Field>

            <Field label={d["admin.ai.locale"]}>
              <select className="select" value={form.locale} onChange={(event) => update("locale", event.target.value)}>
                <option value="ar">{d["admin.ai.locale.ar"]}</option>
                <option value="en">{d["admin.ai.locale.en"]}</option>
                <option value="both">{d["admin.ai.locale.both"]}</option>
              </select>
            </Field>

            <Field label={d["admin.ai.length"]}>
              <select className="select" value={form.length} onChange={(event) => update("length", event.target.value)}>
                {LENGTHS.map((length) => (
                  <option key={length} value={length}>{d[`admin.ai.length.${length}`]}</option>
                ))}
              </select>
            </Field>

            <Field label={d["admin.ai.keywords"]}>
              <input className="input" value={form.keywords} onChange={(event) => update("keywords", event.target.value)} placeholder={ar ? "حلاقة، رام الله" : "haircut, Ramallah"} />
            </Field>

            <Field label={d["admin.ai.audience"]} className="sm:col-span-2">
              <input className="input" value={form.audience} onChange={(event) => update("audience", event.target.value)} placeholder={ar ? "رجال 25–40 في رام الله" : "Men 25–40 in Ramallah"} />
            </Field>

            <Field label={d["admin.ai.instructions"]} className="sm:col-span-2">
              <textarea className="textarea" rows={2} maxLength={300} value={form.instructions} onChange={(event) => update("instructions", event.target.value)} />
            </Field>
          </div>

          <button type="button" className="btn btn-primary mt-5 w-full" onClick={generate} disabled={generating}>
            <Icon name="sparkles" size={15} />
            {generating ? d["admin.ai.generating"] : d["admin.ai.generate"]}
          </button>

          <p className="mt-3 text-center text-[0.66rem] text-ink-soft/60">{d["admin.ai.notSaved"]}</p>
        </section>

        <section className="space-y-5">
          <div className="admin-card p-5">
            <div className="mb-3 flex items-center justify-between gap-2">
              <h2 className="text-sm font-extrabold text-olive-950">
                {ar ? "الاقتراح" : "Suggestion"}
              </h2>
              {generationMeta ? (
                <span className="badge badge-neutral" dir="ltr">
                  {generationMeta.provider} · {generationMeta.model}
                </span>
              ) : null}
            </div>

            {generating ? (
              <LoadingBlock label={d["admin.ai.generating"]} />
            ) : !variants ? (
              <p className="rounded-xl border border-dashed border-line px-4 py-10 text-center text-sm text-ink-soft/60">
                {ar ? "املأ النموذج ثم اضغط «توليد الاقتراح»." : "Fill the form and press “Generate suggestion”."}
              </p>
            ) : (
              <>
                {variants.length > 1 ? (
                  <div className="mb-4 flex gap-1.5">
                    {variants.map((item, index) => (
                      <button
                        key={index}
                        type="button"
                        className="chip"
                        data-active={variantIndex === index}
                        onClick={() => setVariantIndex(index)}
                      >
                        {item.locale === "ar" ? d["admin.ai.locale.ar"] : d["admin.ai.locale.en"]}
                      </button>
                    ))}
                  </div>
                ) : null}

                <div className="space-y-4">
                  <Field label={d["admin.ai.summary"]}>
                    <textarea className="textarea" rows={2} value={variant?.summary || ""} onChange={(event) => updateVariant("summary", event.target.value)} />
                  </Field>
                  <div className="grid gap-4 sm:grid-cols-2">
                    <Field label={d["admin.ai.metaTitle"]}>
                      <input className="input" value={variant?.meta_title || ""} onChange={(event) => updateVariant("meta_title", event.target.value)} />
                    </Field>
                    <Field label={d["admin.ai.keywordsOut"]}>
                      <input
                        className="input"
                        value={keywordList.join(", ")}
                        onChange={(event) =>
                          updateVariant(
                            "suggested_keywords",
                            event.target.value.split(",").map((word) => word.trim()).filter(Boolean)
                          )
                        }
                      />
                    </Field>
                  </div>
                  <Field label={d["admin.ai.metaDescription"]}>
                    <textarea className="textarea" rows={2} maxLength={320} value={variant?.meta_description || ""} onChange={(event) => updateVariant("meta_description", event.target.value)} />
                  </Field>
                  <Field label={d["admin.ai.body"]}>
                    <textarea className="textarea font-mono text-[0.82rem]" rows={12} value={variant?.body || ""} onChange={(event) => updateVariant("body", event.target.value)} />
                  </Field>
                </div>

                <div className="mt-5 flex flex-wrap items-center gap-2">
                  <button type="button" className="btn btn-accent btn-sm" onClick={() => setSavePanel((current) => !current)}>
                    {d["admin.ai.saveDraft"]}
                  </button>
                  <span className="text-[0.66rem] text-ink-soft/60">
                    {ar ? "لن يُنشر تلقائياً — يُحفظ كمسودة فقط." : "Never auto-published — saved as a draft only."}
                  </span>
                </div>

                {createdDraft ? (
                  <div className="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-olive-300 bg-olive-100 px-4 py-3">
                    <span className="text-xs font-bold text-olive-900">
                      {ar ? `المسودة جاهزة (#${createdDraft.id})` : `Draft ready (#${createdDraft.id})`}
                    </span>
                    <Link
                      href={`/admin/${
                        createdDraft.type === "service" ? "services" : createdDraft.type === "page" ? "pages" : "posts"
                      }/${createdDraft.id}`}
                      className="btn btn-primary btn-sm"
                    >
                      {ar ? "فتح المحرّر" : "Open editor"}
                    </Link>
                  </div>
                ) : null}

                {savePanel ? (
                  <div className="mt-4 rounded-xl border border-line bg-paper-2/30 p-4">
                    <div className="grid gap-3 sm:grid-cols-2">
                      {showCategory ? (
                        <Field label={ar ? "التصنيف" : "Category"} error={errors.category_id}>
                          <select className="select" value={draft.category_id} onChange={(event) => setDraft({ ...draft, category_id: event.target.value })}>
                            <option value="">…</option>
                            {categoryOptions.map((category) => (
                              <option key={category.id} value={category.id}>{field(category, "name", locale)}</option>
                            ))}
                          </select>
                        </Field>
                      ) : null}
                      <Field label={ar ? "المعرّف (slug)" : "Slug"} error={errors.slug}>
                        <input className="input font-mono" dir="ltr" value={draft.slug} onChange={(event) => setDraft({ ...draft, slug: event.target.value })} />
                      </Field>
                      {form.content_type === "service" ? (
                        <>
                          <Field label={ar ? "السعر (شيكل)" : "Price (ILS)"} error={errors.price_ils}>
                            <input className="input" type="number" min="0" dir="ltr" value={draft.price} onChange={(event) => setDraft({ ...draft, price: event.target.value })} />
                          </Field>
                          <Field label={ar ? "المدّة (دقائق)" : "Duration (minutes)"} error={errors.duration_minutes}>
                            <input className="input" type="number" min="5" step="5" dir="ltr" value={draft.duration} onChange={(event) => setDraft({ ...draft, duration: event.target.value })} />
                          </Field>
                        </>
                      ) : null}
                    </div>
                    {variant?.locale === "en" ? (
                      <div className="mt-3 grid gap-3 border-t border-line/70 pt-3">
                        <Field
                          label={ar ? "العنوان العربي (مطلوب)" : "Arabic title (required)"}
                          error={errors.title_ar || errors.name_ar}
                        >
                          <input
                            className="input"
                            dir="rtl"
                            value={draft.arabic_title}
                            onChange={(event) => setDraft({ ...draft, arabic_title: event.target.value })}
                          />
                        </Field>
                        <Field
                          label={ar ? "المحتوى العربي" : "Arabic content"}
                          error={errors.body_ar || errors.description_ar}
                          hint={form.content_type === "post"
                            ? ar ? "مطلوب للمقال؛ لا يُنسخ الإنجليزي إلى الحقول العربية." : "Required for posts; English is never copied into Arabic fields."
                            : ar ? "اختياري لهذا النوع." : "Optional for this content type."}
                        >
                          <textarea
                            className="textarea"
                            dir="rtl"
                            rows={4}
                            value={draft.arabic_body}
                            onChange={(event) => setDraft({ ...draft, arabic_body: event.target.value })}
                          />
                        </Field>
                      </div>
                    ) : null}
                    <button type="button" className="btn btn-primary btn-sm mt-3" onClick={saveDraft} disabled={savingDraft}>
                      {savingDraft ? (ar ? "جارٍ الحفظ…" : "Saving…") : ar ? "إنشاء المسودة الآن" : "Create draft now"}
                    </button>
                    {form.content_type === "service" ? (
                      <p className="mt-2 text-[0.65rem] leading-5 text-ink-soft/70">
                        {ar
                          ? "تُحفظ الخدمة كمسودة بدون حلّاقين. أضف الحلّاقين من محرّر الخدمة قبل النشر."
                          : "The service draft has no barbers. Assign barbers in the service editor before publishing."}
                      </p>
                    ) : null}
                  </div>
                ) : null}
              </>
            )}
          </div>

          <div className="admin-card p-5">
            <div className="mb-2 flex items-center justify-between gap-2">
              <h2 className="text-sm font-extrabold text-olive-950">{d["admin.ai.history"]}</h2>
              <button type="button" className="text-[0.68rem] font-bold text-vermilion hover:underline" onClick={loadHistory}>
                ↻
              </button>
            </div>
            {historyLoading ? (
              <LoadingBlock />
            ) : history.length === 0 ? (
              <p className="py-5 text-center text-xs text-ink-soft/60">{d["common.noResults"]}</p>
            ) : (
              <ul className="divide-y divide-line/60">
                {history.map((item) => (
                  <li key={item.id}>
                    <button
                      type="button"
                      onClick={() => openHistory(item)}
                      className="flex w-full items-center justify-between gap-2 rounded-lg py-2 text-start hover:bg-paper-2/60"
                    >
                      <div className="min-w-0">
                        <p className="truncate text-xs font-semibold text-olive-950">
                          {d[`admin.ai.feature.${item.feature}`] || item.feature}
                          {user?.role === "admin" && item.user ? (
                            <span className="ms-1.5 text-[0.62rem] font-normal text-ink-soft/60">· {item.user.name}</span>
                          ) : null}
                        </p>
                        <p className="text-[0.62rem] text-ink-soft/60">{formatDateTime(item.created_at, locale)}</p>
                      </div>
                      <span className={`badge ${item.status === "success" ? "badge-olive" : item.status === "rejected" ? "badge-gold" : "badge-vermilion"}`}>
                        {item.status}
                      </span>
                    </button>
                  </li>
                ))}
              </ul>
            )}
            <p className="mt-3 text-[0.62rem] leading-5 text-ink-soft/50">
              {ar
                ? "يُسجّل كل توليد في سجل تدقيق مع حالة النجاح أو الفشل."
                : "Every generation is audited with its success or failure state."}
            </p>
          </div>
        </section>
      </div>

      <Modal
        open={!!historyDetail}
        title={ar ? "تفاصيل التوليد" : "Generation details"}
        onClose={() => setHistoryDetail(null)}
        wide
      >
        {historyDetailLoading ? (
          <LoadingBlock />
        ) : historyDetail ? (
          <div className="space-y-4 text-sm">
            <div className="flex flex-wrap items-center justify-between gap-2">
              <span className="badge badge-olive">
                {d[`admin.ai.feature.${historyDetail.feature}`] || historyDetail.feature}
              </span>
              <span className={`badge ${historyDetail.status === "success" ? "badge-olive" : historyDetail.status === "rejected" ? "badge-gold" : "badge-vermilion"}`}>
                {historyDetail.status}
              </span>
            </div>
            <dl className="grid gap-2 text-xs sm:grid-cols-2">
              <div className="flex justify-between gap-2"><dt className="text-ink-soft/70">provider</dt><dd className="font-mono" dir="ltr">{historyDetail.provider}</dd></div>
              <div className="flex justify-between gap-2"><dt className="text-ink-soft/70">model</dt><dd className="font-mono" dir="ltr">{historyDetail.model}</dd></div>
              <div className="flex justify-between gap-2"><dt className="text-ink-soft/70">tone</dt><dd className="font-semibold">{historyDetail.tone || "—"}</dd></div>
              <div className="flex justify-between gap-2"><dt className="text-ink-soft/70">locale</dt><dd className="font-semibold">{historyDetail.locale}</dd></div>
              <div className="flex justify-between gap-2"><dt className="text-ink-soft/70">tokens</dt><dd className="font-mono" dir="ltr">{historyDetail.prompt_tokens ?? "—"} / {historyDetail.completion_tokens ?? "—"}</dd></div>
              <div className="flex justify-between gap-2"><dt className="text-ink-soft/70">error</dt><dd className="font-mono" dir="ltr">{historyDetail.error_code || "—"}</dd></div>
            </dl>
            <Field label={ar ? "المدخلات" : "Input snapshot"}>
              <pre className="max-h-48 overflow-auto rounded-lg bg-paper-2/60 p-3 text-[0.68rem] leading-5" dir="ltr">
                {JSON.stringify(historyDetail.input_snapshot || {}, null, 2)}
              </pre>
            </Field>
            <Field label={ar ? "المخرجات المقترحة" : "Suggested output"}>
              {(historyDetail.output?.variants || []).length ? (
                (historyDetail.output.variants || []).map((variant, index) => (
                  <div key={index} className="mb-2 rounded-lg border border-line p-3">
                    <p className="mb-1 text-[0.62rem] font-bold text-ink-soft/60">{variant.locale}</p>
                    <p className="whitespace-pre-wrap text-[0.82rem] leading-7 text-ink-soft">
                      {variant.body || variant.summary || variant.meta_description || "—"}
                    </p>
                  </div>
                ))
              ) : (
                <p className="text-xs text-ink-soft/60">—</p>
              )}
            </Field>
          </div>
        ) : null}
      </Modal>
    </div>
  );
}
