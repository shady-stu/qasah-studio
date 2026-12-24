"use client";

import {
  Children,
  cloneElement,
  createContext,
  isValidElement,
  useCallback,
  useContext,
  useEffect,
  useId,
  useRef,
  useState,
} from "react";
import { apiClient } from "@/lib/api";
import { dict } from "@/lib/dictionary";
import { pick } from "@/lib/locale";

export const AdminContext = createContext(null);

export function useAdmin() {
  const ctx = useContext(AdminContext);
  if (!ctx) throw new Error("useAdmin must be used inside AdminShell");
  return ctx;
}

export function useAdminDict() {
  const { locale } = useAdmin();
  return dict(locale);
}

const ICONS = {
  dashboard: "M4 13h6V4H4v9Zm0 7h6v-4H4v4Zm10 0h6v-9h-6v9Zm0-16v4h6V4h-6Z",
  document: "M7 3h7l4 4v14H7V3Zm7 1.5V8h3.5M10 12h5M10 16h5",
  pen: "m4 20 4.5-1 10-10a2.1 2.1 0 0 0-3-3l-10 10L4 20Zm9.5-13.5 3 3",
  scissors: "M6 6a2 2 0 1 0 0.01 0ZM6 18a2 2 0 1 0 .01 0ZM8 7.5 18 17M8 16.5 18 7",
  tag: "M3 12V4h8l9 9-7 7-10-8Zm4-4h.01",
  image: "M4 5h16v14H4V5Zm3 9 3-3 3 3 3-4 4 5M9 9.5h.01",
  calendar: "M4 6h16v14H4V6Zm0 4h16M8 3v4m8-4v4M8 14h3m2 0h3m-8 3h3m2 0h3",
  inbox: "M4 13h5l1 3h4l1-3h5M4 13V5h16v8M4 13v6h16v-6",
  map: "M12 21s7-5.5 7-11a7 7 0 1 0-14 0c0 5.5 7 11 7 11Zm0-8.5a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z",
  user: "M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-8 9a8 8 0 0 1 16 0",
  clock: "M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0-13v5l3 2",
  menu: "M4 7h16M4 12h16M4 17h16",
  settings:
    "M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm8-3 1.5-2.6-2-3.5h-3L15 3h-6l-1.5 3h-3l-2 3.5L4 12l-1.5 2.6 2 3.5h3L9 21h6l1.5-3h3l2-3.5L20 12Z",
  users: "M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 10a7 7 0 0 1 14 0m2-10a3 3 0 1 0 0-6m2 18a6 6 0 0 0-4-5.7",
  sparkles: "M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3Zm7 10 1 3 3 1-3 1-1 3-1-3-3-1 3-1 1-3Z",
  logout: "M15 12H3m4-4-4 4 4 4m6-11h7v14h-7",
  plus: "M12 5v14M5 12h14",
  trash: "M4 7h16M9 7V4h6v3m-8 0 1 14h8l1-14",
  search: "m20 20-4.5-4.5M18 11a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z",
  close: "M6 6l12 12M18 6 6 18",
  chevron: "m9 6 6 6-6 6",
  check: "m5 13 4 4L19 7",
  star: "m12 2.5 2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4 6.1 20.5l1.2-6.5L2.5 9.4l6.6-.9z",
  external: "M14 4h6v6M20 4l-9 9M19 13v6H5V5h6",
};

export function Icon({ name, size = 18, className = "" }) {
  return (
    <svg
      width={size}
      height={size}
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      strokeWidth="1.7"
      strokeLinecap="round"
      strokeLinejoin="round"
      aria-hidden="true"
      className={className}
    >
      <path d={ICONS[name] || ICONS.document} />
    </svg>
  );
}

export function PageHeader({ title, subtitle, actions = null }) {
  return (
    <div className="mb-7 flex flex-col gap-3 border-b border-line/70 pb-5 sm:flex-row sm:items-end sm:justify-between">
      <div className="min-w-0">
        <h1 className="display text-balance text-[1.7rem] font-extrabold leading-tight text-olive-950 sm:text-[2rem]">{title}</h1>
        {subtitle ? <p className="mt-1.5 max-w-prose text-sm leading-6 text-ink-soft">{subtitle}</p> : null}
      </div>
      {actions ? <div className="flex shrink-0 flex-wrap items-center gap-2">{actions}</div> : null}
    </div>
  );
}

