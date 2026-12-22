"use client";

import { useCallback, useEffect, useMemo, useRef, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { apiClient, ApiError } from "@/lib/api";
import { dict, translate } from "@/lib/dictionary";
import { field, pick } from "@/lib/locale";
import {
  addDays,
  formatDuration,
  formatPrice,
  timeOf,
  todayInHebron,
  weekdayName,
} from "@/lib/format";
import StatusBadge from "@/components/site/StatusBadge";
import Confetti from "@/components/site/Confetti";

const STEPS = ["branch", "service", "barber", "time", "details", "confirm"];
const PHONE_RE = /^(?:\+970|00970|0)?5[69]\d{7}$/;

function initials(name) {
  return String(name || "ق").trim().charAt(0);
}

function StepRail({ step, locale }) {
  const d = dict(locale);
  return (
    <ol className="no-scrollbar -mx-1 mb-8 flex gap-1 overflow-x-auto px-1">
      {STEPS.map((key, index) => {
        const state = index < step ? "done" : index === step ? "current" : "todo";
        return (
          <li key={key} className="flex min-w-0 flex-1 items-center gap-1.5">
            <div
              className={`flex min-w-0 flex-1 items-center gap-2 rounded-xl border px-2.5 py-2 ${
                state === "current"
                  ? "border-olive-900 bg-olive-900 text-paper"
                  : state === "done"
                    ? "border-olive-200 bg-olive-100 text-olive-900"
                    : "border-line bg-[#fcf9f1] text-ink-soft/60"
              }`}
            >
              <span
                className={`grid h-6 w-6 shrink-0 place-items-center rounded-full text-[0.68rem] font-extrabold ${
                  state === "current"
                    ? "bg-gold text-olive-950"
                    : state === "done"
                      ? "bg-olive-800 text-paper"
                      : "bg-paper-2 text-ink-soft/70"
                }`}
              >
                {state === "done" ? "✓" : index + 1}
              </span>
              <span className="truncate text-[0.72rem] font-bold sm:text-xs">
                {d[`book.steps.${key}`]}
              </span>
            </div>
          </li>
        );
      })}
    </ol>
  );
}

function ChoiceCard({ selected, onClick, disabled = false, children }) {
  return (
    <button
      type="button"
      onClick={onClick}
      disabled={disabled}
      aria-pressed={selected}
      className={`relative w-full rounded-2xl border p-4 text-start transition ${
        selected
          ? "border-olive-900 shadow-[inset_0_0_0_1px_var(--color-olive-900)]"
          : "border-line bg-[#fcf9f1] hover:border-olive-500"
      } ${disabled ? "cursor-not-allowed opacity-50" : ""}`}
      style={selected ? { backgroundColor: "color-mix(in srgb, var(--color-olive-100) 55%, #fff)" } : undefined}
    >
      {selected ? (
        <span className="absolute end-3 top-3 grid h-5 w-5 place-items-center rounded-full bg-olive-900 text-[0.6rem] text-paper">
          ✓
        </span>
      ) : null}
      {children}
    </button>
  );
}

export default function BookingWizard({ branches = [], locale = "ar", preselect = {} }) {
  const d = dict(locale);
  const router = useRouter();

  const initialBranch = useMemo(() => {
    if (preselect.branch) {
      const match = branches.find((item) => item.slug === preselect.branch);
      if (match) return match.id;
    }
    return branches[0]?.id ?? null;
  }, [branches, preselect.branch]);

  const [step, setStep] = useState(0);
  const [branchId, setBranchId] = useState(initialBranch);
  const [services, setServices] = useState([]);
  const [servicesLoading, setServicesLoading] = useState(true);
  const [servicesError, setServicesError] = useState(false);
  const [servicesAttempt, setServicesAttempt] = useState(0);
  const [serviceId, setServiceId] = useState(null);
  const [barbers, setBarbers] = useState([]);
  const [barbersLoading, setBarbersLoading] = useState(false);
  const [barberChoice, setBarberChoice] = useState("any");
  const [date, setDate] = useState(null);
  const [windowMeta, setWindowMeta] = useState(null);
  const [availability, setAvailability] = useState(null);
  const [availLoading, setAvailLoading] = useState(false);
  const [availError, setAvailError] = useState(null);
  const [slot, setSlot] = useState(null);
  const [details, setDetails] = useState({
    name: "",
    phone: "",
    email: "",
    notes: "",
  });
  const [fieldErrors, setFieldErrors] = useState({});
  const [submitting, setSubmitting] = useState(false);
  const [submitError, setSubmitError] = useState(null);
  const [booking, setBooking] = useState(null);
  const [copied, setCopied] = useState(false);
  const availabilityRequest = useRef(0);

  const branch = branches.find((item) => item.id === branchId) || null;
  const service = services.find((item) => item.id === serviceId) || null;
  const chosenBarber =
    barberChoice === "any"
      ? null
      : barbers.find((item) => item.id === Number(barberChoice)) || null;

  // Load every catalog page so a valid preselected service is never hidden
  // merely because it falls after the API's 50-item page limit.
  useEffect(() => {
    let alive = true;
    setServicesLoading(true);
    setServicesError(false);

    async function loadServices() {
      try {
        const all = [];
        let page = 1;
        let lastPage = 1;
        do {
          const payload = await apiClient(`/services?per_page=50&sort=featured&page=${page}`, { locale });
          if (!alive) return;
          all.push(...(payload?.data || []));
          lastPage = Math.max(1, Number(payload?.meta?.last_page || 1));
          page += 1;
        } while (page <= lastPage && page <= 20);

        const list = all.filter(
          (item) => item.is_bookable && (item.type === "service" || item.type === "package")
        );
        setServices(list);
        if (preselect.service) {
          const match = list.find((item) => item.slug === preselect.service);
          if (match) setServiceId(match.id);
        }
      } catch {
        if (alive) setServicesError(true);
      } finally {
        if (alive) setServicesLoading(false);
      }
    }

    loadServices();
    return () => {
      alive = false;
    };
  }, [locale, preselect.service, servicesAttempt]);

  useEffect(() => {
    setBranchId(initialBranch);
  }, [initialBranch]);

  // Load barbers for the chosen branch + service.
  useEffect(() => {
    if (!branchId || !serviceId) {
      setBarbers([]);
      return;
    }
    let alive = true;
    setBarbersLoading(true);
    const query = new URLSearchParams({
      branch_id: String(branchId),
      service_id: String(serviceId),
    });
    apiClient(`/barbers?${query.toString()}`, { locale })
      .then((payload) => {
        if (!alive) return;
        setBarbers(payload?.data || []);
      })
      .catch(() => alive && setBarbers([]))
      .finally(() => alive && setBarbersLoading(false));
    return () => {
      alive = false;
    };
  }, [branchId, serviceId, locale]);

  const loadAvailability = useCallback(
    async (targetDate) => {
      if (!branchId || !serviceId || !targetDate) return null;
      const requestId = ++availabilityRequest.current;
      setAvailLoading(true);
      setAvailError(null);
      const query = new URLSearchParams({
        branch_id: String(branchId),
        service_id: String(serviceId),
        date: targetDate,
      });
      if (barberChoice !== "any") query.set("barber_id", String(barberChoice));
      try {
        const payload = await apiClient(
          `/bookings/availability?${query.toString()}`,
          { locale }
        );
        // A slower response for an older date/barber must never replace the
        // selection the guest is currently looking at.
        if (requestId !== availabilityRequest.current) return null;
        setAvailability(payload.data);
        setWindowMeta(payload.meta?.window || null);
        return payload.data;
      } catch (error) {
        if (requestId !== availabilityRequest.current) return null;
        setAvailError(
          error instanceof ApiError && error.status === 422
            ? d["book.errors.validation"]
            : d["common.loadError"]
        );
        setAvailability(null);
        return null;
      } finally {
        if (requestId === availabilityRequest.current) setAvailLoading(false);
      }
    },
    [branchId, serviceId, barberChoice, locale, d]
  );

  // When entering the time step, default to today to reveal the booking window.
  useEffect(() => {
    if (step !== 3 || !branchId || !serviceId) return;
    if (!date) {
      setDate(todayInHebron());
    }
  }, [step, branchId, serviceId, date]);

  // Fetch availability when the date changes.
  useEffect(() => {
    if (step !== 3 || !date) return;
    loadAvailability(date);
  }, [step, date, loadAvailability]);

  // Reset dependent selections when parents change.
  function chooseBranch(id) {
    setBranchId(id);
    setBarberChoice("any");
    setDate(null);
    setSlot(null);
    setAvailability(null);
  }

  function chooseService(id) {
    setServiceId(id);
    setBarberChoice("any");
    setDate(null);
    setSlot(null);
    setAvailability(null);
  }

  function chooseBarber(id) {
    setBarberChoice(id === null ? "any" : String(id));
    setSlot(null);
    setAvailability(null);
  }

  function dayChips() {
    const start = windowMeta?.min_date || todayInHebron();
    const maxDate = windowMeta?.max_date || addDays(start, 30);
    const chips = [];
    let cursor = start;
    const limit = todayInHebron();
    // Never show a date before today.
    if (cursor < limit) cursor = limit;
    for (let i = 0; i < 14 && cursor <= maxDate; i++) {
      chips.push(cursor);
      cursor = addDays(cursor, 1);
    }
    return chips;
  }

  function validateDetails() {
    const errors = {};
    if (!details.name.trim() || details.name.trim().length < 2) {
      errors.name = d["admin.form.required"];
    }
    if (!PHONE_RE.test(details.phone.trim())) {
      errors.phone = d["book.errors.validation"];
    }
    if (details.email.trim() && !/^\S+@\S+\.\S+$/.test(details.email.trim())) {
      errors.customer_email = d["book.errors.validation"];
    }
    setFieldErrors(errors);
    setSubmitError(null);
    return Object.keys(errors).length === 0;
  }

  async function submitBooking() {
    if (!slot) return;
    setSubmitting(true);
    setSubmitError(null);
    try {
      const payload = await apiClient("/bookings", {
        method: "POST",
        locale,
        body: {
          branch_id: branchId,
          service_id: serviceId,
          ...(barberChoice !== "any" ? { barber_id: Number(barberChoice) } : {}),
          starts_at: slot.starts_at,
          customer_name: details.name.trim(),
          customer_phone: details.phone.trim(),
          ...(details.email.trim() ? { customer_email: details.email.trim() } : {}),
          ...(details.notes.trim() ? { notes: details.notes.trim() } : {}),
          locale,
        },
      });
      setBooking(payload.data.booking);
      setStep(6);
      window.scrollTo({ top: 0, behavior: "smooth" });
    } catch (error) {
      let message = d["book.errors.generic"];
      if (error instanceof ApiError) {
        if (error.status === 409) {
          message = d["book.errors.slotTaken"];
          loadAvailability(date);
        } else if (error.status === 422) {
          if (error.code === "SLOT_NOT_BOOKABLE") {
            const reason = error.details?.reason;
            message =
              reason === "TOO_SOON"
                ? d["book.errors.notBookable"]
                : reason === "INSIDE_BREAK" ||
                    reason === "OUTSIDE_SHIFT" ||
                    reason === "OFF_GRID" ||
                    reason === "SLOT_TAKEN"
                  ? d["book.errors.slotTaken"]
                  : d["book.errors.notBookable"];
            loadAvailability(date);
          } else if (error.code === "VALIDATION_ERROR") {
            message = d["book.errors.validation"];
            const serverErrors = error.errors || {};
            setFieldErrors({
              ...serverErrors,
              name: serverErrors.name || serverErrors.customer_name,
              phone: serverErrors.phone || serverErrors.customer_phone,
              customer_email: serverErrors.customer_email || serverErrors.email,
            });
            setStep(4);
          } else {
            message = error.message || message;
          }
        } else if (error.status === 429) {
          message = error.message || d["common.error"];
        }
      }
      setSubmitError(message);
    } finally {
      setSubmitting(false);
    }
  }

  function copyReference() {
    if (!booking?.reference) return;
    navigator.clipboard?.writeText(booking.reference).then(() => {
      setCopied(true);
      setTimeout(() => setCopied(false), 1800);
    });
  }

  function resetAll() {
    setBooking(null);
    setStep(0);
    setBranchId(initialBranch);
    setServiceId(null);
    setBarberChoice("any");
    setDate(null);
    setSlot(null);
    setAvailability(null);
    setDetails({ name: "", phone: "", email: "", notes: "" });
    setFieldErrors({});
    setSubmitError(null);
    router.refresh();
  }

  if (booking) {
    const startLocal = slot?.starts_at_local;
    return (
      <div className="card mx-auto max-w-2xl overflow-hidden" id="booking-result" role="status" aria-live="polite">
        <div className="relative overflow-hidden bg-olive-900 px-6 py-8 text-center text-paper">
          <Confetti />
          <div className="relative z-10">
            <span className="mx-auto mb-4 grid h-14 w-14 place-items-center rounded-full bg-gold text-2xl text-olive-950">
              ✓
            </span>
            <h2 className="display text-2xl">{d["book.successTitle"]}</h2>
            <p className="mx-auto mt-2 max-w-md text-sm leading-7 text-paper/70">
              {d["book.successText"]}
            </p>
            <div className="mx-auto mt-5 flex max-w-sm items-center justify-between gap-3 rounded-xl border border-white/20 bg-white/10 px-4 py-3 backdrop-blur">
              <div className="text-start">
                <div className="text-[0.62rem] font-bold uppercase tracking-[0.2em] text-gold">
                  {d["book.reference"]}
                </div>
                <div className="text-lg font-extrabold tracking-wider text-paper" dir="ltr" data-testid="booking-reference">
                  {booking.reference}
                </div>
              </div>
              <button
                type="button"
                onClick={copyReference}
                className="rounded-lg border border-white/25 px-3 py-1.5 text-xs font-bold hover:bg-white/10"
              >
                {copied ? "✓" : locale === "ar" ? "نسخ" : "Copy"}
              </button>
            </div>
          </div>
        </div>

        <div className="p-6">
          <div className="mb-4 flex items-center justify-between gap-3">
            <StatusBadge status={booking.status} locale={locale} />
            <span className="text-xs text-ink-soft/70">{d["book.maskedNote"]}</span>
          </div>

          <dl className="divide-y divide-line/70 text-sm">
            <div className="flex justify-between gap-4 py-2.5">
              <dt className="font-semibold text-ink-soft">{d["common.branch"]}</dt>
              <dd className="text-end font-bold text-olive-950">
                {pick(locale, booking.branch?.name_ar, booking.branch?.name_en)}
              </dd>
            </div>
            <div className="flex justify-between gap-4 py-2.5">
              <dt className="font-semibold text-ink-soft">{d["common.service"]}</dt>
              <dd className="text-end font-bold text-olive-950">
                {pick(locale, booking.service?.name_ar, booking.service?.name_en)}
              </dd>
            </div>
            <div className="flex justify-between gap-4 py-2.5">
              <dt className="font-semibold text-ink-soft">{d["common.barber"]}</dt>
              <dd className="text-end font-bold text-olive-950">
                {pick(locale, booking.barber?.name_ar, booking.barber?.name_en) || "—"}
              </dd>
            </div>
            <div className="flex justify-between gap-4 py-2.5">
              <dt className="font-semibold text-ink-soft">{d["common.date"]}</dt>
              <dd className="text-end font-bold text-olive-950" dir="ltr">
                {startLocal ? startLocal.replace("T", " ").slice(0, 16) : ""}
              </dd>
            </div>
            <div className="flex justify-between gap-4 py-2.5">
              <dt className="font-semibold text-ink-soft">{d["common.price"]}</dt>
              <dd className="text-end font-extrabold text-vermilion">
                {formatPrice(booking.price_ils, locale)}
              </dd>
            </div>
          </dl>

          <div className="mt-6 flex flex-wrap gap-3">
            <button type="button" onClick={resetAll} className="btn btn-primary">
              {d["book.newBooking"]}
            </button>
            <Link href="/" className="btn btn-ghost">
              {d["nav.home"]}
            </Link>
          </div>
          <p className="mt-4 rounded-xl bg-paper-2/70 px-4 py-3 text-xs leading-6 text-ink-soft">
            {d["book.lookupHint"]}
          </p>
        </div>
      </div>
    );
  }

  const canNext =
    (step === 0 && !!branchId) ||
    (step === 1 && !!serviceId) ||
    step === 2 ||
    (step === 3 && !!slot) ||
    step === 4;

  return (
    <div
      className="grid items-start gap-8 lg:grid-cols-[1.55fr_0.85fr]"
      data-booking-active={
        step > 0 ||
        serviceId !== null ||
        branchId !== initialBranch ||
        Object.values(details).some((value) => value.trim())
      }
    >
      <div className="card card-pad">
        <StepRail step={step} locale={locale} />

        {step === 0 && (
          <div>
            <h2 className="display text-2xl text-olive-950">{d["book.chooseBranch"]}</h2>
            <div className="mt-5 grid gap-3 sm:grid-cols-2">
              {branches.map((item) => (
                <ChoiceCard
                  key={item.id}
                  selected={branchId === item.id}
                  onClick={() => chooseBranch(item.id)}
                >
                  <div className="flex items-center gap-3">
                    {item.photo?.url ? (
                      <img
                        src={item.photo.url}
                        alt={field(item, "name", locale)}
                        className="h-14 w-14 rounded-xl object-cover"
                      />
                    ) : (
                      <span className="grid h-14 w-14 place-items-center rounded-xl bg-olive-100 text-xl text-olive-800">
                        {initials(field(item, "name", locale))}
                      </span>
                    )}
                    <div>
                      <div className="font-extrabold text-olive-950">{field(item, "name", locale)}</div>
                      <div className="text-xs font-semibold text-vermilion">
                        {field(item, "city", locale)}
                      </div>
                      <div className="mt-1 line-clamp-1 text-[0.7rem] text-ink-soft/70">
                        {field(item, "address", locale)}
                      </div>
                    </div>
                  </div>
                </ChoiceCard>
              ))}
            </div>
            {branch?.weekly_hours?.[0] ? (
              <p className="mt-4 rounded-xl bg-paper-2/60 px-4 py-3 text-xs text-ink-soft">
                {d["book.branchClosedNote"]} {d["book.ramadanNote"]}
              </p>
            ) : null}
          </div>
        )}

        {step === 1 && (
          <div>
            <h2 className="display text-2xl text-olive-950">{d["book.chooseService"]}</h2>
            {servicesLoading ? (
              <div className="mt-5 space-y-3">
                {[0, 1, 2].map((i) => (
                  <div key={i} className="skeleton h-20 w-full" />
                ))}
              </div>
            ) : servicesError ? (
              <div className="mt-5 rounded-xl border border-vermilion/30 bg-vermilion-soft/40 px-4 py-3 text-sm text-vermilion-dark">
                <p role="alert">{d["common.loadError"]}</p>
                <button type="button" className="btn btn-ghost btn-sm mt-3" onClick={() => setServicesAttempt((value) => value + 1)}>
                  {d["common.retry"]}
                </button>
              </div>
            ) : services.length === 0 ? (
              <p className="mt-5 rounded-xl border border-dashed border-line px-4 py-6 text-center text-sm text-ink-soft">
                {d["services.empty"]}
              </p>
            ) : (
              <div className="mt-5 space-y-3">
                {services.map((item) => (
                  <ChoiceCard
                    key={item.id}
                    selected={serviceId === item.id}
                    onClick={() => chooseService(item.id)}
                  >
                    <div className="flex items-start justify-between gap-3 pe-6">
                      <div>
                        <div className="flex flex-wrap items-center gap-2">
                          <span className="font-extrabold text-olive-950">
                            {field(item, "name", locale)}
                          </span>
                          <span className="badge badge-neutral">
                            {d[`service.type.${item.type}`]}
                          </span>
                        </div>
                        <p className="mt-1 line-clamp-2 text-xs leading-6 text-ink-soft/80">
                          {field(item, "short_description", locale)}
                        </p>
                      </div>
                      <div className="shrink-0 text-end">
                        <div className="font-extrabold text-vermilion">
                          {formatPrice(item.price_ils, locale)}
                        </div>
                        <div className="text-[0.68rem] text-ink-soft/70">
                          {formatDuration(item.duration_minutes, locale)}
                        </div>
                      </div>
                    </div>
                  </ChoiceCard>
                ))}
              </div>
            )}
          </div>
        )}

        {step === 2 && (
          <div>
            <h2 className="display text-2xl text-olive-950">{d["book.chooseBarber"]}</h2>
            <div className="mt-5 space-y-3">
              <ChoiceCard
                selected={barberChoice === "any"}
                onClick={() => chooseBarber(null)}
              >
                <div className="flex items-center gap-3 pe-6">
                  <span className="grid h-12 w-12 place-items-center rounded-full bg-gold-soft text-olive-950">
                    ✦
                  </span>
                  <div>
                    <div className="font-extrabold text-olive-950">{d["book.anyBarber"]}</div>
                    <div className="text-xs text-ink-soft/75">{d["book.anyBarberHint"]}</div>
                  </div>
                </div>
              </ChoiceCard>

              {barbersLoading ? (
                <div className="skeleton h-16 w-full" />
              ) : barbers.length ? (
                barbers.map((item) => (
                  <ChoiceCard
                    key={item.id}
                    selected={barberChoice === String(item.id)}
                    onClick={() => chooseBarber(item.id)}
                  >
                    <div className="flex items-center gap-3 pe-6">
                      {item.photo?.url ? (
                        <img
                          src={item.photo.url}
                          alt={field(item, "name", locale)}
                          className="h-12 w-12 rounded-full object-cover"
                        />
                      ) : (
                        <span className="grid h-12 w-12 place-items-center rounded-full bg-olive-100 font-bold text-olive-800">
                          {initials(field(item, "name", locale))}
                        </span>
                      )}
                      <div>
                        <div className="font-extrabold text-olive-950">
                          {field(item, "name", locale)}
                        </div>
                        <div className="text-xs text-ink-soft/75">
                          {field(item, "title", locale)}
                        </div>
                      </div>
                    </div>
                  </ChoiceCard>
                ))
              ) : (
                <p className="rounded-xl border border-dashed border-line px-4 py-3 text-sm text-ink-soft">
                  {d["book.noBarbers"]}
                </p>
              )}
            </div>
            <p className="mt-4 text-xs text-ink-soft/70">{d["book.anyBarberHint"]}</p>
          </div>
        )}

        {step === 3 && (
          <div>
            <h2 className="display text-2xl text-olive-950">{d["book.chooseDate"]}</h2>

            <div className="no-scrollbar mt-4 flex gap-2 overflow-x-auto pb-2">
              {dayChips().map((chip) => {
                const active = date === chip;
                const label = weekdayName(new Date(`${chip}T12:00:00Z`).getUTCDay(), locale);
                const dayNumber = chip.slice(8, 10);
                const isToday = chip === todayInHebron();
                return (
                  <button
                    key={chip}
                    type="button"
                    aria-label={`${chip} · ${label} ${dayNumber}`}
                    aria-pressed={active}
                    onClick={() => {
                      setDate(chip);
                      setSlot(null);
                    }}
                    className={`flex min-w-[4.6rem] flex-col items-center rounded-xl border px-3 py-2 transition ${
                      active
                        ? "border-olive-900 bg-olive-900 text-paper"
                        : "border-line bg-[#fcf9f1] text-ink-soft hover:border-olive-500"
                    }`}
                  >
                    <span className="text-[0.62rem] font-bold">{label}</span>
                    <span className="display text-lg leading-tight">{dayNumber}</span>
                    <span className={`text-[0.58rem] ${active ? "text-paper/60" : "text-ink-soft/50"}`}>
                      {isToday ? d["book.today"] : ""}
                    </span>
                  </button>
                );
              })}
            </div>

            <h3 className="mt-6 text-sm font-extrabold text-olive-900">{d["book.chooseTime"]}</h3>

            {availLoading ? (
              <div className="mt-3 grid grid-cols-3 gap-2 sm:grid-cols-4">
                {Array.from({ length: 8 }).map((_, i) => (
                  <div key={i} className="skeleton h-11 w-full" />
                ))}
              </div>
            ) : availError ? (
              <p className="mt-3 rounded-xl border border-vermilion/30 bg-vermilion-soft/40 px-4 py-3 text-sm text-vermilion-dark">
                {availError}
              </p>
            ) : !availability ? (
              <p className="mt-3 text-sm text-ink-soft">{d["book.loadingSlots"]}</p>
            ) : availability.day_status !== "open" ? (
              <DayNotice availability={availability} locale={locale} />
            ) : !availability.slots?.length ? (
              <p className="mt-3 rounded-xl border border-dashed border-line px-4 py-3 text-sm text-ink-soft">
                {d["book.noSlots"]}
              </p>
            ) : (
              <div className="mt-3 grid grid-cols-3 gap-2 sm:grid-cols-4">
                {availability.slots.map((item) => {
                  const active = slot?.starts_at === item.starts_at;
                  return (
                    <button
                      key={item.starts_at}
                      type="button"
                      aria-pressed={active}
                      onClick={() => setSlot(item)}
                      className={`rounded-xl border px-2 py-2.5 text-center text-sm font-bold transition ${
                        active
                          ? "border-vermilion bg-vermilion text-white"
                          : "border-line bg-[#fcf9f1] text-olive-900 hover:border-vermilion/60 hover:text-vermilion"
                      }`}
                      dir="ltr"
                    >
                      {timeOf(item.starts_at_local)}
                    </button>
                  );
                })}
              </div>
            )}

            {availability?.day_status === "open" && availability.slots?.length ? (
              <p className="mt-3 text-xs text-ink-soft/70">
                {translate(locale, "book.slotsLeft", { n: availability.slots.length })}
              </p>
            ) : null}
          </div>
        )}

        {step === 4 && (
          <div>
            <h2 className="display text-2xl text-olive-950">{d["book.customerTitle"]}</h2>
            <p className="mt-1 text-sm text-ink-soft/75">{d["book.customerHint"]}</p>

            {submitError ? (
              <p role="alert" className="mt-4 rounded-xl border border-vermilion/40 bg-vermilion-soft/50 px-4 py-3 text-sm font-semibold text-vermilion-dark">
                {submitError}
              </p>
            ) : null}

            <div className="mt-5 grid gap-4 sm:grid-cols-2">
              <div className="sm:col-span-2">
                <label className="label" htmlFor="bk-name">
                  {d["book.fields.name"]} *
                </label>
                <input
                  id="bk-name"
                  className="input"
                  value={details.name}
                  autoComplete="name"
                  maxLength={100}
                  aria-invalid={Boolean(fieldErrors.name)}
                  aria-describedby={fieldErrors.name ? "bk-name-error" : undefined}
                  onChange={(e) => setDetails({ ...details, name: e.target.value })}
                  placeholder={d["book.fields.namePlaceholder"]}
                />
                {fieldErrors.name ? <p id="bk-name-error" className="field-error">{String(fieldErrors.name)}</p> : null}
              </div>

              <div>
                <label className="label" htmlFor="bk-phone">
                  {d["book.fields.phone"]} *
                </label>
                <input
                  id="bk-phone"
                  className="input"
                  value={details.phone}
                  inputMode="tel"
                  autoComplete="tel"
                  maxLength={25}
                  dir="ltr"
                  aria-invalid={Boolean(fieldErrors.phone)}
                  aria-describedby={`bk-phone-hint${fieldErrors.phone ? " bk-phone-error" : ""}`}
                  onChange={(e) => setDetails({ ...details, phone: e.target.value })}
                  placeholder="0591234567"
                />
                <p id="bk-phone-hint" className="hint">{d["book.fields.phoneHint"]}</p>
                {fieldErrors.phone ? (
                  <p id="bk-phone-error" className="field-error">{String(fieldErrors.phone)}</p>
                ) : null}
              </div>

              <div>
                <label className="label" htmlFor="bk-email">
                  {d["book.fields.email"]}
                </label>
                <input
                  id="bk-email"
                  className="input"
                  value={details.email}
                  type="email"
                  autoComplete="email"
                  maxLength={190}
                  dir="ltr"
                  aria-invalid={Boolean(fieldErrors.customer_email)}
                  aria-describedby={fieldErrors.customer_email ? "bk-email-error" : undefined}
                  onChange={(e) => setDetails({ ...details, email: e.target.value })}
                />
                {fieldErrors.customer_email ? (
                  <p id="bk-email-error" className="field-error">{String(fieldErrors.customer_email)}</p>
                ) : null}
              </div>

              <div className="sm:col-span-2">
                <label className="label" htmlFor="bk-notes">
                  {d["book.fields.notes"]}
                </label>
                <textarea
                  id="bk-notes"
                  className="textarea"
                  rows={3}
                  value={details.notes}
                  maxLength={500}
                  aria-invalid={Boolean(fieldErrors.notes)}
                  aria-describedby={fieldErrors.notes ? "bk-notes-error" : undefined}
                  onChange={(e) => setDetails({ ...details, notes: e.target.value })}
                  placeholder={d["book.fields.notesPlaceholder"]}
                />
                {fieldErrors.notes ? <p id="bk-notes-error" className="field-error">{String(fieldErrors.notes)}</p> : null}
              </div>
            </div>
          </div>
        )}

        {step === 5 && (
          <div>
            <h2 className="display text-2xl text-olive-950">{d["book.confirmTitle"]}</h2>
            <p className="mt-1 text-sm text-ink-soft/75">{d["book.confirmHint"]}</p>

            <div className="mt-5 overflow-hidden rounded-2xl border border-line">
              <SummaryRows
                locale={locale}
                branch={branch}
                service={service}
                barber={chosenBarber}
                slot={slot}
                date={date}
                details={details}
              />
            </div>

            {submitError ? (
              <p className="mt-4 rounded-xl border border-vermilion/40 bg-vermilion-soft/50 px-4 py-3 text-sm font-semibold text-vermilion-dark">
                {submitError}
              </p>
            ) : null}
          </div>
        )}

        <div className="mt-8 flex flex-wrap items-center justify-between gap-3 border-t border-line/70 pt-5">
          <button
            type="button"
            className="btn btn-ghost"
            onClick={() => (step === 0 ? null : setStep(step - 1))}
            disabled={step === 0 || submitting}
          >
            {d["common.back"]}
          </button>

          <div className="flex items-center gap-3">
            <span className="text-[0.68rem] font-bold text-ink-soft/60">
              {translate(locale, "book.stepOf", { n: step + 1 })}
            </span>

            {step < 4 ? (
              <button
                type="button"
                className="btn btn-primary"
                disabled={!canNext}
                onClick={() => {
                  if (step === 1 && !serviceId) return;
                  setStep(step + 1);
                }}
              >
                {d["common.next"]}
              </button>
            ) : step === 4 ? (
              <button
                type="button"
                className="btn btn-primary"
                onClick={() => {
                  if (validateDetails()) setStep(5);
                }}
              >
                {d["common.next"]}
              </button>
            ) : (
              <button
                type="button"
                className="btn btn-accent"
                onClick={submitBooking}
                disabled={submitting}
              >
                {submitting ? d["book.submitting"] : d["book.submit"]}
              </button>
            )}
          </div>
        </div>
      </div>

      <aside className="lg:sticky lg:top-24">
        <div className="card overflow-hidden">
          <div className="border-b border-line/70 bg-paper-2/60 px-5 py-3">
            <h2 className="text-sm font-extrabold text-olive-950">{d["book.summaryTitle"]}</h2>
          </div>
          <div className="p-5">
            <SummaryRows
              locale={locale}
              branch={branch}
              service={service}
              barber={chosenBarber}
              slot={slot}
              date={date}
              details={null}
              compact
            />
            {service ? (
              <div className="mt-4 flex items-center justify-between rounded-xl bg-olive-900 px-4 py-3 text-paper">
                <span className="text-xs font-bold text-paper/70">{d["common.total"]}</span>
                <span className="text-lg font-extrabold text-gold-soft">
                  {formatPrice(service.price_ils, locale)}
                </span>
              </div>
            ) : null}
            <p className="mt-4 text-[0.68rem] leading-6 text-ink-soft/60">
              {d["service.bookNote"]}
            </p>
          </div>
        </div>
      </aside>
    </div>
  );
}

function DayNotice({ availability, locale }) {
  const d = dict(locale);
  const map = {
    closed: d["book.closedDay"],
    fully_booked: d["book.fullyBooked"],
    outside_window: d["book.outsideWindow"],
    no_barbers:
      availability.message_code === "BARBER_DAY_OFF"
        ? d["book.barberDayOff"]
        : d["book.noBarbers"],
  };
  const message = map[availability.day_status] || d["book.noSlots"];
  return (
    <p className="mt-3 rounded-xl border border-dashed border-line bg-paper-2/40 px-4 py-3 text-sm text-ink-soft">
      {message}
    </p>
  );
}

function SummaryRows({ locale, branch, service, barber, slot, date, details, compact = false }) {
  const d = dict(locale);
  const rows = [];

  if (branch) rows.push([d["common.branch"], field(branch, "name", locale)]);
  if (service)
    rows.push([d["common.service"], field(service, "name", locale)]);
  rows.push([
    d["common.barber"],
    barber ? field(barber, "name", locale) : d["book.anyBarber"],
  ]);
  if (date)
    rows.push([
      d["common.date"],
      `${date}${slot ? ` · ${timeOf(slot.starts_at_local)}` : ""}`,
    ]);
  if (service?.duration_minutes && !compact)
    rows.push([d["common.duration"], formatDuration(service.duration_minutes, locale)]);
  if (details?.name) rows.push([d["common.name"], details.name]);
  if (details?.phone) rows.push([d["common.phone"], details.phone]);

  if (!rows.length) {
    return (
      <p className="px-5 py-6 text-center text-sm text-ink-soft/60">
        {pick(locale, "اختر الفرع والخدمة للبدء.", "Pick a branch and service to begin.")}
      </p>
    );
  }

  return (
    <dl className={`divide-y divide-line/60 text-sm ${compact ? "" : "bg-[#fcf9f1]"}`}>
      {rows.map(([label, value], index) => (
        <div key={index} className="flex items-center justify-between gap-4 px-5 py-2.5">
          <dt className="font-semibold text-ink-soft/80">{label}</dt>
          <dd className="text-end font-bold text-olive-950" dir="auto">
            {value}
          </dd>
        </div>
      ))}
    </dl>
  );
}
