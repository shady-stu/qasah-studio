"use client";

import Link from "next/link";
import { useCallback, useEffect, useRef, useState } from "react";
import { apiClient } from "@/lib/api";
import { dict } from "@/lib/dictionary";
import {
  EmptyBlock,
  ErrorBlock,
  Icon,
  LoadingBlock,
  PageHeader,
  Pagination,
  Table,
  useAdmin,
  useNotice,
} from "./ui";

/**
 * Generic admin resource table with search, filters, pagination and delete.
 */
export default function ResourceTable({
  resource,
  title,
  subtitle = null,
  createHref = null,
  createLabel,
  columns,
  filters = [],
  renderCells,
  deleteUrl = (id) => `/admin/${resource}/${id}`,
  canDelete = true,
  perPage = 15,
  headerActions = null,
}) {
  const { locale } = useAdmin();
  const d = dict(locale);
  const { notice, show, clear } = useNotice();

  const [rows, setRows] = useState([]);
  const [meta, setMeta] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [query, setQuery] = useState("");
  const [search, setSearch] = useState("");
  const [filterValues, setFilterValues] = useState(() =>
    Object.fromEntries(filters.map((filter) => [filter.name, filter.initial || ""]))
  );
  const [page, setPage] = useState(1);
  const [deleting, setDeleting] = useState(null);
  const requestRef = useRef(0);

  const load = useCallback(async () => {
    const requestId = ++requestRef.current;
    setLoading(true);
    setError(null);
    const params = new URLSearchParams({ per_page: String(perPage), page: String(page) });
    if (search.trim()) params.set("q", search.trim());
    for (const [key, value] of Object.entries(filterValues)) {
      if (value !== "" && value !== undefined && value !== null) params.set(key, value);
    }
    try {
      const payload = await apiClient(`/admin/${resource}?${params.toString()}`, { locale });
      if (requestRef.current !== requestId) return;
      setRows(payload.data || []);
      setMeta(payload.meta || null);
    } catch (err) {
      if (requestRef.current !== requestId) return;
      setError(err?.message || d["common.loadError"]);
    } finally {
      if (requestRef.current === requestId) setLoading(false);
    }
  }, [resource, locale, page, search, filterValues, perPage, d]);

  useEffect(() => {
    load();
  }, [load]);

  function submitSearch(event) {
    event.preventDefault();
    setPage(1);
    setSearch(query);
  }

  function updateFilter(name, value) {
    setPage(1);
    setFilterValues((current) => ({ ...current, [name]: value }));
  }

  async function remove(id) {
    if (!window.confirm(d["admin.deleteConfirm"])) return;
    setDeleting(id);
    try {
      await apiClient(deleteUrl(id), { method: "DELETE", locale });
      show(d["admin.deleted"]);
      load();
    } catch (err) {
      show(
        err?.payload?.message ||
          err?.message ||
          (locale === "ar" ? "تعذّر الحذف." : "Could not delete."),
        "error"
      );
    } finally {
      setDeleting(null);
    }
  }

  return (
    <div>
      <PageHeader
        title={title}
        subtitle={subtitle}
        actions={
          <>
            {headerActions}
            {createHref ? (
              <Link href={createHref} className="btn btn-primary btn-sm">
                <Icon name="plus" size={14} />
                {createLabel || d["admin.new"]}
              </Link>
            ) : null}
          </>
        }
      />

      {notice ? (
        <div className={`mb-4 rounded-xl border px-4 py-2.5 text-sm font-semibold ${
          notice.kind === "error"
            ? "border-vermilion/40 bg-vermilion-soft/50 text-vermilion-dark"
            : "border-olive-300 bg-olive-100 text-olive-900"
        }`}>
          {notice.message}
        </div>
      ) : null}

      <div className="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center">
        <form onSubmit={submitSearch} className="flex flex-1 items-center gap-2">
          <div className="relative flex-1">
            <span className="pointer-events-none absolute inset-y-0 start-3 grid place-items-center text-ink-soft/50">
              <Icon name="search" size={15} />
            </span>
            <input
              className="input ps-9"
              placeholder={d["admin.filters.search"]}
              value={query}
              onChange={(event) => setQuery(event.target.value)}
            />
          </div>
          <button type="submit" className="btn btn-ghost btn-sm">
            {d["common.search"]}
          </button>
        </form>

        {filters.map((filter) => (
          <select
            key={filter.name}
            className="select sm:w-44"
            value={filterValues[filter.name] ?? ""}
            onChange={(event) => updateFilter(filter.name, event.target.value)}
            aria-label={filter.label}
          >
            <option value="">{filter.label}</option>
            {filter.options.map((option) => (
              <option key={option.value} value={option.value}>
                {option.label}
              </option>
            ))}
          </select>
        ))}
      </div>

      {loading ? (
        <LoadingBlock label={d["common.loading"]} />
      ) : error ? (
        <ErrorBlock message={error} onRetry={load} retryLabel={d["common.retry"]} />
      ) : (
        <>
          <Table
            columns={columns}
            count={rows.length}
            empty={<EmptyBlock message={d["common.noResults"]} />}
          >
            {/* The render prop only receives data + a delete handler. */}
            {/* eslint-disable-next-line react-hooks/refs */}
            {rows.map((row) => (
              <tr key={row.id}>
                {renderCells(row, { locale, d, deleting, remove })}
              </tr>
            ))}
          </Table>
          <Pagination meta={meta} onPage={setPage} locale={locale} />
        </>
      )}
    </div>
  );
}

export function RowActions({ editHref, onDelete, deleting, d, extra = null }) {
  return (
    <div className="flex items-center justify-end gap-1.5">
      {extra}
      <Link href={editHref} className="btn btn-ghost btn-sm !px-2.5">
        {d["common.edit"]}
      </Link>
      <button
        type="button"
        className="btn btn-danger btn-sm !px-2.5"
        onClick={onDelete}
        disabled={deleting}
      >
        {deleting ? "…" : d["common.delete"]}
      </button>
    </div>
  );
}
