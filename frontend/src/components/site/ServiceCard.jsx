import Link from "next/link";
import Image from "next/image";
import { dict } from "@/lib/dictionary";
import { field, pick } from "@/lib/locale";
import { formatPrice, formatDuration } from "@/lib/format";

function Plate({ service, size = "md" }) {
  const initial = (pick("ar", service.name_ar, service.name_en) || "ق").trim().charAt(0);
  return (
    <div
      className={`relative flex items-center justify-center overflow-hidden rounded-t-[18px] bg-olive-900 ${
        size === "lg" ? "h-56" : "h-40"
      }`}
    >
      <div
        className="absolute inset-0 opacity-[0.16]"
        style={{
          backgroundImage:
            "radial-gradient(circle at 30% 20%, #b99643 0, transparent 45%), radial-gradient(circle at 75% 80%, #c83824 0, transparent 40%)",
        }}
      />
      <div className="absolute inset-3 rounded-[14px] border border-white/15" />
      <span className="display relative z-10 text-6xl text-gold-soft/80">{initial}</span>
      <span className="absolute bottom-3 start-4 text-[0.62rem] font-bold uppercase tracking-[0.25em] text-paper/50">
        {service.category?.slug?.replaceAll("-", " ") || "QASAH"}
      </span>
    </div>
  );
}

export default function ServiceCard({ service, locale, className = "" }) {
  const d = dict(locale);
  const name = field(service, "name", locale);
  const description = field(service, "short_description", locale);
  const typeLabel = d[`service.type.${service.type}`] || d["service.type.service"];

  return (
    <Link
      href={`/services/${service.slug}`}
      className={`card group flex h-full flex-col overflow-hidden transition duration-200 hover:-translate-y-1 hover:shadow-lift ${className}`}
    >
      {service.featured_media?.url ? (
        <div className="relative h-40 overflow-hidden">
          <Image
            src={service.featured_media.url}
            alt={pick(locale, service.featured_media.alt_ar, service.featured_media.alt_en) || name}
            fill
            unoptimized={/^https?:\/\/(localhost|127\.0\.0\.1)/.test(service.featured_media.url)}
            sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 33vw"
            className="object-cover transition duration-500 group-hover:scale-105"
          />
          <span className="absolute start-3 top-3 rounded-full bg-olive-950/85 px-2.5 py-1 text-[0.65rem] font-bold text-paper backdrop-blur">
            {typeLabel}
          </span>
        </div>
      ) : (
        <Plate service={service} />
      )}

      <div className="flex flex-1 flex-col p-5">
        <div className="mb-1.5 flex items-center gap-2">
          <span className="badge badge-neutral">{typeLabel}</span>
          {service.is_featured ? (
            <span className="badge badge-gold">{d["common.featured"]}</span>
          ) : null}
        </div>
        <h3 className="display text-lg leading-snug text-olive-950">{name}</h3>
        {description ? (
          <p className="mt-2 line-clamp-2 flex-1 text-sm leading-6 text-ink-soft">
            {description}
          </p>
        ) : (
          <div className="flex-1" />
        )}

        <div className="mt-4 flex items-end justify-between gap-3 border-t border-line/70 pt-3">
          <div>
            <div className="text-[0.65rem] font-bold uppercase tracking-widest text-ink-soft/60">
              {d["service.priceLabel"]}
            </div>
            <div className="text-lg font-extrabold text-vermilion">
              {formatPrice(service.price_ils, locale)}
            </div>
          </div>
          {service.is_bookable && service.duration_minutes ? (
            <div className="text-end text-xs text-ink-soft">
              <div className="font-bold text-olive-900">
                {formatDuration(service.duration_minutes, locale)}
              </div>
              <div className="text-ink-soft/60">{d["cta.bookThis"]}</div>
            </div>
          ) : null}
        </div>
      </div>
    </Link>
  );
}