export function Notice({ kind = "success", children, onClose = null }) {
  if (!children) return null;
  const styles =
    kind === "error"
      ? "border-vermilion/40 bg-vermilion-soft/50 text-vermilion-dark"
      : "border-olive-300 bg-olive-100 text-olive-900";
  return (
    <div role={kind === "error" ? "alert" : "status"} className={`notice-in mb-5 flex items-start justify-between gap-3 rounded-2xl border px-4 py-3.5 text-sm font-semibold shadow-sm ${styles}`}>
      <span className="flex items-start gap-2.5">
        <span className="mt-0.5 shrink-0">
          <Icon name={kind === "error" ? "close" : "check"} size={16} />
        </span>
        <span>{children}</span>
      </span>
      {onClose ? (
        <button type="button" onClick={onClose} aria-label="close" className="-me-1 grid h-8 w-8 shrink-0 place-items-center rounded-full opacity-70 transition hover:bg-white/40 hover:opacity-100">
          <Icon name="close" size={14} />
        </button>
      ) : null}
    </div>
  );
}

export function useNotice() {
  const [notice, setNotice] = useState(null);
  const show = useCallback((message, kind = "success") => {
    setNotice({ message, kind });
    if (typeof window !== "undefined") {
      window.setTimeout(() => setNotice(null), 4000);
    }
  }, []);
  return { notice, show, clear: () => setNotice(null) };
}

export function LoadingBlock({ label }) {
  return (
    <div className="flex flex-col items-center gap-3 py-20 text-sm font-semibold text-ink-soft" role="status">
      <span className="h-9 w-9 rounded-full border-2 border-olive-200 border-t-olive-800 spin" />
      {label || "…"}
    </div>
  );
}

export function ErrorBlock({ message, onRetry = null, retryLabel }) {
  return (
    <div className="rounded-2xl border border-vermilion/30 bg-vermilion-soft/30 px-5 py-8 text-center" role="alert">
      <span className="mx-auto mb-3 grid h-11 w-11 place-items-center rounded-full bg-white/70 text-vermilion-dark">
        <Icon name="close" size={18} />
      </span>
      <p className="text-sm font-semibold leading-6 text-vermilion-dark">{message}</p>
      {onRetry ? (
        <button type="button" className="btn btn-ghost btn-sm mt-4" onClick={onRetry}>
          {retryLabel || "↻"}
        </button>
      ) : null}
    </div>
  );
}

export function EmptyBlock({ message }) {
  return (
    <div className="flex flex-col items-center gap-3 rounded-2xl border border-dashed border-line bg-white/40 px-5 py-10 text-center">
      <span className="grid h-11 w-11 place-items-center rounded-full bg-olive-100 text-olive-700">
        <Icon name="inbox" size={18} />
      </span>
      <p className="text-sm font-semibold leading-6 text-ink-soft">{message}</p>
    </div>
  );
}

export function Table({ columns, children, empty = null, count = 0 }) {
  if (count === 0 && empty) return empty;
  return (
    <div className="table-wrap">
      <table className="table">
        <thead>
          <tr>
            {columns.map((column) => (
              <th key={column}>{column}</th>
            ))}
          </tr>
        </thead>
        <tbody>{children}</tbody>
      </table>
    </div>
  );
}

export function Pagination({ meta, onPage, locale }) {
  if (!meta || !meta.last_page || meta.last_page <= 1) return null;
  const d = dict(locale);
  return (
    <div className="mt-5 flex flex-wrap items-center justify-between gap-3 text-sm text-ink-soft">
      <span className="font-semibold tabular-nums">
        {d["admin.pagination"]
          .replace("{page}", meta.current_page)
          .replace("{pages}", meta.last_page)}
      </span>
      <div className="flex gap-2">
        <button
          type="button"
          className="btn btn-ghost btn-sm"
          disabled={meta.current_page <= 1}
          onClick={() => onPage(meta.current_page - 1)}
        >
          {d["admin.prev"]}
        </button>
        <button
          type="button"
          className="btn btn-ghost btn-sm"
          disabled={meta.current_page >= meta.last_page}
          onClick={() => onPage(meta.current_page + 1)}
        >
          {d["admin.next"]}
        </button>
      </div>
    </div>
  );
}

