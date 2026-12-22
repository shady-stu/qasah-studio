import Link from "next/link";
import { dict } from "@/lib/dictionary";
import { field, pick } from "@/lib/locale";
import { timeOf } from "@/lib/format";

const WEEK_ORDER = [0, 1, 2, 3, 4, 5, 6];

export function weekRows(hours) {
  if (!Array.isArray(hours) || hours.length === 0) return [];
  const byDay = new Map();
  for (const entry of hours) {
    if (!byDay.has(entry.day_of_week)) byDay.set(entry.day_of_week, entry);
  }
  return WEEK_ORDER.filter((day) => byDay.has(day)).map((day) => byDay.get(day));
}

export default function WeeklyHours({ hours, locale, compact = false }) {
  const d = dict(locale);
  const rows = weekRows(hours);
  if (!rows.length) return null;

  if (compact) {
    const today = hours[0];
    if (!today) return null;
    return (
      <span className="inline-flex items-center gap-1.5 text-sm">
        <span className="h-2 w-2 rounded-full bg-vermilion" aria-hidden="true" />
        {today.is_closed
          ? d["hours.closed"]
          : `${timeOf(today.opens_at)} — ${timeOf(today.closes_at)}`}
      </span>
    );
  }

  return (
    <ul className="divide-y divide-line/70 text-sm">
      {rows.map((row) => (
        <li key={row.day_of_week} className="flex items-center justify-between gap-4 py-2">
          <span className="font-semibold text-olive-900">
            {d[`weekday.${row.day_of_week}`]}
          </span>
          <span className={row.is_closed ? "text-vermilion-dark" : "text-ink-soft"} dir="ltr">
            {row.is_closed
              ? d["hours.closed"]
              : `${timeOf(row.opens_at)} — ${timeOf(row.closes_at)}`}
          </span>
        </li>
      ))}
    </ul>
  );
}

export function BranchCard({ branch, locale }) {
  const d = dict(locale);
  const name = field(branch, "name", locale);
  const city = field(branch, "city", locale);
  const address = field(branch, "address", locale);

  return (
    <article className="card overflow-hidden">
      {branch.photo?.url ? (
        <img
          src={branch.photo.url}
          alt={pick(locale, branch.photo.alt_ar, branch.photo.alt_en) || name}
          className="h-44 w-full object-cover"
          loading="lazy"
        />
      ) : (
        <div className="flex h-44 items-center justify-center bg-olive-800">
          <span className="display text-5xl text-gold-soft/70">ق</span>
        </div>
      )}
      <div className="p-5">
        <div className="flex items-start justify-between gap-3">
          <div>
            <h3 className="display text-xl text-olive-950">{name}</h3>
            <p className="text-xs font-bold uppercase tracking-widest text-vermilion">
              {city}
            </p>
          </div>
          <WeeklyHours hours={branch.weekly_hours} locale={locale} compact />
        </div>
        <p className="mt-3 text-sm leading-6 text-ink-soft">{address}</p>

        <div className="mt-4 flex flex-wrap items-center gap-2">
          {branch.map_url ? (
            <a
              href={branch.map_url}
              target="_blank"
              rel="noopener noreferrer"
              className="btn btn-ghost btn-sm"
            >
              {d["cta.directions"]}
            </a>
          ) : null}
          {branch.phone ? (
            <a href={`tel:${branch.phone}`} className="btn btn-ghost btn-sm" dir="ltr">
              {branch.phone}
            </a>
          ) : null}
          <Link href={`/book?branch=${encodeURIComponent(branch.slug)}`} className="btn btn-primary btn-sm ms-auto">
            {d["cta.book"]}
          </Link>
        </div>

        <div className="mt-4 border-t border-line/70 pt-3">
          <WeeklyHours hours={branch.weekly_hours} locale={locale} />
        </div>
      </div>
    </article>
  );
}
