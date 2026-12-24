"use client";

import { useCallback, useEffect, useState } from "react";
import { apiClient } from "@/lib/api";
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
} from "@/components/admin/ui";
import { Stars } from "@/components/site/ReviewsSection";
import { field } from "@/lib/locale";
import { formatDate } from "@/lib/format";

const STATUSES = ["pending", "approved", "rejected"];

function StatusBadge({ status, ar }) {
  const styles = {
    pending: "badge-gold",
    approved: "badge-olive",
    rejected: "badge-vermilion",
  };
  const labels = ar
    ? { pending: "قيد المراجعة", approved: "منشور", rejected: "مرفوض" }
    : { pending: "Pending", approved: "Approved", rejected: "Rejected" };
  return <span className={`badge ${styles[status] || "badge-neutral"}`}>{labels[status] || status}</span>;
}

export default function AdminReviewsPage() {
  const { locale } = useAdmin();
  const ar = locale === "ar";
  const { notice, show, clear } = useNotice();

  const [rows, setRows] = useState([]);
  const [meta, setMeta] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [status, setStatus] = useState("pending");
  const [query, setQuery] = useState("");
  const [search, setSearch] = useState("");
  const [page, setPage] = useState(1);
  const [busyId, setBusyId] = useState(null);

  const load = useCallback(async () => {
    setLoading(true);
    try {
      const params = new URLSearchParams({ per_page: "15", page: String(page), sort: "newest" });
      if (search) params.set("q", search);
      if (status) params.set("status", status);
      const payload = await apiClient(`/admin/reviews?${params.toString()}`, { locale });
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

  async function act(review, action) {
    if (busyId) return;
    if (action === "delete") {
      const ok = window.confirm(ar ? "حذف هذا التقييم نهائياً؟" : "Delete this review permanently?");
      if (!ok) return;
    }
    setBusyId(review.id);
    try {
      if (action === "delete") {
        await apiClient(`/admin/reviews/${review.id}`, { method: "DELETE", locale });
        show(ar ? "تم حذف التقييم." : "Review deleted.");
      } else {
        await apiClient(`/admin/reviews/${review.id}/status`, {
          method: "PATCH",
          locale,
          body: { status: action === "approve" ? "approved" : "rejected" },
        });
        show(ar ? "تم تحديث التقييم." : "Review updated.");
      }
      load();
    } catch (err) {
      show(err?.message || "update error", "error");
    } finally {
      setBusyId(null);
    }
  }

  return (
    <div>
      <PageHeader
        title={ar ? "التقييمات" : "Reviews"}
        subtitle={ar ? "اعتمد تقييمات الزبائن أو ارفضها — لا يظهر للعموم إلا المعتمد." : "Approve or reject customer reviews — only approved ones are public."}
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
          <input
            className="input flex-1"
            placeholder={ar ? "بحث بالاسم أو التعليق…" : "Search name or comment…"}
            value={query}
            onChange={(event) => setQuery(event.target.value)}
          />
          <button type="submit" className="btn btn-ghost btn-sm shrink-0">{ar ? "بحث" : "Search"}</button>
        </form>
        <select
          className="select sm:w-48"
          value={status}
          aria-label={ar ? "حالة التقييم" : "Review status"}
          onChange={(event) => { setStatus(event.target.value); setPage(1); }}
        >
          <option value="">{ar ? "كل الحالات" : "All statuses"}</option>
          {STATUSES.map((value) => (
            <option key={value} value={value}>
              {ar ? { pending: "قيد المراجعة", approved: "منشور", rejected: "مرفوض" }[value] : value}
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
            columns={[
              ar ? "الزبون" : "Customer",
              ar ? "التقييم" : "Rating",
              ar ? "الخدمة" : "Service",
              ar ? "التعليق" : "Comment",
              ar ? "الحالة" : "Status",
              ar ? "إجراءات" : "Actions",
            ]}
            count={rows.length}
            empty={<EmptyBlock message={ar ? "لا توجد تقييمات مطابقة." : "No matching reviews."} />}
          >
            {rows.map((row) => (
              <tr key={row.id}>
                <td>
                  <div className="font-semibold text-olive-950">{row.customer_name}</div>
                  <div className="text-[0.68rem] text-ink-soft/70">{formatDate(row.created_at, locale)}</div>
                </td>
                <td>
                  <span className="flex items-center gap-1.5">
                    <Stars value={row.rating} size={14} />
                    <span className="text-xs font-bold tabular-nums" dir="ltr">{row.rating}/5</span>
                  </span>
                </td>
                <td className="text-xs text-ink-soft">
                  <div className="font-semibold text-olive-950">{row.service ? field(row.service, "name", locale) : "—"}</div>
                  {row.barber ? <div>{field(row.barber, "name", locale)}</div> : null}
                </td>
                <td className="max-w-64">
                  {row.title ? <div className="truncate text-xs font-bold text-olive-950">{row.title}</div> : null}
                  <div className="line-clamp-2 text-xs leading-5 text-ink-soft">{row.comment}</div>
                </td>
                <td><StatusBadge status={row.status} ar={ar} /></td>
                <td>
                  <div className="flex flex-wrap gap-1.5">
                    {row.status !== "approved" ? (
                      <button
                        type="button"
                        className="btn btn-primary btn-sm"
                        disabled={busyId === row.id}
                        onClick={() => act(row, "approve")}
                      >
                        {ar ? "اعتماد" : "Approve"}
                      </button>
                    ) : null}
                    {row.status !== "rejected" ? (
                      <button
                        type="button"
                        className="btn btn-ghost btn-sm"
                        disabled={busyId === row.id}
                        onClick={() => act(row, "reject")}
                      >
                        {ar ? "رفض" : "Reject"}
                      </button>
                    ) : null}
                    <button
                      type="button"
                      className="btn btn-danger btn-sm"
                      disabled={busyId === row.id}
                      onClick={() => act(row, "delete")}
                    >
                      {ar ? "حذف" : "Delete"}
                    </button>
                  </div>
                </td>
              </tr>
            ))}
          </Table>
          <Pagination meta={meta} onPage={setPage} locale={locale} />
        </>
      )}
    </div>
  );
}
