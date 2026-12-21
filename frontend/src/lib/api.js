const SERVER_BASE =
  process.env.API_BASE_URL || "http://127.0.0.1:8000/api/v1";

export const API_ORIGIN = process.env.NEXT_PUBLIC_API_URL || "http://localhost:8000";

export const API_BASE = `${API_ORIGIN}/api/v1`;

export const SITE_URL =
  process.env.NEXT_PUBLIC_SITE_URL || "http://localhost:3000";

/**
 * Server-side API GET used by Server Components.
 * Never throws: returns a plain result object so pages can render error states.
 * Retries once on network/5xx failures because the PHP built-in server used in
 * local demos is single-threaded and can drop parallel SSR connections.
 */
export async function apiGet(path, { locale = "ar", timeout = 15000 } = {}) {
  async function fetchOnce() {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), timeout);

    try {
      const response = await fetch(`${SERVER_BASE}${path}`, {
        headers: {
          Accept: "application/json",
          "Accept-Language": locale,
        },
        cache: "no-store",
        signal: controller.signal,
      });

      const json = await response.json().catch(() => null);

      return {
        ok: response.ok,
        status: response.status,
        data: json?.data ?? null,
        meta: json?.meta ?? null,
        error: json?.error ?? (response.ok ? null : { code: "SERVER_ERROR" }),
        errors: json?.errors ?? null,
        message: json?.message ?? null,
      };
    } catch (error) {
      return {
        ok: false,
        status: 0,
        data: null,
        meta: null,
        error: { code: "NETWORK_ERROR" },
        errors: null,
        message: error?.name === "AbortError" ? "timeout" : "network",
      };
    } finally {
      clearTimeout(timer);
    }
  }

  const first = await fetchOnce();
  if (first.status !== 0 && first.status < 500) return first;

  await new Promise((resolve) => setTimeout(resolve, 300));
  return fetchOnce();
}

/** Client-side error carrying the Laravel envelope. */
export class ApiError extends Error {
  constructor(message, status, payload) {
    super(message || "Request failed");
    this.name = "ApiError";
    this.status = status;
    this.payload = payload || null;
  }

  get code() {
    return this.payload?.error?.code || "ERROR";
  }

  get details() {
    return this.payload?.error?.details || null;
  }

  get errors() {
    return this.payload?.errors || null;
  }

  get meta() {
    return this.payload?.meta || null;
  }
}

function readCookie(name) {
  if (typeof document === "undefined") return null;
  const match = document.cookie.match(
    new RegExp("(?:^|; )" + name.replace(/([.*+?^${}()|[\]\\])/g, "\\$1") + "=([^;]*)")
  );
  return match ? decodeURIComponent(match[1]) : null;
}

let csrfReady = false;
let csrfAt = 0;

async function ensureCsrf(force = false) {
  if (csrfReady && !force && Date.now() - csrfAt < 1000 * 60 * 20) return;
  try {
    await fetch(`${API_ORIGIN}/sanctum/csrf-cookie`, {
      credentials: "include",
      headers: { Accept: "application/json" },
    });
    csrfReady = true;
    csrfAt = Date.now();
  } catch {
    // The mutation below will surface the real error if CSRF is unavailable.
  }
}

/**
 * Browser-side API client for the Laravel backend.
 * Sends the session cookie, the CSRF header and the locale header.
 */
export async function apiClient(path, options = {}) {
  const { method = "GET", body, locale = "ar", retry = true } = options;

  const headers = {
    Accept: "application/json",
    "Accept-Language": locale,
  };
  if (body !== undefined) headers["Content-Type"] = "application/json";

  if (method !== "GET" && method !== "HEAD") {
    await ensureCsrf();
    const token = readCookie("XSRF-TOKEN");
    if (token) headers["X-XSRF-TOKEN"] = token;
  }

  let response;
  try {
    response = await fetch(`${API_BASE}${path}`, {
      method,
      headers,
      credentials: "include",
      body: body !== undefined ? JSON.stringify(body) : undefined,
    });
  } catch {
    throw new ApiError(
      locale === "ar"
        ? "تعذّر الاتصال بالخادم. تحقّق من الشبكة وحاول مجدداً."
        : "Could not reach the server. Check your connection and try again.",
      0,
      { error: { code: "NETWORK_ERROR" } }
    );
  }

  if (response.status === 419 && retry && method !== "GET") {
    await ensureCsrf(true);
    return apiClient(path, { ...options, retry: false });
  }

  if (response.status === 204) return null;

  const payload = await response.json().catch(() => null);

  if (!response.ok) {
    throw new ApiError(
      payload?.message || `Request failed (${response.status})`,
      response.status,
      payload
    );
  }

  return payload;
}

/** Reset cached CSRF state (used after logout/login). */
export function resetCsrf() {
  csrfReady = false;
  csrfAt = 0;
}

/** Multipart upload used by the media library. */
export async function uploadMedia(file, meta = {}, locale = "ar", retried = false) {
  await ensureCsrf();
  const token = readCookie("XSRF-TOKEN");

  const body = new FormData();
  body.append("file", file);
  if (meta.alt_ar) body.append("alt_ar", meta.alt_ar);
  if (meta.alt_en) body.append("alt_en", meta.alt_en);
  if (meta.title) body.append("title", meta.title);

  let response;
  try {
    response = await fetch(`${API_BASE}/admin/media`, {
      method: "POST",
      credentials: "include",
      headers: {
        Accept: "application/json",
        "Accept-Language": locale,
        ...(token ? { "X-XSRF-TOKEN": token } : {}),
      },
      body,
    });
  } catch {
    throw new ApiError(
      locale === "ar" ? "تعذّر رفع الصورة." : "Could not upload the image.",
      0,
      { error: { code: "NETWORK_ERROR" } }
    );
  }

  const payload = await response.json().catch(() => null);

  if (response.status === 419 && !retried) {
    await ensureCsrf(true);
    return uploadMedia(file, meta, locale, true);
  }

  if (!response.ok) {
    throw new ApiError(
      payload?.message || `Upload failed (${response.status})`,
      response.status,
      payload
    );
  }
  return payload;
}

export function setLocaleCookie(locale) {
  if (typeof document === "undefined") return;
  document.cookie = `qs_locale=${locale}; path=/; max-age=31536000; samesite=lax`;
}
