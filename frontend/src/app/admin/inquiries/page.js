"use client";

import { useCallback, useEffect, useRef, useState } from "react";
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
} from "@/components/admin/ui";
import StatusBadge from "@/components/site/StatusBadge";
import { formatDateTime } from "@/lib/format";
import { pick } from "@/lib/locale";

const STATUSES = ["new", "in_progress", "resolved"];

export default function AdminInquiriesPage() {
  const { locale } = useAdmin();
  const ar = locale === "ar";
  const { notice, show, clear } = useNotice();

  const [rows, setRows] = useState([]);
  const [meta, setMeta] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [status, setStatus] = useState("");
  const [query, setQuery] = useState("");
  const [search, setSearch] = useState("");
  const [page, setPage] = useState(1);

  const [detail, setDetail] = useState(null);
  const [detailLoading, setDetailLoading] = useState(false);
  const [targetStatus, setTargetStatus] = useState("new");
  const [notes, setNotes] = useState("");
  const [saving, setSaving] = useState(false);
  const detailRequest = useRef(0);

  const load = useCallback(async () => {
    setLoading(true);
    try {
      const params = new URLSearchParams({ per_page: "15", page: String(page), sort: "newest" });
      if (search) params.set("q", search);
      if (status) params.set("status", status);
      const payload = await apiClient(`/admin/inquiries?${params.toString()}`, { locale });
      setRows(payload.data || []);
      setMeta(payload.meta || null);
      setError(null);
    } catch (err) {
      setError(err?.message || "load error");
    } finally {
      setLoading(false);
    }
  }, [locale, page, search, status]);

  useEffect(() => {
    load();
  }, [load]);

  async function openDetail(row) {
    const requestId = ++detailRequest.current;
    setDetailLoading(true);
    setDetail({ id: row.id });
    setTargetStatus(row.status || "new");
    setNotes("");
    try {
      const payload = await apiClient(`/admin/inquiries/${row.id}`, { locale });
      if (requestId !== detailRequest.current) return;
      const inquiry = payload.data.inquiry;
      setDetail(inquiry);
      setTargetStatus(inquiry.status);
      setNotes(inquiry.admin_notes || "");
    } catch (err) {
      if (requestId !== detailRequest.current) return;
      show(err?.message || "load error", "error");
      setDetail(null);
    } finally {
      if (requestId === detailRequest.current) setDetailLoading(false);
    }
  }

  function closeDetail() {
    detailRequest.current += 1;
    setDetail(null);
    setDetailLoading(false);
  }

  async function save() {
    if (!detail?.id || !detail?.status || detailLoading || saving) return;
    setSaving(true);
    try {
      const payload = await apiClient(`/admin/inquiries/${detail.id}`, {
        method: "PATCH",
        locale,
        body: { status: targetStatus, admin_notes: notes || null },
      });
      setDetail(payload.data.inquiry);
      show(ar ? "تم تحديث الاستفسار." : "Inquiry updated.");
      load();
    } catch (err) {
      show(
        err instanceof ApiError && err.code === "INVALID_STATUS_TRANSITION"
          ? ar
            ? "هذا الانتقال غير مسموح."
            : "This transition is not allowed."
          : err?.message || "update error",
        "error"
      );
    } finally {
      setSaving(false);
    }
  }

  return (
    <div>
      <PageHeader
        title={ar ? "الاستفسارات" : "Inquiries"}
        subtitle={ar ? "رسائل الزبائن من صفحة التواصل." : "Messages from the contact page."}
      />

      {notice ? (
        <Notice kind={notice.kind} onClose={clear}>
          {notice.message}
        </Notice>
      ) : null}

      <div className="mb-4 flex flex-col gap-2 sm:flex-row">
        <form
          className="flex flex-1 gap-2"
          onSubmit={(event) => {
            event.preventDefault();
            setPage(1);
            setSearch(query.trim());
          }}
        >
          <input className="input" placeholder={ar ? "بحث بالاسم أو الهاتف أو الموضوع…" : "Search name, phone, or subject…"} value={query} onChange={(event) => setQuery(event.target.value)} />
          <button type="submit" className="btn btn-ghost btn-sm">{ar ? "بحث" : "Search"}</button>
        </form>
        <select className="select sm:w-48" value={status} onChange={(event) => { setStatus(event.target.value); setPage(1); }}>
          <option value="">{ar ? "كل الحالات" : "All statuses"}</option>
          {STATUSES.map((value) => (
            <option key={value} value={value}>
              {ar ? { new: "جديد", in_progress: "قيد المعالجة", resolved: "تم الحل" }[value] : value}
            </option>
          ))}
        </select>
      </div>

      {loading ? (
        <LoadingBlock />
      ) : error ? (
        <ErrorBlock message={error} onRetry={load} retryLabel={ar ? "إعادة" : "Retry"} />
      ) : (
        <>
          <Table
            columns={[ar ? "المرسل" : "From", ar ? "الموضوع" : "Subject", ar ? "الفرع" : "Branch", ar ? "الوقت" : "Received", ar ? "الحالة" : "Status", ""]}
            count={rows.length}
            empty={<EmptyBlock message={ar ? "لا توجد استفسارات." : "No inquiries yet."} />}
          >
            {rows.map((row) => (
              <tr key={row.id}>
                <td>
                  <div className="font-semibold text-olive-950">{row.name}</div>
                  <div className="text-[0.68rem] text-ink-soft/60" dir="ltr">{row.phone}</div>
                </td>
                <td className="max-w-56">
                  <div className="truncate text-xs font-semibold text-olive-900">{row.subject}</div>
                  <div className="truncate text-[0.68rem] text-ink-soft/60">{row.message}</div>
                </td>
                <td className="text-xs text-ink-soft">{row.branch ? pick(locale, row.branch.name_ar, row.branch.name_en) : "—"}</td>
                <td className="text-[0.7rem] text-ink-soft">{formatDateTime(row.created_at, locale)}</td>
                <td><StatusBadge status={row.status} kind="inquiry" locale={locale} /></td>
                <td>
                  <button type="button" className="btn btn-ghost btn-sm !px-2.5" onClick={() => openDetail(row)}>
                    {ar ? "فتح" : "Open"}
                  </button>
                </td>
              </tr>
            ))}
          </Table>
          <Pagination meta={meta} onPage={setPage} locale={locale} />
        </>
      )}

      <Modal
        open={!!detail}
        title={detail?.subject || (ar ? "استفسار" : "Inquiry")}
        onClose={closeDetail}
        footer={
          detail?.id ? (
            <>
              <button type="button" className="btn btn-ghost btn-sm" onClick={closeDetail}>
                {ar ? "إغلاق" : "Close"}
              </button>
              <button type="button" className="btn btn-primary btn-sm" onClick={save} disabled={saving || detailLoading || !detail?.status}>
                {saving ? "…" : ar ? "تحديث" : "Update"}
              </button>
            </>
          ) : null
        }
      >
        {detailLoading ? (
          <LoadingBlock />
        ) : detail ? (
          <div className="space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-2">
              <StatusBadge status={detail.status} kind="inquiry" locale={locale} />
              <span className="text-[0.7rem] text-ink-soft/60">{formatDateTime(detail.created_at, locale)}</span>
            </div>

            <dl className="grid grid-cols-2 gap-3 text-sm">
              <div>
                <dt className="text-[0.62rem] font-bold uppercase tracking-wider text-ink-soft/60">{ar ? "الاسم" : "Name"}</dt>
                <dd className="font-semibold text-olive-950">{detail.name}</dd>
              </div>
              <div>
                <dt className="text-[0.62rem] font-bold uppercase tracking-wider text-ink-soft/60">{ar ? "الهاتف" : "Phone"}</dt>
                <dd className="font-semibold text-olive-950" dir="ltr">{detail.phone}</dd>
              </div>
              <div>
                <dt className="text-[0.62rem] font-bold uppercase tracking-wider text-ink-soft/60">{ar ? "البريد" : "Email"}</dt>
                <dd className="truncate font-semibold text-olive-950" dir="ltr">{detail.email || "—"}</dd>
              </div>
              <div>
                <dt className="text-[0.62rem] font-bold uppercase tracking-wider text-ink-soft/60">{ar ? "الفرع" : "Branch"}</dt>
                <dd className="font-semibold text-olive-950">{detail.branch ? pick(locale, detail.branch.name_ar, detail.branch.name_en) : "—"}</dd>
              </div>
            </dl>

            <div className="rounded-xl bg-paper-2/50 p-4 text-sm leading-7 text-ink-soft" dir="auto">
              {detail.message}
            </div>

            <div className="grid gap-4 sm:grid-cols-2">
              <Field label={ar ? "الحالة" : "Status"}>
                <select className="select" value={targetStatus} onChange={(event) => setTargetStatus(event.target.value)}>
                  {STATUSES.map((value) => (
                    <option key={value} value={value}>
                      {ar ? { new: "جديد", in_progress: "قيد المعالجة", resolved: "تم الحل" }[value] : value}
                    </option>
                  ))}
                </select>
              </Field>
              <Field label={ar ? "المسؤول" : "Handled by"}>
                <input className="input" value={detail.handled_by?.name || "—"} readOnly />
              </Field>
            </div>

            <Field label={ar ? "ملاحظات المعالجة" : "Handling notes"}>
              <textarea className="textarea" rows={3} maxLength={2000} value={notes} onChange={(event) => setNotes(event.target.value)} />
            </Field>

            {detail.resolved_at ? (
              <p className="text-[0.7rem] text-olive-700">
                {ar ? "تم الحل في: " : "Resolved at: "}
                {formatDateTime(detail.resolved_at, locale)}
              </p>
            ) : null}
          </div>
        ) : null}
      </Modal>
    </div>
  );
}
