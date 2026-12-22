"use client";

import { Suspense, useCallback, useEffect, useState } from "react";
import { useSearchParams } from "next/navigation";
import { apiClient, ApiError } from "@/lib/api";
import {
  useAdmin,
  useNotice,
  PageHeader,
  Table,
  Pagination,
  LoadingBlock,
  ErrorBlock,
  EmptyBlock,
  Notice,
  Modal,
  Field,
  Icon,
} from "@/components/admin/ui";
import StatusBadge from "@/components/site/StatusBadge";
import { field, pick } from "@/lib/locale";
import { formatPrice, timeOf } from "@/lib/format";
import { hebronLocalToIso } from "@/lib/zoned-time";

const STATUS_OPTIONS = ["pending", "confirmed", "completed", "cancelled"];

function AdminBookingsContent() {
  const { locale } = useAdmin();
  const ar = locale === "ar";
  const searchParams = useSearchParams();
  const requestedStatus = searchParams.get("status") || "";
  const normalizedStatus = STATUS_OPTIONS.includes(requestedStatus) ? requestedStatus : "";
  const { notice, show, clear } = useNotice();

  const [rows, setRows] = useState([]);
  const [meta, setMeta] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  const [query, setQuery] = useState("");
  const [search, setSearch] = useState("");
  const [status, setStatus] = useState(normalizedStatus);
  const [date, setDate] = useState("");
  const [page, setPage] = useState(1);

  const [detailOpen, setDetailOpen] = useState(false);
  const [detail, setDetail] = useState(null);
  const [detailLoading, setDetailLoading] = useState(false);
  const [notes, setNotes] = useState("");
  const [busyStatus, setBusyStatus] = useState(null);

  const [manualOpen, setManualOpen] = useState(false);
  const [refs, setRefs] = useState({ branches: [], services: [], barbers: [] });
  const [manual, setManual] = useState({
    branch_id: "",
    service_id: "",
    barber_id: "",
    starts_at: "",
    customer_name: "",
    customer_phone: "",
    customer_email: "",
    notes: "",
    admin_notes: "",
    status: "confirmed",
  });
  const [manualErrors, setManualErrors] = useState({});
  const [manualBusy, setManualBusy] = useState(false);

  useEffect(() => {
    setStatus(normalizedStatus);
    setPage(1);
  }, [normalizedStatus]);

  const load = useCallback(async () => {
    setLoading(true);
    try {
      const params = new URLSearchParams({ per_page: "15", page: String(page), sort: "appointment_desc" });
      if (search) params.set("q", search);
      if (status) params.set("status", status);
      if (date) params.set("booking_date", date);
      const payload = await apiClient(`/admin/bookings?${params.toString()}`, { locale });
      setRows(payload.data || []);
      setMeta(payload.meta || null);
      setError(null);
    } catch (err) {
      setError(err?.message || "load error");
    } finally {
      setLoading(false);
    }
  }, [locale, page, search, status, date]);

  useEffect(() => {
    load();
  }, [load]);

  useEffect(() => {
    Promise.all([
      apiClient("/admin/branches?per_page=100", { locale }),
      apiClient("/admin/services?per_page=100&status=published", { locale }),
      apiClient("/admin/barbers?per_page=100&is_active=1", { locale }),
    ])
      .then(([branches, services, barbers]) => {
        setRefs({
          branches: branches.data || [],
          services: (services.data || []).filter((service) => service.is_bookable),
          barbers: barbers.data || [],
        });
        setManual((current) => ({
          ...current,
          branch_id: current.branch_id || String(branches.data?.[0]?.id || ""),
        }));
      })
      .catch(() => {});
  }, [locale]);

  async function openDetail(row) {
    setDetailOpen(true);
    setDetailLoading(true);
    setDetail(null);
    try {
      const payload = await apiClient(`/admin/bookings/${row.id}`, { locale });
      setDetail(payload.data.booking);
      setNotes(payload.data.booking.admin_notes || "");
    } catch (err) {
      show(err?.message || "load error", "error");
      setDetailOpen(false);
    } finally {
      setDetailLoading(false);
    }
  }

  async function transition(target) {
    if (!detail) return;
    setBusyStatus(target);
    try {
      const payload = await apiClient(`/admin/bookings/${detail.id}/status`, {
        method: "PATCH",
        locale,
        body: {
          status: target,
          ...(notes !== (detail.admin_notes || "") ? { admin_notes: notes } : {}),
        },
      });
      setDetail(payload.data.booking);
      setNotes(payload.data.booking.admin_notes || "");
      show(ar ? "تم تحديث الحالة." : "Status updated.");
      load();
    } catch (err) {
      show(
        err?.code === "INVALID_STATUS_TRANSITION"
          ? ar
            ? "هذا الانتقال غير مسموح."
            : "This status transition is not allowed."
          : err?.message || "update error",
        "error"
      );
    } finally {
      setBusyStatus(null);
    }
  }

  async function createManual() {
    setManualBusy(true);
    setManualErrors({});
    try {
      const payload = {
        branch_id: Number(manual.branch_id),
        service_id: Number(manual.service_id),
        barber_id: Number(manual.barber_id),
        starts_at: hebronLocalToIso(manual.starts_at),
        customer_name: manual.customer_name.trim(),
        customer_phone: manual.customer_phone.trim(),
        ...(manual.customer_email.trim() ? { customer_email: manual.customer_email.trim() } : {}),
        ...(manual.notes.trim() ? { notes: manual.notes.trim() } : {}),
        ...(manual.admin_notes.trim() ? { admin_notes: manual.admin_notes.trim() } : {}),
        status: manual.status,
        locale,
      };
      await apiClient("/admin/bookings", { method: "POST", body: payload, locale });
      show(ar ? "تم إنشاء الحجز." : "Booking created.");
      setManualOpen(false);
      setManual({
        branch_id: String(refs.branches[0]?.id || ""),
        service_id: "",
        barber_id: "",
        starts_at: "",
        customer_name: "",
        customer_phone: "",
        customer_email: "",
        notes: "",
        admin_notes: "",
        status: "confirmed",
      });
      load();
    } catch (err) {
      if (err instanceof ApiError && err.errors) {
        setManualErrors(err.errors);
        show(String(Object.values(err.errors).flat()[0] || err.message), "error");
      } else if (err?.code === "SLOT_NOT_BOOKABLE") {
        show(
          ar
            ? "الموعد غير متاح في جدول الفرع (أو محجوز). اختر وقتاً آخر."
            : "That slot is outside the schedule or already taken.",
          "error"
        );
      } else if (err?.status === 409) {
        show(ar ? "الموعد محجوز للتو." : "That slot is already taken.", "error");
      } else {
        show(err?.message || "create error", "error");
      }
    } finally {
      setManualBusy(false);
    }
  }

  const eligibleBarbers = refs.barbers.filter((barber) => {
    if (manual.branch_id && barber.branch_id !== Number(manual.branch_id)) return false;
    if (manual.service_id && barber.services?.length) {
      return barber.services.some((service) => service.id === Number(manual.service_id));
    }
    return true;
  });

  return (
    <div>
      <PageHeader
        title={ar ? "الحجوزات" : "Bookings"}
        subtitle={ar ? "تأكيد المواعيد، إضافة حجز هاتفي، ومتابعة الجدول." : "Confirm appointments, add phone bookings, and follow the day."}
        actions={
          <button type="button" className="btn btn-primary btn-sm" onClick={() => setManualOpen(true)}>
            <Icon name="plus" size={14} />
            {ar ? "حجز يدوي" : "Manual booking"}
          </button>
        }
      />

      {notice ? (
        <Notice kind={notice.kind} onClose={clear}>
          {notice.message}
        </Notice>
      ) : null}

      <div className="mb-4 flex flex-col gap-2 lg:flex-row">
        <form
          className="flex flex-1 gap-2"
          onSubmit={(event) => {
            event.preventDefault();
            setPage(1);
            setSearch(query.trim());
          }}
        >
          <input className="input" placeholder={ar ? "بحث بالاسم أو الهاتف أو المرجع…" : "Search name, phone, or reference…"} value={query} onChange={(event) => setQuery(event.target.value)} />
          <button type="submit" className="btn btn-ghost btn-sm">{ar ? "بحث" : "Search"}</button>
        </form>
        <select className="select lg:w-44" value={status} onChange={(event) => { setStatus(event.target.value); setPage(1); }}>
          <option value="">{ar ? "كل الحالات" : "All statuses"}</option>
          {STATUS_OPTIONS.map((value) => (
            <option key={value} value={value}>{ar ? { pending: "بانتظار التأكيد", confirmed: "مؤكّد", completed: "مكتمل", cancelled: "ملغى" }[value] : value}</option>
          ))}
        </select>
        <input className="input lg:w-44" type="date" value={date} onChange={(event) => { setDate(event.target.value); setPage(1); }} aria-label="booking date" />
      </div>

      {loading ? (
        <LoadingBlock />
      ) : error ? (
        <ErrorBlock message={error} onRetry={load} retryLabel={ar ? "إعادة" : "Retry"} />
      ) : (
        <>
          <Table
            columns={[
              ar ? "المرجع" : "Reference",
              ar ? "الزبون" : "Customer",
              ar ? "الخدمة" : "Service",
              ar ? "الفرع / الحلّاق" : "Branch / barber",
              ar ? "الموعد" : "Appointment",
              ar ? "الحالة" : "Status",
              "",
            ]}
            count={rows.length}
            empty={<EmptyBlock message={ar ? "لا توجد حجوزات مطابقة." : "No matching bookings."} />}
          >
            {rows.map((row) => (
              <tr key={row.id}>
                <td className="font-mono text-xs font-bold text-olive-950" dir="ltr">{row.reference}</td>
                <td>
                  <div className="font-semibold text-olive-950">{row.customer_name}</div>
                  <div className="text-[0.68rem] text-ink-soft/60" dir="ltr">{row.customer_phone}</div>
                </td>
                <td className="text-xs text-ink-soft">{field(row.service, "name", locale)}</td>
                <td className="text-xs text-ink-soft">
                  <div>{field(row.branch, "name", locale)}</div>
                  <div className="text-[0.68rem] text-ink-soft/60">{field(row.barber, "name", locale) || "—"}</div>
                </td>
                <td className="text-xs">
                  <div className="font-bold text-olive-950">{row.booking_date}</div>
                  <div className="text-ink-soft/60" dir="ltr">{timeOf(row.starts_at_local)}</div>
                </td>
                <td><StatusBadge status={row.status} locale={locale} /></td>
                <td>
                  <button type="button" className="btn btn-ghost btn-sm !px-2.5" onClick={() => openDetail(row)}>
                    {ar ? "عرض" : "View"}
                  </button>
                </td>
              </tr>
            ))}
          </Table>
          <Pagination meta={meta} onPage={setPage} locale={locale} />
        </>
      )}

      <Modal open={detailOpen} title={detail ? `${ar ? "حجز" : "Booking"} ${detail.reference}` : ar ? "تفاصيل الحجز" : "Booking details"} onClose={() => setDetailOpen(false)} footer={
        detail ? (
          <>
            {detail.allowed_transitions?.map((target) => (
              <button
                key={target}
                type="button"
                className={target === "cancelled" ? "btn btn-danger btn-sm" : "btn btn-primary btn-sm"}
                disabled={!!busyStatus}
                onClick={() => transition(target)}
              >
                {busyStatus === target
                  ? "…"
                  : ar
                    ? { confirmed: "تأكيد", completed: "إكمال", cancelled: "إلغاء" }[target] || target
                    : target}
              </button>
            ))}
            <button type="button" className="btn btn-ghost btn-sm" onClick={() => setDetailOpen(false)}>
              {ar ? "إغلاق" : "Close"}
            </button>
          </>
        ) : null
      }>
        {detailLoading ? (
          <LoadingBlock />
        ) : detail ? (
          <div className="space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-2">
              <StatusBadge status={detail.status} locale={locale} />
              <span className="badge badge-neutral">
                {detail.source === "admin" ? (ar ? "حجز إداري" : "Admin") : ar ? "حجز ويب" : "Web"}
              </span>
            </div>

            <dl className="grid gap-x-4 gap-y-2 text-sm sm:grid-cols-2">
              <Info label={ar ? "الزبون" : "Customer"} value={detail.customer?.name} />
              <Info label={ar ? "الهاتف" : "Phone"} value={detail.customer?.phone} dir="ltr" />
              <Info label={ar ? "الخدمة" : "Service"} value={pick(locale, detail.service?.name_ar, detail.service?.name_en)} />
              <Info label={ar ? "الحلّاق" : "Barber"} value={pick(locale, detail.barber?.name_ar, detail.barber?.name_en)} />
              <Info label={ar ? "الفرع" : "Branch"} value={pick(locale, detail.branch?.name_ar, detail.branch?.name_en)} />
              <Info label={ar ? "السعر" : "Price"} value={formatPrice(detail.price_ils, locale)} />
              <Info
                label={ar ? "الموعد" : "Appointment"}
                value={`${detail.booking_date} · ${timeOf(detail.starts_at_local)}–${timeOf(detail.ends_at_local)}`}
                dir="ltr"
              />
              <Info label={ar ? "أنشأه" : "Created by"} value={detail.created_by?.name || (ar ? "الزبون" : "Guest")} />
            </dl>

            {detail.customer?.notes ? (
              <p className="rounded-lg bg-paper-2/70 px-3 py-2 text-xs leading-6 text-ink-soft">
                <span className="font-bold">{ar ? "ملاحظات الزبون: " : "Customer notes: "}</span>
                {detail.customer.notes}
              </p>
            ) : null}

            <Field label={ar ? "ملاحظات داخلية (تُحفظ مع تغيير الحالة)" : "Internal notes (saved with a status change)"}>
              <textarea
                className="textarea"
                rows={3}
                maxLength={2000}
                value={notes}
                onChange={(event) => setNotes(event.target.value)}
              />
            </Field>
          </div>
        ) : null}
      </Modal>

      <Modal open={manualOpen} title={ar ? "حجز هاتفي / زيارة" : "Phone booking / walk-in"} onClose={() => setManualOpen(false)} wide footer={
        <>
          <button type="button" className="btn btn-ghost btn-sm" onClick={() => setManualOpen(false)}>{ar ? "إلغاء" : "Cancel"}</button>
          <button type="button" className="btn btn-primary btn-sm" onClick={createManual} disabled={manualBusy}>
            {manualBusy ? "…" : ar ? "إنشاء الحجز" : "Create booking"}
          </button>
        </>
      }>
        <div className="grid gap-4 sm:grid-cols-2">
          <Field label={ar ? "الفرع" : "Branch"} error={manualErrors.branch_id}>
            <select className="select" value={manual.branch_id} onChange={(event) => setManual({ ...manual, branch_id: event.target.value, barber_id: "" })}>
              <option value="">…</option>
              {refs.branches.map((branch) => (
                <option key={branch.id} value={branch.id}>{field(branch, "name", locale)}</option>
              ))}
            </select>
          </Field>

          <Field label={ar ? "الخدمة" : "Service"} error={manualErrors.service_id}>
            <select className="select" value={manual.service_id} onChange={(event) => setManual({ ...manual, service_id: event.target.value, barber_id: "" })}>
              <option value="">…</option>
              {refs.services.map((service) => (
                <option key={service.id} value={service.id}>{field(service, "name", locale)}</option>
              ))}
            </select>
          </Field>

          <Field label={ar ? "الحلّاق" : "Barber"} error={manualErrors.barber_id}>
            <select className="select" value={manual.barber_id} onChange={(event) => setManual({ ...manual, barber_id: event.target.value })}>
              <option value="">…</option>
              {eligibleBarbers.map((barber) => (
                <option key={barber.id} value={barber.id}>{field(barber, "name", locale)}</option>
              ))}
            </select>
          </Field>

          <Field label={ar ? "الموعد (تاريخ ووقت)" : "Appointment (date & time)"} error={manualErrors.starts_at}>
            <input className="input" type="datetime-local" value={manual.starts_at} onChange={(event) => setManual({ ...manual, starts_at: event.target.value })} />
            {manual.starts_at ? <p className="hint" dir="ltr">{hebronLocalToIso(manual.starts_at)}</p> : null}
          </Field>

          <Field label={ar ? "اسم الزبون" : "Customer name"} error={manualErrors.customer_name}>
            <input className="input" value={manual.customer_name} onChange={(event) => setManual({ ...manual, customer_name: event.target.value })} />
          </Field>

          <Field label={ar ? "هاتف الزبون" : "Customer phone"} error={manualErrors.customer_phone}>
            <input className="input" dir="ltr" value={manual.customer_phone} onChange={(event) => setManual({ ...manual, customer_phone: event.target.value })} placeholder="0591234567" />
          </Field>

          <Field label={ar ? "بريد الزبون (اختياري)" : "Customer email (optional)"} error={manualErrors.customer_email}>
            <input className="input" dir="ltr" type="email" value={manual.customer_email} onChange={(event) => setManual({ ...manual, customer_email: event.target.value })} />
          </Field>

          <Field label={ar ? "الحالة" : "Status"} error={manualErrors.status}>
            <select className="select" value={manual.status} onChange={(event) => setManual({ ...manual, status: event.target.value })}>
              <option value="confirmed">{ar ? "مؤكّد" : "Confirmed"}</option>
              <option value="pending">{ar ? "بانتظار التأكيد" : "Pending"}</option>
            </select>
          </Field>

          <Field label={ar ? "ملاحظات الزبون" : "Customer notes"} error={manualErrors.notes} className="sm:col-span-2">
            <textarea className="textarea" rows={2} value={manual.notes} onChange={(event) => setManual({ ...manual, notes: event.target.value })} />
          </Field>

          <Field label={ar ? "ملاحظات داخلية" : "Internal notes"} error={manualErrors.admin_notes} className="sm:col-span-2">
            <textarea className="textarea" rows={2} value={manual.admin_notes} onChange={(event) => setManual({ ...manual, admin_notes: event.target.value })} />
          </Field>
        </div>
      </Modal>
    </div>
  );
}

function Info({ label, value, dir }) {
  return (
    <div>
      <dt className="text-[0.62rem] font-bold uppercase tracking-wider text-ink-soft/60">{label}</dt>
      <dd className="font-semibold text-olive-950" dir={dir}>{value || "—"}</dd>
    </div>
  );
}

export default function AdminBookingsPage() {
  return (
    <Suspense fallback={<LoadingBlock />}>
      <AdminBookingsContent />
    </Suspense>
  );
}