export function Modal({ open, title, onClose, children, footer = null, wide = false }) {
  const titleId = useId();
  const dialogRef = useRef(null);
  const closeRef = useRef(onClose);
  const previousFocus = useRef(null);

  useEffect(() => {
    closeRef.current = onClose;
  }, [onClose]);

  useEffect(() => {
    if (!open) return;
    previousFocus.current = document.activeElement;
    const previousOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";

    const focusableSelector =
      'button:not([disabled]), a[href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
    const focusTimer = window.setTimeout(() => {
      dialogRef.current?.querySelector(focusableSelector)?.focus();
    }, 0);

    function onKey(event) {
      if (event.key === "Escape") {
        event.preventDefault();
        closeRef.current?.();
        return;
      }
      if (event.key !== "Tab" || !dialogRef.current) return;
      const focusable = [...dialogRef.current.querySelectorAll(focusableSelector)].filter(
        (element) => element.getClientRects().length > 0
      );
      if (!focusable.length) {
        event.preventDefault();
        dialogRef.current.focus();
        return;
      }
      const first = focusable[0];
      const last = focusable[focusable.length - 1];
      if (event.shiftKey && (document.activeElement === first || !dialogRef.current.contains(document.activeElement))) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    }

    document.addEventListener("keydown", onKey);
    return () => {
      window.clearTimeout(focusTimer);
      document.removeEventListener("keydown", onKey);
      document.body.style.overflow = previousOverflow;
      previousFocus.current?.focus?.();
    };
  }, [open]);

  if (!open) return null;

  return (
    <div className="fixed inset-0 z-[60] flex items-center justify-center p-4">
      <button
        type="button"
        aria-label="close"
        className="absolute inset-0 bg-olive-950/50 backdrop-blur-sm"
        onClick={onClose}
      />
      <div
        ref={dialogRef}
        role="dialog"
        aria-modal="true"
        aria-labelledby={titleId}
        tabIndex={-1}
        className={`relative z-10 max-h-[90vh] w-full overflow-y-auto rounded-[20px] border border-line bg-[#fdfaf2] shadow-lift ${
          wide ? "max-w-4xl" : "max-w-xl"
        }`}
      >
        <div className="sticky top-0 z-10 flex items-center justify-between gap-3 border-b border-line bg-[#fdfaf2]/95 px-6 py-4 backdrop-blur">
          <h2 id={titleId} className="display text-lg font-extrabold text-olive-950">{title}</h2>
          <button type="button" aria-label="Close dialog" onClick={onClose} className="grid h-10 w-10 shrink-0 place-items-center rounded-full text-ink-soft transition hover:bg-paper-2 hover:text-olive-950">
            <Icon name="close" />
          </button>
        </div>
        <div className="p-6">{children}</div>
        {footer ? (
          <div className="sticky bottom-0 flex flex-wrap justify-end gap-2 border-t border-line bg-[#fdfaf2]/95 px-6 py-4 backdrop-blur">
            {footer}
          </div>
        ) : null}
      </div>
    </div>
  );
}

export function Field({ label, error, hint, children, className = "" }) {
  const generatedId = useId();
  const items = Children.toArray(children);
  const control = items.find(
    (child) =>
      isValidElement(child) &&
      typeof child.type === "string" &&
      ["input", "select", "textarea"].includes(child.type)
  );

  const message = Array.isArray(error)
    ? error[0]
    : error instanceof Object
      ? String(error?.message || "")
      : error;

  if (control) {
    const id = control.props.id || generatedId;
    const hintId = hint ? `${id}-hint` : undefined;
    const errorId = message ? `${id}-error` : undefined;
    const describedBy = [hintId, errorId].filter(Boolean).join(" ") || undefined;

    return (
      <div className={className}>
        {label ? (
          <label className="label" htmlFor={id}>
            {label}
          </label>
        ) : null}
        {items.map((child) =>
          child === control
            ? cloneElement(control, {
                id,
                "aria-invalid": message ? true : undefined,
                ...(describedBy ? { "aria-describedby": describedBy } : {}),
              })
            : child
        )}
        {hint ? (
          <p id={hintId} className="hint">
            {hint}
          </p>
        ) : null}
        {message ? (
          <p id={errorId} className="field-error">
            {message}
          </p>
        ) : null}
      </div>
    );
  }

  return (
    <div className={className} role={label ? "group" : undefined} aria-label={label || undefined}>
      {label ? <span className="label">{label}</span> : null}
      {children}
      {hint ? <p className="hint">{hint}</p> : null}
      {message ? <p className="field-error">{message}</p> : null}
    </div>
  );
}

