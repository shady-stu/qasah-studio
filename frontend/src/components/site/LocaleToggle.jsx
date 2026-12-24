"use client";

import { useRouter } from "next/navigation";
import { setLocaleCookie } from "@/lib/api";
import { dict } from "@/lib/dictionary";

export default function LocaleToggle({ locale, className = "" }) {
  const router = useRouter();
  const next = locale === "ar" ? "en" : "ar";

  function toggle() {
    const dirty = document.querySelector('[data-booking-active="true"], [data-contact-dirty="true"]');
    if (dirty) {
      const message = locale === "ar"
        ? "لديك بيانات غير محفوظة. سيؤدي تغيير اللغة إلى تجاهلها. هل تريد المتابعة؟"
        : "You have unsaved input. Changing language will discard it. Continue?";
      if (!window.confirm(message)) return;
    }
    // Instant switch: persist the cookie, fix <html lang/dir> immediately
    // (client transitions do not rewrite them), then refresh RSC payloads.
    // Full reload stays only as fallback if dir does not flip.
    setLocaleCookie(next);
    document.documentElement.lang = next;
    document.documentElement.dir = next === "ar" ? "rtl" : "ltr";
    router.refresh();
  }

  return (
    <button
      type="button"
      onClick={toggle}
      aria-label={dict(locale)["lang.aria"]}
      className={`inline-flex items-center gap-1.5 rounded-full border border-white/25 px-3 py-1.5 text-xs font-bold text-current transition hover:border-white/60 hover:bg-white/10 ${className}`.trim()}
    >
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <circle cx="12" cy="12" r="9" stroke="currentColor" strokeWidth="1.6" />
        <path d="M3.5 12h17M12 3c2.5 2.6 3.7 5.6 3.7 9S14.5 18.4 12 21c-2.5-2.6-3.7-5.6-3.7-9S9.5 5.6 12 3Z" stroke="currentColor" strokeWidth="1.4" />
      </svg>
      <span>{dict(locale)["lang.switch"]}</span>
    </button>
  );
}
