export const LOCALE_COOKIE = "qs_locale";
export const DEFAULT_LOCALE = "ar";

export function normalizeLocale(value) {
  return value === "en" ? "en" : "ar";
}

/** Prefer the chosen locale, then the other locale, then fall back. */
export function pick(locale, ar, en) {
  const first = locale === "en" ? en : ar;
  const second = locale === "en" ? ar : en;
  if (first && String(first).trim() !== "") return first;
  if (second && String(second).trim() !== "") return second;
  return "";
}

/** Localized field of an API object, e.g. name(obj, locale) → name_ar/name_en. */
export function field(obj, base, locale) {
  if (!obj) return "";
  return pick(locale, obj[`${base}_ar`], obj[`${base}_en`]);
}

export function dirFor(locale) {
  return locale === "en" ? "ltr" : "rtl";
}
