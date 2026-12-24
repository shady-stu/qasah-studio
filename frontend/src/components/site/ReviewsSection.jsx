"use client";

import { useCallback, useEffect, useState } from "react";
import { apiClient, ApiError } from "@/lib/api";
import { dict, translate } from "@/lib/dictionary";
import { field } from "@/lib/locale";
import { formatDate } from "@/lib/format";

export function Stars({ value = 0, size = 16 }) {
  const filled = Math.round(Number(value) || 0);
  return (
    <span className="inline-flex items-center gap-0.5" role="img" aria-label={`${filled}/5`}>
      {[1, 2, 3, 4, 5].map((i) => (
        <svg
          key={i}
          width={size}
          height={size}
          viewBox="0 0 24 24"
          fill={i <= filled ? "currentColor" : "none"}
          stroke="currentColor"
          strokeWidth="1.8"
          strokeLinejoin="round"
          aria-hidden="true"
          className={i <= filled ? "text-gold" : "text-line"}
        >
          <path d="m12 2.5 2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4 6.1 20.5l1.2-6.5L2.5 9.4l6.6-.9z" />
        </svg>
      ))}
    </span>
  );
}

export default function ReviewsSection({ serviceId, locale = "ar", barbers = [], ratingAverage = null, reviewsCount = 0 }) {
  const d = dict(locale);
  const [reviews, setReviews] = useState([]);
  const [meta, setMeta] = useState(null);
  const [page, setPage] = useState(1);
  const [loading, setLoading] = useState(true);
  const [loadError, setLoadError] = useState(false);

  const [form, setForm] = useState({ name: "", comment: "", barber_id: "", website: "" });
  const [rating, setRating] = useState(0);
  const [hoverRating, setHoverRating] = useState(0);
  const [fieldErrors, setFieldErrors] = useState({});
  const [submitting, setSubmitting] = useState(false);
  const [sent, setSent] = useState(false);
  const [submitError, setSubmitError] = useState(null);

  const load = useCallback(async (targetPage = 1) => {
    setLoading(true);
    try {
      const payload = await apiClient(`/reviews?service_id=${serviceId}&per_page=10&page=${targetPage}`, { locale });
      setReviews(payload.data || []);
      setMeta(payload.meta || null);
      setLoadError(false);
    } catch {
      setLoadError(true);
    } finally {
      setLoading(false);
    }
  }, [serviceId, locale]);

  useEffect(() => {
    load(1);
  }, [load]);

  function update(key, value) {
    setForm((current) => ({ ...current, [key]: value }));
  }

  async function submit(event) {
    event.preventDefault();
    if (submitting) return;

    const errors = {};
    if (form.name.trim().length < 2) errors.name = form.name.trim() ? d["book.errors.validation"] : d["admin.form.required"];
    if (!rating) errors.rating = d["admin.form.required"];
    if (form.comment.trim().length < 10) errors.comment = form.comment.trim() ? d["book.errors.validation"] : d["admin.form.required"];
    setFieldErrors(errors);
    setSubmitError(null);
    if (Object.keys(errors).length) return;

    setSubmitting(true);
    try {
      await apiClient("/reviews", {
        method: "POST",
        locale,
        body: {
          service_id: serviceId,
          ...(form.barber_id ? { barber_id: Number(form.barber_id) } : {}),
          customer_name: form.name.trim(),
          rating,
          comment: form.comment.trim(),
          website: form.website,
          locale,
        },
      });
      setSent(true);
      setForm({ name: "", comment: "", barber_id: "", website: "" });
      setRating(0);
      setFieldErrors({});
    } catch (err) {
      if (err instanceof ApiError && err.errors) {
        const server = err.errors;
        setFieldErrors({
          name: server.customer_name,
          rating: server.rating,
          comment: server.comment,
          barber_id: server.barber_id,
        });
        setSubmitError(d["book.errors.validation"]);
      } else if (err instanceof ApiError && err.status === 429) {
        setSubmitError(err.message || d["common.error"]);
      } else {
        setSubmitError(d["common.loadError"]);
      }
    } finally {
      setSubmitting(false);
    }
  }

  const lastPage = meta?.last_page || 1;

  return (
    <section className="mt-16" aria-labelledby="reviews-title">
      <div className="mb-6 flex flex-wrap items-end justify-between gap-3">
        <div>
          <span className="eyebrow">{d["reviews.title"]}</span>
          <h2 id="reviews-title" className="display mt-2 text-2xl text-olive-950">
            {d["reviews.subtitle"]}
          </h2>
        </div>
        {reviewsCount > 0 && ratingAverage != null ? (
          <div className="flex items-center gap-2.5 rounded-full border border-line bg-white/70 px-4 py-2 shadow-sm">
            <Stars value={ratingAverage} size={17} />
            <span className="text-sm font-extrabold text-olive-950" dir="ltr">{ratingAverage}/5</span>
            <span className="text-xs font-semibold text-ink-soft">
              {translate(locale, "common.resultsCount", { n: reviewsCount })}
            </span>
          </div>
        ) : null}
      </div>

      <div className="grid items-start gap-6 lg:grid-cols-[1.25fr_0.85fr]">
        <div>
          {loading ? (
            <div className="space-y-3" aria-busy="true">
              {[0, 1].map((i) => (
                <div key={i} className="skeleton h-28 w-full" />
              ))}
            </div>
          ) : loadError ? (
            <div className="rounded-2xl border border-vermilion/30 bg-vermilion-soft/40 px-5 py-6 text-center">
              <p className="text-sm font-semibold text-vermilion-dark" role="alert">{d["reviews.loadError"]}</p>
              <button type="button" className="btn btn-ghost btn-sm mt-3" onClick={() => load(page)}>
                {d["common.retry"]}
              </button>
            </div>
          ) : reviews.length === 0 ? (
            <p className="rounded-2xl border border-dashed border-line bg-white/40 px-5 py-10 text-center text-sm font-semibold text-ink-soft">
              {d["reviews.empty"]}
            </p>
          ) : (
            <>
              <ul className="space-y-4">
                {reviews.map((review) => (
                  <li key={review.id} className="card p-5">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                      <span className="text-sm font-extrabold text-olive-950">{review.customer_name}</span>
                      <span className="flex items-center gap-2">
                        <Stars value={review.rating} />
                        <time className="text-[0.7rem] font-semibold text-ink-soft/70" dateTime={review.created_at}>
                          {formatDate(review.created_at, locale)}
                        </time>
                      </span>
                    </div>
                    {review.title ? (
                      <p className="mt-2 text-sm font-bold text-olive-950">{review.title}</p>
                    ) : null}
                    <p className="mt-1.5 text-sm leading-7 text-ink-soft">{review.comment}</p>
                    {review.barber ? (
                      <p className="mt-2 text-[0.7rem] font-bold text-vermilion">
                        {field(review.barber, "name", locale)}
                      </p>
                    ) : null}
                  </li>
                ))}
              </ul>
              {lastPage > 1 ? (
                <div className="mt-5 flex items-center justify-between gap-3">
                  <button
                    type="button"
                    className="btn btn-ghost btn-sm"
                    disabled={page <= 1}
                    onClick={() => { setPage(page - 1); load(page - 1); }}
                  >
                    {d["common.previous"]}
                  </button>
                  <span className="text-xs font-semibold tabular-nums text-ink-soft">{page} / {lastPage}</span>
                  <button
                    type="button"
                    className="btn btn-ghost btn-sm"
                    disabled={page >= lastPage}
                    onClick={() => { setPage(page + 1); load(page + 1); }}
                  >
                    {d["common.next"]}
                  </button>
                </div>
              ) : null}
            </>
          )}
        </div>

        <form onSubmit={submit} className="card card-pad lg:sticky lg:top-24" noValidate data-testid="review-form">
          <h3 className="display text-lg text-olive-950">{d["reviews.form.submit"]}</h3>

          <div className="mt-4">
            <label className="label" htmlFor="rv-name">{d["reviews.form.name"]} *</label>
            <input
              id="rv-name"
              className="input"
              value={form.name}
              maxLength={100}
              autoComplete="name"
              aria-invalid={Boolean(fieldErrors.name)}
              aria-describedby={fieldErrors.name ? "rv-name-error" : undefined}
              onChange={(e) => update("name", e.target.value)}
            />
            {fieldErrors.name ? <p id="rv-name-error" className="field-error">{String(fieldErrors.name)}</p> : null}
          </div>

          <div className="mt-4">
            <span className="label" id="rv-rating-label">{d["reviews.form.rating"]} *</span>
            <div className="flex items-center gap-1" role="radiogroup" aria-labelledby="rv-rating-label" aria-invalid={Boolean(fieldErrors.rating)}>
              {[1, 2, 3, 4, 5].map((value) => (
                <button
                  key={value}
                  type="button"
                  role="radio"
                  aria-checked={rating === value}
                  aria-label={`${value}/5`}
                  onClick={() => { setRating(value); setSent(false); }}
                  onMouseEnter={() => setHoverRating(value)}
                  onMouseLeave={() => setHoverRating(0)}
                  className="grid h-10 w-10 place-items-center rounded-full transition hover:bg-gold/15 focus-visible:outline-2"
                >
                  <svg
                    width="22" height="22" viewBox="0 0 24 24"
                    fill={(hoverRating || rating) >= value ? "currentColor" : "none"}
                    stroke="currentColor" strokeWidth="1.8" strokeLinejoin="round" aria-hidden="true"
                    className={(hoverRating || rating) >= value ? "text-gold" : "text-line"}
                  >
                    <path d="m12 2.5 2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4 6.1 20.5l1.2-6.5L2.5 9.4l6.6-.9z" />
                  </svg>
                </button>
              ))}
              {rating ? <span className="ms-1 text-sm font-extrabold text-olive-950" dir="ltr">{rating}/5</span> : null}
            </div>
            {fieldErrors.rating ? <p className="field-error">{String(fieldErrors.rating)}</p> : null}
          </div>

          {barbers.length > 0 ? (
            <div className="mt-4">
              <label className="label" htmlFor="rv-barber">{d["reviews.form.barber"]}</label>
              <select
                id="rv-barber"
                className="select"
                value={form.barber_id}
                aria-invalid={Boolean(fieldErrors.barber_id)}
                onChange={(e) => update("barber_id", e.target.value)}
              >
                <option value="">{d["common.none"]}</option>
                {barbers.map((barber) => (
                  <option key={barber.id} value={barber.id}>{field(barber, "name", locale)}</option>
                ))}
              </select>
              {fieldErrors.barber_id ? <p className="field-error">{String(fieldErrors.barber_id)}</p> : null}
            </div>
          ) : null}

          <div className="mt-4">
            <label className="label" htmlFor="rv-comment">{d["reviews.form.comment"]} *</label>
            <textarea
              id="rv-comment"
              className="textarea"
              rows={4}
              value={form.comment}
              maxLength={1000}
              aria-invalid={Boolean(fieldErrors.comment)}
              aria-describedby={fieldErrors.comment ? "rv-comment-error" : undefined}
              onChange={(e) => update("comment", e.target.value)}
            />
            {fieldErrors.comment ? <p id="rv-comment-error" className="field-error">{String(fieldErrors.comment)}</p> : null}
          </div>

          <div className="hidden" aria-hidden="true">
            <label htmlFor="rv-website">Website</label>
            <input id="rv-website" tabIndex={-1} autoComplete="off" value={form.website} onChange={(e) => update("website", e.target.value)} />
          </div>

          {submitError ? (
            <p role="alert" className="mt-4 rounded-xl border border-vermilion/40 bg-vermilion-soft/50 px-4 py-3 text-sm font-semibold text-vermilion-dark">
              {submitError}
            </p>
          ) : null}
          {sent ? (
            <p role="status" className="mt-4 rounded-xl border border-olive-300 bg-olive-100 px-4 py-3 text-sm font-semibold text-olive-900">
              {d["reviews.pendingNote"]}
            </p>
          ) : null}

          <button type="submit" className="btn btn-primary mt-5 w-full" disabled={submitting}>
            {submitting ? d["reviews.form.sending"] : d["reviews.form.submit"]}
          </button>
        </form>
      </div>
    </section>
  );
}
