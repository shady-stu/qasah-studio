"use client";

import { useEffect, useState } from "react";

export function getClientLocale() {
  if (typeof document === "undefined") return "ar";
  return /(?:^|;\s*)qs_locale=en(?:;|$)/.test(document.cookie) ? "en" : "ar";
}

export function setClientLocaleCookie(locale) {
  if (typeof document === "undefined") return;
  document.cookie = `qs_locale=${locale}; path=/; max-age=31536000; samesite=lax`;
}

export function useLocale(initial = null) {
  const [locale, setLocaleState] = useState(initial || "ar");

  useEffect(() => {
    if (!initial) setLocaleState(getClientLocale());
  }, [initial]);

  function setLocale(next) {
    setClientLocaleCookie(next);
    setLocaleState(next);
  }

  return [locale, setLocale];
}