export function Toggle({ checked, onChange, label }) {
  return (
    <label className="flex cursor-pointer items-center gap-2.5 text-sm font-semibold text-olive-900">
      <input
        type="checkbox"
        checked={!!checked}
        onChange={(event) => onChange(event.target.checked)}
        className="h-4 w-4 rounded border-line accent-[var(--color-olive-800)]"
      />
      {label}
    </label>
  );
}

export function MediaThumb({ media, size = 56, className = "" }) {
  if (!media?.url) {
    return (
      <span
        className={`grid shrink-0 place-items-center rounded-lg bg-paper-2 text-olive-500 ${className}`}
        style={{ width: size, height: size }}
      >
        <Icon name="image" size={Math.max(16, size / 3)} />
      </span>
    );
  }
  return (
    <img
      src={media.url}
      alt={pick("ar", media.alt_ar, media.alt_en) || ""}
      className={`shrink-0 rounded-lg object-cover ${className}`}
      style={{ width: size, height: size }}
      loading="lazy"
    />
  );
}

export function MediaPicker({ value, onChange, locale, label, hint }) {
  const d = dict(locale);
  const [open, setOpen] = useState(false);
  const [items, setItems] = useState([]);
  const [loading, setLoading] = useState(false);
  const [query, setQuery] = useState("");
  const [current, setCurrent] = useState(null);

  const load = useCallback(async () => {
    setLoading(true);
    try {
      const payload = await apiClient("/admin/media?per_page=100&sort=newest", { locale });
      setItems(payload.data || []);
    } catch {
      setItems([]);
    } finally {
      setLoading(false);
    }
  }, [locale]);

  useEffect(() => {
    if (!open) return;
    load();
  }, [open, load]);

  useEffect(() => {
    if (!value) {
      setCurrent(null);
      return;
    }
    const found = items.find((item) => item.id === Number(value));
    if (found) setCurrent(found);
    else {
      apiClient(`/admin/media/${value}`, { locale })
        .then((payload) => setCurrent(payload.data.media))
        .catch(() => setCurrent(null));
    }
  }, [value, items, locale]);

  const filtered = query
    ? items.filter((item) =>
        `${item.original_name} ${item.alt_ar || ""} ${item.alt_en || ""}`
          .toLowerCase()
          .includes(query.toLowerCase())
      )
    : items;

  return (
    <Field label={label} hint={hint}>
      <div className="flex flex-wrap items-center gap-3">
        <MediaThumb media={current} size={64} />
        <div className="flex flex-wrap gap-2">
          <button type="button" className="btn btn-ghost btn-sm" onClick={() => setOpen(true)}>
            {locale === "ar" ? "اختيار صورة" : "Choose image"}
          </button>
          {value ? (
            <button
              type="button"
              className="btn btn-danger btn-sm"
              onClick={() => onChange("", null)}
            >
              {d["common.clear"]}
            </button>
          ) : null}
        </div>
      </div>

      <Modal
        open={open}
        title={locale === "ar" ? "مكتبة الوسائط" : "Media library"}
        onClose={() => setOpen(false)}
        wide
      >
        <div className="mb-3 flex items-center gap-2">
          <input
            className="input"
            placeholder={d["admin.filters.search"]}
            value={query}
            onChange={(event) => setQuery(event.target.value)}
          />
        </div>
        {loading ? (
          <LoadingBlock />
        ) : filtered.length === 0 ? (
          <EmptyBlock message={d["common.noResults"]} />
        ) : (
          <div className="grid grid-cols-3 gap-3 sm:grid-cols-5">
            {filtered.map((item) => (
              <button
                key={item.id}
                type="button"
                onClick={() => {
                  onChange(item.id, item);
                  setOpen(false);
                }}
                className={`overflow-hidden rounded-xl border-2 text-start transition ${
                  Number(value) === item.id
                    ? "border-vermilion"
                    : "border-transparent hover:border-olive-300"
                }`}
              >
                <img
                  src={item.url}
                  alt={pick("ar", item.alt_ar, item.alt_en) || item.original_name}
                  className="h-24 w-full object-cover"
                  loading="lazy"
                />
                <span className="block truncate bg-white px-2 py-1 text-[0.6rem] text-ink-soft">
                  {item.original_name}
                </span>
              </button>
            ))}
          </div>
        )}
      </Modal>
    </Field>
  );
}

