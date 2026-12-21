import { translate } from "./dictionary";

const AR_LOCALE = "ar-PS";
const EN_LOCALE = "en-GB";

export function formatNumber(value, locale = "ar") {
  const number = Number(value ?? 0);
  if (!Number.isFinite(number)) return "0";
  return new Intl.NumberFormat(locale === "ar" ? AR_LOCALE : EN_LOCALE, {
    maximumFractionDigits: 0,
  }).format(number);
}

/** Prices are stored as decimal strings in ILS. */
export function formatPrice(value, locale = "ar") {
  const number = Number(value ?? 0);
  if (!Number.isFinite(number)) return "0 ₪";
  const formatted = new Intl.NumberFormat(
    locale === "ar" ? AR_LOCALE : EN_LOCALE,
    { minimumFractionDigits: number % 1 === 0 ? 0 : 2, maximumFractionDigits: 2 }
  ).format(number);
  return `${formatted} ₪`;
}

export function formatDuration(minutes, locale = "ar") {
  if (minutes === null || minutes === undefined) return "—";
  const value = `${minutes} ${translate(locale, "common.minutes")}`;
  return value;
}

function parseDate(value) {
  if (!value) return null;
  if (value instanceof Date) return value;
  const text = String(value);
  if (/^\d{4}-\d{2}-\d{2}$/.test(text)) {
    // Business dates are calendar dates in Asia/Hebron.
    return new Date(`${text}T12:00:00+02:00`);
  }
  const date = new Date(text);
  return Number.isNaN(date.getTime()) ? null : date;
}

export function formatDate(value, locale = "ar", options = {}) {
  const date = parseDate(value);
  if (!date) return "";
  return new Intl.DateTimeFormat(locale === "ar" ? AR_LOCALE : EN_LOCALE, {
    timeZone: "Asia/Hebron",
    year: "numeric",
    month: "long",
    day: "numeric",
    ...options,
  }).format(date);
}

export function formatDateShort(value, locale = "ar") {
  return formatDate(value, locale, { month: "short", day: "numeric" });
}

export function formatDateTime(value, locale = "ar") {
  const date = parseDate(value);
  if (!date) return "";
  return new Intl.DateTimeFormat(locale === "ar" ? AR_LOCALE : EN_LOCALE, {
    timeZone: "Asia/Hebron",
    year: "numeric",
    month: "long",
    day: "numeric",
    hour: "2-digit",
    minute: "2-digit",
  }).format(date);
}

/** Extract HH:mm from an ISO local string or time string. */
export function timeOf(value) {
  if (!value) return "";
  const match = String(value).match(/(?:T|\s)(\d{2}):(\d{2})/);
  return match ? `${match[1]}:${match[2]}` : String(value).slice(0, 5);
}

export function weekdayName(dayOfWeek, locale = "ar") {
  return translate(locale, `weekday.${dayOfWeek}`);
}

export function readingTime(minutes, locale = "ar") {
  const value = minutes || 1;
  return locale === "ar"
    ? `${formatNumber(value, locale)} ${translate(locale, "blog.readingTime")}`
    : `${value} ${translate(locale, "blog.readingTime")}`;
}

/** Today's calendar date in Asia/Hebron as YYYY-MM-DD. */
export function todayInHebron() {
  return new Intl.DateTimeFormat("en-CA", {
    timeZone: "Asia/Hebron",
    year: "numeric",
    month: "2-digit",
    day: "2-digit",
  }).format(new Date());
}

export function addDays(isoDate, days) {
  const date = parseDate(isoDate);
  if (!date) return isoDate;
  date.setUTCDate(date.getUTCDate() + days);
  const y = date.getUTCFullYear();
  const m = String(date.getUTCMonth() + 1).padStart(2, "0");
  const d = String(date.getUTCDate()).padStart(2, "0");
  return `${y}-${m}-${d}`;
}
