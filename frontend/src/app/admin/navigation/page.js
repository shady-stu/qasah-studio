"use client";

import { useCallback, useEffect, useState } from "react";
import { apiClient, ApiError } from "@/lib/api";
import {
  useAdmin,
  useNotice,
  PageHeader,
  LoadingBlock,
  ErrorBlock,
  EmptyBlock,
  Notice,
  Modal,
  Field,
  Toggle,
  Icon,
} from "@/components/admin/ui";
import { field } from "@/lib/locale";

const LOCATIONS = [
  { value: "header", ar: "القائمة الرئيسية", en: "Header" },
  { value: "footer_quick", ar: "روابط التذييل", en: "Footer quick links" },
  { value: "footer_legal", ar: "تذييل قانوني", en: "Footer legal" },
];

const EMPTY = {
  location: "header",
  parent_id: "",
  label_ar: "",
  label_en: "",
  url: "/",
  target: "self",
  sort_order: 0,
  is_active: true,
};

function flatten(tree) {
  const out = [];
  for (const item of tree) {
    out.push({ ...item, children: undefined });
    for (const child of item.children || []) {
      out.push({ ...child, children: undefined });
    }
  }
  return out;
}

export default function AdminNavigationPage() {
  const { locale } = useAdmin();
  const ar = locale === "ar";
  const { notice, show, clear } = useNotice();

  const [tree, setTree] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [open, setOpen] = useState(false);
  const [editing, setEditing] = useState(null);
  const [form, setForm] = useState(EMPTY);
  const [errors, setErrors] = useState({});
  const [saving, setSaving] = useState(false);
  const [busy, setBusy] = useState(false);

  const load = useCallback(async () => {
    setLoading(true);
    try {
      const payload = await apiClient("/admin/navigation-items", { locale });
      setTree(payload.data || []);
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

  function openCreate(location = "header", parentId = "") {
    setEditing(null);
    setForm({ ...EMPTY, location, parent_id: parentId ? String(parentId) : "" });
    setErrors({});
    setOpen(true);
  }

  function openEdit(item) {
    setEditing(item);
    setForm({
      location: item.location,
      parent_id: item.parent_id ? String(item.parent_id) : "",
      label_ar: item.label_ar || "",
      label_en: item.label_en || "",
      url: item.url || "/",
      target: item.target || "self",
      sort_order: item.sort_order || 0,
      is_active: item.is_active !== false,
    });
    setErrors({});
    setOpen(true);
  }

  async function save() {
    setSaving(true);
    setErrors({});
    const payload = {
      location: form.location,
      parent_id: form.parent_id ? Number(form.parent_id) : null,
      label_ar: form.label_ar.trim(),
      label_en: form.label_en.trim() || null,
      url: form.url.trim(),
      target: form.target,
      sort_order: Number(form.sort_order || 0),
      is_active: !!form.is_active,
    };
    try {
      if (editing) {
        await apiClient(`/admin/navigation-items/${editing.id}`, { method: "PATCH", locale, body: payload });
        show(ar ? "تم التحديث." : "Updated.");
      } else {
        await apiClient("/admin/navigation-items", { method: "POST", locale, body: payload });
        show(ar ? "تم الإنشاء." : "Created.");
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

  async function remove(item) {
    if (!window.confirm(ar ? "حذف العنصر؟" : "Delete this item?")) return;
    try {
      await apiClient(`/admin/navigation-items/${item.id}`, { method: "DELETE", locale });
      show(ar ? "تم الحذف." : "Deleted.");
      load();
    } catch (err) {
      show(err?.message || "delete error", "error");
    }
  }

  async function move(item, direction) {
    const siblings = flatten(tree)
      .filter((candidate) => candidate.location === item.location && (candidate.parent_id || null) === (item.parent_id || null))
      .sort((a, b) => a.sort_order - b.sort_order || a.id - b.id);
    const index = siblings.findIndex((candidate) => candidate.id === item.id);
    const target = siblings[index + direction];
    if (!target) return;

    const all = flatten(tree).filter((candidate) => candidate.location === item.location);
    const payload = all.map((candidate) => {
      let sortOrder = candidate.sort_order;
      if (candidate.id === item.id) sortOrder = target.sort_order;
      if (candidate.id === target.id) sortOrder = item.sort_order;
      return {
        id: candidate.id,
        parent_id: candidate.parent_id || null,
        sort_order: sortOrder,
      };
    });

    setBusy(true);
    try {
      const response = await apiClient("/admin/navigation-items/reorder", {
        method: "PUT",
        locale,
        body: { location: item.location, items: payload },
      });
      setTree((current) => {
        const others = current.filter((node) => node.location !== item.location);
        return [...others, ...(response.data || [])];
      });
      show(ar ? "تم الترتيب." : "Reordered.");
    } catch (err) {
      show(err?.message || "reorder error", "error");
    } finally {
      setBusy(false);
    }
  }

  const headerParents = flatten(tree).filter((item) => item.location === "header" && !item.parent_id);

  return (
    <div>
      <PageHeader
        title={ar ? "التنقل" : "Navigation"}
        subtitle={ar ? "روابط الهيدر والتذييل وترتيبها." : "Header and footer links and their order."}
        actions={
          <button type="button" className="btn btn-primary btn-sm" onClick={() => openCreate("header")}>
            <Icon name="plus" size={14} />
            {ar ? "رابط جديد" : "New link"}
          </button>
        }
      />

      {notice ? <Notice kind={notice.kind} onClose={clear}>{notice.message}</Notice> : null}

      {loading ? (
        <LoadingBlock />
      ) : error ? (
        <ErrorBlock message={error} onRetry={load} retryLabel={ar ? "إعادة" : "Retry"} />
      ) : (
        <div className="grid gap-5 lg:grid-cols-3">
          {LOCATIONS.map((location) => {
            const nodes = tree.filter((node) => node.location === location.value);
            return (
              <section key={location.value} className="admin-card p-4">
                <div className="mb-3 flex items-center justify-between gap-2">
                  <h2 className="text-sm font-extrabold text-olive-950">{ar ? location.ar : location.en}</h2>
                  <button type="button" className="btn btn-ghost btn-sm !px-2" onClick={() => openCreate(location.value)}>
                    <Icon name="plus" size={12} />
                  </button>
                </div>

                {nodes.length === 0 ? (
                  <EmptyBlock message={ar ? "لا روابط." : "No links."} />
                ) : (
                  <ul className="space-y-1.5">
                    {nodes.map((node) => (
                      <li key={node.id}>
                        <NavRow
                          item={node}
                          locale={locale}
                          busy={busy}
                          onEdit={openEdit}
                          onDelete={remove}
                          onMove={move}
                        />
                        {node.children?.length ? (
                          <ul className="ms-5 mt-1 space-y-1 border-s border-line ps-2">
                            {node.children.map((child) => (
                              <li key={child.id}>
                                <NavRow
                                  item={child}
                                  child
                                  locale={locale}
                                  busy={busy}
                                  onEdit={openEdit}
                                  onDelete={remove}
                                  onMove={move}
                                />
                              </li>
                            ))}
                          </ul>
                        ) : null}
                      </li>
                    ))}
                  </ul>
                )}
              </section>
            );
          })}
        </div>
      )}

      <Modal open={open} title={editing ? (ar ? "تعديل رابط" : "Edit link") : ar ? "رابط جديد" : "New link"} onClose={() => setOpen(false)} footer={
        <>
          <button type="button" className="btn btn-ghost btn-sm" onClick={() => setOpen(false)}>{ar ? "إلغاء" : "Cancel"}</button>
          <button type="button" className="btn btn-primary btn-sm" onClick={save} disabled={saving}>{saving ? "…" : ar ? "حفظ" : "Save"}</button>
        </>
      }>
        <div className="grid gap-4 sm:grid-cols-2">
          <Field label={ar ? "الموقع" : "Location"} error={errors.location}>
            <select className="select" value={form.location} onChange={(event) => setForm({ ...form, location: event.target.value, parent_id: "" })}>
              {LOCATIONS.map((location) => (
                <option key={location.value} value={location.value}>{ar ? location.ar : location.en}</option>
              ))}
            </select>
          </Field>
          <Field label={ar ? "العنصر الأب (للهيدر فقط)" : "Parent (header only)"} error={errors.parent_id}>
            <select className="select" value={form.parent_id} onChange={(event) => setForm({ ...form, parent_id: event.target.value })}>
              <option value="">{ar ? "بدون" : "None"}</option>
              {headerParents
                .filter((parent) => parent.id !== editing?.id)
                .map((parent) => (
                  <option key={parent.id} value={parent.id}>{field(parent, "label", locale)}</option>
                ))}
            </select>
          </Field>
          <Field label={ar ? "التسمية (عربي)" : "Label (Arabic)"} error={errors.label_ar}>
            <input className="input" value={form.label_ar} onChange={(event) => setForm({ ...form, label_ar: event.target.value })} />
          </Field>
          <Field label={ar ? "التسمية (إنجليزي)" : "Label (English)"} error={errors.label_en}>
            <input className="input" dir="ltr" value={form.label_en} onChange={(event) => setForm({ ...form, label_en: event.target.value })} />
          </Field>
          <Field label={ar ? "الرابط (/path أو https)" : "URL (/path or https)"} error={errors.url} className="sm:col-span-2">
            <input className="input font-mono" dir="ltr" value={form.url} onChange={(event) => setForm({ ...form, url: event.target.value })} />
          </Field>
          <Field label={ar ? "فتح الرابط" : "Target"} error={errors.target}>
            <select className="select" value={form.target} onChange={(event) => setForm({ ...form, target: event.target.value })}>
              <option value="self">{ar ? "نفس النافذة" : "Same tab"}</option>
              <option value="blank">{ar ? "نافذة جديدة" : "New tab"}</option>
            </select>
          </Field>
          <Field label={ar ? "الترتيب" : "Sort order"} error={errors.sort_order}>
            <input className="input" type="number" min="0" dir="ltr" value={form.sort_order} onChange={(event) => setForm({ ...form, sort_order: event.target.value })} />
          </Field>
          <div className="flex items-end pb-1 sm:col-span-2">
            <Toggle checked={form.is_active} onChange={(value) => setForm({ ...form, is_active: value })} label={ar ? "ظاهر في الموقع" : "Visible on the site"} />
          </div>
        </div>
      </Modal>
    </div>
  );
}

function NavRow({ item, child = false, locale, busy, onEdit, onDelete, onMove }) {
  const ar = locale === "ar";
  return (
    <div className={`flex items-center justify-between gap-2 rounded-lg border border-line bg-white px-2.5 py-1.5 ${child ? "text-xs" : "text-sm"}`}>
      <div className="min-w-0">
        <div className="flex items-center gap-1.5">
          <span className="truncate font-semibold text-olive-950">{field(item, "label", locale)}</span>
          {!item.is_active ? <span className="badge badge-neutral">{ar ? "مخفي" : "Hidden"}</span> : null}
        </div>
        <div className="truncate font-mono text-[0.62rem] text-ink-soft/60" dir="ltr">{item.url}</div>
      </div>
      <div className="flex shrink-0 items-center gap-0.5">
        <button type="button" disabled={busy} className="rounded p-1 text-ink-soft hover:bg-paper-2" onClick={() => onMove(item, -1)} aria-label="up">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none"><path d="m6 15 6-6 6 6" stroke="currentColor" strokeWidth="2" strokeLinecap="round" /></svg>
        </button>
        <button type="button" disabled={busy} className="rounded p-1 text-ink-soft hover:bg-paper-2" onClick={() => onMove(item, 1)} aria-label="down">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none"><path d="m6 9 6 6 6-6" stroke="currentColor" strokeWidth="2" strokeLinecap="round" /></svg>
        </button>
        <button type="button" className="rounded p-1 text-olive-700 hover:bg-paper-2" onClick={() => onEdit(item)} aria-label="edit">
          <Icon name="pen" size={12} />
        </button>
        <button type="button" className="rounded p-1 text-vermilion-dark hover:bg-vermilion-soft" onClick={() => onDelete(item)} aria-label="delete">
          <Icon name="trash" size={12} />
        </button>
      </div>
    </div>
  );
}
