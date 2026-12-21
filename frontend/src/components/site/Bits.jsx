import Link from "next/link";
import { dict } from "@/lib/dictionary";

export function SectionHeading({
  eyebrow,
  title,
  subtitle,
  align = "start",
  tone = "light",
  action = null,
  className = "",
}) {
  const alignment =
    align === "center" ? "text-center items-center" : "text-start items-start";
  const titleColor = tone === "dark" ? "text-paper" : "text-olive-950";
  const subtitleColor = tone === "dark" ? "text-paper/65" : "text-ink-soft";

  return (
    <div className={`flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between ${className}`}>
      <div className={`flex flex-col ${alignment}`}>
        {eyebrow ? <span className="eyebrow mb-2.5">{eyebrow}</span> : null}
        <h2 className={`display text-3xl sm:text-4xl ${titleColor}`}>{title}</h2>
        {subtitle ? (
          <p className={`mt-3 max-w-2xl text-[0.98rem] leading-8 ${subtitleColor}`}>
            {subtitle}
          </p>
        ) : null}
      </div>
      {action ? <div className="shrink-0">{action}</div> : null}
    </div>
  );
}

export function ErrorPanel({ locale, message, retryHref = null }) {
  const d = dict(locale);
  return (
    <div className="mx-auto flex max-w-xl flex-col items-center gap-4 rounded-2xl border border-vermilion/30 bg-vermilion-soft/40 px-6 py-10 text-center">
      <span className="grid h-12 w-12 place-items-center rounded-full bg-vermilion text-paper">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true">
          <path d="M12 8v5m0 3.5h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" />
        </svg>
      </span>
      <div>
        <h2 className="display text-xl text-olive-950">{d["common.error"]}</h2>
        <p className="mt-1.5 text-sm leading-7 text-ink-soft">
          {message || d["common.loadError"]}
        </p>
      </div>
      {retryHref ? (
        <Link href={retryHref} className="btn btn-primary btn-sm">
          {d["common.retry"]}
        </Link>
      ) : null}
    </div>
  );
}

export function EmptyPanel({ locale, message, children = null }) {
  const d = dict(locale);
  return (
    <div className="rounded-2xl border border-dashed border-line bg-[#fcf9f1] px-6 py-14 text-center">
      <span className="mx-auto mb-3 grid h-11 w-11 place-items-center rounded-full bg-paper-2 text-olive-700">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" aria-hidden="true">
          <path d="M4 7h16M4 12h16M4 17h10" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" />
        </svg>
      </span>
      <p className="text-sm text-ink-soft">{message || d["common.noResults"]}</p>
      {children}
    </div>
  );
}

export function Ornament({ className = "" }) {
  return (
    <div className={`flex items-center gap-3 ${className}`} aria-hidden="true">
      <span className="h-1.5 w-1.5 rotate-45 bg-gold" />
      <span className="h-px w-24 bg-current opacity-20" />
      <span className="h-1.5 w-1.5 rotate-45 bg-gold" />
    </div>
  );
}

export function PageHero({ eyebrow, title, subtitle, children = null }) {
  return (
    <section className="paper-texture border-b border-line/70 bg-[#f8f3e8]">
      <div className="mx-auto max-w-6xl px-4 py-16 sm:px-6 sm:py-20">
        <div className="max-w-3xl">
          {eyebrow ? <span className="eyebrow mb-4">{eyebrow}</span> : null}
          <h1 className="display text-4xl leading-[1.15] sm:text-5xl">{title}</h1>
          {subtitle ? <p className="lede mt-5">{subtitle}</p> : null}
          {children ? <div className="mt-6">{children}</div> : null}
        </div>
      </div>
    </section>
  );
}

export function Seal({ className = "" }) {
  return (
    <div className={`seal ${className}`.trim()} aria-hidden="true">
      <span>EST.</span>
      <strong>2026</strong>
      <span>RAMALLAH</span>
    </div>
  );
}
