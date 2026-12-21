"use client";

import Link from "next/link";
import { useLocale } from "@/lib/client-locale";
import { dict } from "@/lib/dictionary";

export default function SiteError({ error, reset }) {
  const [locale] = useLocale();
  const d = dict(locale);

  return (
    <div className="mx-auto flex min-h-[60vh] max-w-xl flex-col items-center justify-center px-4 py-20 text-center">
      <span className="grid h-14 w-14 place-items-center rounded-full bg-vermilion text-paper">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true">
          <path
            d="M12 8v5m0 3.5h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"
            stroke="currentColor"
            strokeWidth="1.8"
            strokeLinecap="round"
            strokeLinejoin="round"
          />
        </svg>
      </span>
      <h1 className="display mt-5 text-2xl text-olive-950">{d["common.error"]}</h1>
      <p className="mt-2 text-sm leading-7 text-ink-soft">{d["common.loadError"]}</p>
      {error?.digest ? (
        <p className="mt-2 font-mono text-[0.62rem] text-ink-soft/50" dir="ltr">
          {error.digest}
        </p>
      ) : null}
      <div className="mt-7 flex flex-wrap justify-center gap-3">
        <button type="button" onClick={reset} className="btn btn-primary">
          {d["common.retry"]}
        </button>
        <Link href="/" className="btn btn-ghost">
          {d["nav.home"]}
        </Link>
      </div>
    </div>
  );
}
