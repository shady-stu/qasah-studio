import { dict } from "@/lib/dictionary";
import { pick } from "@/lib/locale";

const BOOKING_STYLES = {
  pending: "badge-gold",
  confirmed: "badge-olive",
  completed: "badge-neutral",
  cancelled: "badge-vermilion",
};

const INQUIRY_STYLES = {
  new: "badge-gold",
  in_progress: "badge-olive",
  resolved: "badge-neutral",
};

export default function StatusBadge({ status, kind = "booking", locale = "ar" }) {
  const d = dict(locale);
  const styles = kind === "inquiry" ? INQUIRY_STYLES : BOOKING_STYLES;
  const key =
    kind === "inquiry"
      ? `admin.inquiries.status.${status}`
      : `book.status.${status}`;

  return (
    <span className={`badge ${styles[status] || "badge-neutral"}`}>
      {d[key] || status}
    </span>
  );
}

export function ContentStatusBadge({ status, locale = "ar" }) {
  const d = dict(locale);
  return (
    <span className={`badge ${status === "published" ? "badge-olive" : "badge-neutral"}`}>
      {status === "published" ? d["common.published"] : d["common.draft"]}
    </span>
  );
}

export function BarberCard({ barber, locale }) {
  const name = pick(locale, barber.name_ar, barber.name_en);
  const title = pick(locale, barber.title_ar, barber.title_en);
  const bio = pick(locale, barber.bio_ar, barber.bio_en);

  return (
    <article className="card p-5">
      <div className="flex items-center gap-4">
        {barber.photo?.url ? (
          <img
            src={barber.photo.url}
            alt={pick(locale, barber.photo.alt_ar, barber.photo.alt_en) || name}
            className="h-16 w-16 rounded-full object-cover ring-2 ring-gold/50"
            loading="lazy"
          />
        ) : (
          <span className="grid h-16 w-16 place-items-center rounded-full bg-olive-900 text-xl text-gold-soft">
            {String(name || "ق").charAt(0)}
          </span>
        )}
        <div>
          <h3 className="display text-lg text-olive-950">{name}</h3>
          <p className="text-xs font-semibold text-vermilion">{title}</p>
          <p className="text-[0.7rem] text-ink-soft/70">{barber.branch?.name_ar && pick(locale, barber.branch.name_ar, barber.branch.name_en)}</p>
        </div>
      </div>
      {bio ? <p className="mt-3 line-clamp-3 text-sm leading-6 text-ink-soft">{bio}</p> : null}
      {barber.services?.length ? (
        <div className="mt-3 flex flex-wrap gap-1.5">
          {barber.services.slice(0, 4).map((service) => (
            <span key={service.id} className="chip px-2.5 py-1 text-[0.68rem]">
              {pick(locale, service.name_ar, service.name_en)}
            </span>
          ))}
        </div>
      ) : null}
    </article>
  );
}