export function MultiMediaPicker({ value = [], onChange, locale, label }) {
  const [open, setOpen] = useState(false);
  const [items, setItems] = useState([]);
  const [selected, setSelected] = useState(value || []);

  useEffect(() => setSelected(value || []), [value]);

  useEffect(() => {
    if (!open) return;
    apiClient("/admin/media?per_page=100", { locale })
      .then((payload) => setItems(payload.data || []))
      .catch(() => setItems([]));
  }, [open, locale]);

  function toggle(id) {
    setSelected((current) =>
      current.includes(id) ? current.filter((item) => item !== id) : [...current, id]
    );
  }

  function openPicker() {
    setSelected(value || []);
    setOpen(true);
  }

  function closePicker() {
    setSelected(value || []);
    setOpen(false);
  }

  return (
    <Field label={label}>
      <div className="flex flex-wrap gap-2">
        {(value || []).map((id) => {
          const media = items.find((item) => item.id === id);
          return (
            <span key={id} className="relative">
              <MediaThumb media={media} size={56} />
            </span>
          );
        })}
        <button
          type="button"
          className="grid h-14 w-14 place-items-center rounded-lg border border-dashed border-line text-ink-soft hover:border-olive-500"
          aria-label={locale === "ar" ? "إضافة صور" : "Add images"}
          onClick={openPicker}
        >
          <Icon name="plus" size={18} />
        </button>
      </div>

      <Modal open={open} title={locale === "ar" ? "اختيار صور المعرض" : "Choose gallery images"} onClose={closePicker} wide>
        <div className="grid max-h-[60vh] grid-cols-3 gap-3 overflow-y-auto sm:grid-cols-5">
          {items.map((item) => (
            <button
              key={item.id}
              type="button"
              aria-pressed={selected.includes(item.id)}
              onClick={() => toggle(item.id)}
              className={`relative overflow-hidden rounded-xl border-2 ${
                selected.includes(item.id) ? "border-vermilion" : "border-transparent"
              }`}
            >
              <img src={item.url} alt={item.original_name} className="h-24 w-full object-cover" loading="lazy" />
              {selected.includes(item.id) ? (
                <span aria-hidden="true" className="absolute end-1 top-1 grid h-5 w-5 place-items-center rounded-full bg-vermilion text-[0.6rem] text-white">
                  ✓
                </span>
              ) : null}
            </button>
          ))}
        </div>
        <div className="mt-4 flex justify-end gap-2">
          <button type="button" className="btn btn-ghost btn-sm" onClick={closePicker}>
            {dict(locale)["common.cancel"]}
          </button>
          <button
            type="button"
            className="btn btn-primary btn-sm"
            onClick={() => {
              onChange(selected);
              setOpen(false);
            }}
          >
            {dict(locale)["common.confirm"]}
          </button>
        </div>
      </Modal>
    </Field>
  );
}

export function CheckboxList({ options, value = [], onChange, emptyLabel }) {
  if (!options.length) return <p className="hint">{emptyLabel}</p>;
  return (
    <div className="grid max-h-56 gap-1.5 overflow-y-auto rounded-xl border border-line bg-white p-2 sm:grid-cols-2">
      {options.map((option) => {
        const checked = value.includes(option.id);
        return (
          <label
            key={option.id}
            className={`flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-sm ${
              checked ? "bg-olive-100 font-semibold text-olive-900" : "hover:bg-paper-2"
            }`}
          >
            <input
              type="checkbox"
              checked={checked}
              onChange={() =>
                onChange(checked ? value.filter((id) => id !== option.id) : [...value, option.id])
              }
              className="h-3.5 w-3.5 accent-[var(--color-olive-800)]"
            />
            <span className="truncate">{option.label}</span>
          </label>
        );
      })}
    </div>
  );
}
