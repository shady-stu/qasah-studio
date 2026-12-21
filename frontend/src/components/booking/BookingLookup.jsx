"use client";

import { useState } from "react";
import { apiClient, ApiError } from "@/lib/api";
import { dict } from "@/lib/dictionary";
import { pick } from "@/lib/locale";
import { formatDateTime, formatPrice } from "@/lib/format";
import StatusBadge from "@/components/site/StatusBadge";

export default function BookingLookup({ locale = "ar" }) {
  const d = dict(locale);
  const [reference, setReference] = useState("");
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState(null);
  const [booking, setBooking] = useState(null);

  async function lookup(event) {
    event.preventDefault();
    const value = reference.trim().toUpperCase();
    if (!value) return;
    setLoading(true);
    setError(null);
    setBooking(null);
    try {
      const payload = await apiClient(`/bookings/${encodeURIComponent(value)}`, {
        locale,
      });
      setBooking(payload.data);
    } catch (err) {
      setError(
        err instanceof ApiError && err.status === 404
          ? d["book.lookupNotFound"]
          : err instanceof ApiError
            ? err.message
            : d["common.loadError"]
      );
    } finally {
      setLoading(false);
    }
  }

  return (
    <div className="card overflow-hidden" id="booking-lookup">
      <div className="border-b border-line/70 bg-paper-2/60 px-5 py-3">
        <h2 className="text-sm font-extrabold text-olive-950">{d["book.lookupTitle"]}</h2>
        <p className="mt-0.5 text-xs text-ink-soft/70">{d["book.lookupHint"]}</p>
      </div>

      <form onSubmit={lookup} className="flex flex-col gap-2 p-5 sm:flex-row">
        <input
          className="input sm:flex-1"
          value={reference}
          onChange={(event) => setReference(event.target.value)}
          placeholder={d["book.lookupPlaceholder"]}
          dir="ltr"
          autoComplete="off"
          aria-label={d["book.reference"]}
        />
        <button
          type="submit"
          className="btn btn-primary sm:w-auto"
          disabled={loading || !reference.trim()}
        >
          {loading ? d["common.loading"] : d["book.lookupButton"]}
        </button>
      </form>

      {error ? (
        <p className="mx-5 mb-5 rounded-xl border border-vermilion/30 bg-vermilion-soft/40 px-4 py-3 text-sm text-vermilion-dark">
          {error}
        </p>
      ) : null}

      {booking ? (
        <div className="border-t border-line/70 p-5">
          <div className="mb-3 flex flex-wrap items-center justify-between gap-2">
            <div>
              <div className="text-[0.62rem] font-bold uppercase tracking-[0.2em] text-ink-soft/60">
                {d["book.reference"]}
              </div>
              <div className="text-base font-extrabold tracking-wider text-olive-950" dir="ltr">
                {booking.reference}
              </div>
            </div>
            <StatusBadge status={booking.status} locale={locale} />
          </div>

          <dl className="divide-y divide-line/60 text-sm">
            <Row label={d["common.branch"]} value={pick(locale, booking.branch?.name_ar, booking.branch?.name_en)} />
            <Row label={d["common.service"]} value={pick(locale, booking.service?.name_ar, booking.service?.name_en)} />
            <Row label={d["common.barber"]} value={pick(locale, booking.barber?.name_ar, booking.barber?.name_en) || "—"} />
            <Row label={d["common.date"]} value={formatDateTime(booking.starts_at_local, locale)} />
            <Row label={d["common.price"]} value={formatPrice(booking.price_ils, locale)} />
          </dl>

          <p className="mt-3 rounded-lg bg-paper-2/60 px-3 py-2 text-[0.7rem] text-ink-soft/70">
            {d["book.maskedNote"]}
            {booking.customer?.name ? ` · ${booking.customer.name}` : ""}
            {booking.customer?.phone ? ` · ${booking.customer.phone}` : ""}
          </p>
        </div>
      ) : null}
    </div>
  );
}

function Row({ label, value }) {
  return (
    <div className="flex items-center justify-between gap-4 py-2.5">
      <dt className="font-semibold text-ink-soft/80">{label}</dt>
      <dd className="text-end font-bold text-olive-950">{value}</dd>
    </div>
  );
}
