"use client";

import Link from "next/link";
import { useCallback, useEffect, useState } from "react";
import { apiClient } from "@/lib/api";
import { dict } from "@/lib/dictionary";
import { pick } from "@/lib/locale";
import { formatDate, formatNumber, timeOf } from "@/lib/format";
import {
  ErrorBlock,
  Icon,
  LoadingBlock,
  PageHeader,
  useAdmin,
} from "@/components/admin/ui";
import StatusBadge, { ContentStatusBadge } from "@/components/site/StatusBadge";

const KPI_DEFS = [
  { key: "posts_published", label: "admin.dashboard.postsPublished", icon: "pen", href: "/admin/posts" },
  { key: "posts_draft", label: "admin.dashboard.postsDraft", icon: "document", href: "/admin/posts" },
  { key: "active_services", label: "admin.dashboard.services", icon: "scissors", href: "/admin/services" },
  { key: "new_inquiries", label: "admin.dashboard.inquiries", icon: "inbox", href: "/admin/inquiries" },
  { key: "active_barbers", label: "admin.dashboard.barbers", icon: "user", href: "/admin/barbers" },
  { key: "today_bookings", label: "admin.dashboard.todayBookings", icon: "calendar", href: "/admin/bookings" },
  { key: "pending_bookings", label: "admin.dashboard.pendingBookings", icon: "clock", href: "/admin/bookings?status=pending" },
  { key: "upcoming_confirmed_bookings", label: "admin.dashboard.upcomingBookings", icon: "check", href: "/admin/bookings?status=confirmed" },
];

export default function DashboardPage() {
  const { locale, user } = useAdmin();
  const d = dict(locale);
  const [data, setData] = useState(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  const load = useCallback(async () => {
    setLoading(true);
    setError(null);
    try {
      const payload = await apiClient("/admin/dashboard", { locale });
      setData(payload.data);
    } catch (err) {
      setError(err?.message || d["common.loadError"]);
    } finally {
      setLoading(false);
    }
  }, [locale, d]);

  useEffect(() => {
    load();
  }, [load]);

  const kpis = data?.kpis || {};
  const recent = data?.recent || {};
  const visibleKpis = KPI_DEFS.filter((item) => kpis[item.key] !== undefined);
  const hour = new Date().getHours();
  const greeting =
    locale === "ar"
      ? hour < 12
        ? "صباح الخير"
        : hour < 18
          ? "مساء الخير"
          : "طاب مساؤك"
      : hour < 12
        ? "Good morning"
        : hour < 18
          ? "Good afternoon"
          : "Good evening";

  return (
    <div>
      <PageHeader
        title={
          locale === "ar"
            ? `${greeting}، ${user?.name || ""}`
            : `${greeting}, ${user?.name || ""}`
        }
        subtitle={arDate(locale)}
        actions={
          <Link href="/" target="_blank" className="btn btn-ghost btn-sm">
            {d["admin.nav.site"]} ↗
          </Link>
        }
      />

      {loading ? (
        <LoadingBlock label={d["common.loading"]} />
      ) : error ? (
        <ErrorBlock message={error} onRetry={load} retryLabel={d["common.retry"]} />
      ) : (
        <>
          <section>
            <h2 className="mb-3 text-[0.62rem] font-bold uppercase tracking-[0.2em] text-ink-soft/60">
              {d["admin.dashboard.kpis"]}
            </h2>
            <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
              {visibleKpis.map((item) => (
                <Link key={item.key} href={item.href} className="stat-tile">
                  <span className="grid h-10 w-10 place-items-center rounded-xl bg-olive-100 text-olive-800">
                    <Icon name={item.icon} size={18} />
                  </span>
                  <span className="stat-value">{formatNumber(kpis[item.key], locale)}</span>
                  <span className="text-[0.82rem] font-semibold text-ink-soft">
                    {d[item.label]}
                  </span>
                </Link>
              ))}
            </div>
          </section>

          <div className="mt-8 grid gap-5 xl:grid-cols-2">
            <Panel title={d["admin.dashboard.recentPosts"]} href="/admin/posts">
              {(recent.posts || []).length === 0 ? (
                <Muted>{d["common.noResults"]}</Muted>
              ) : (
                <ul className="divide-y divide-line/60">
                  {recent.posts.map((post) => (
                    <li key={post.id} className="flex items-center justify-between gap-3 py-2.5">
                      <Link
                        href={`/admin/posts/${post.id}`}
                        className="min-w-0 flex-1 truncate text-sm font-semibold text-olive-950 hover:text-vermilion"
                      >
                        {pick(locale, post.title_ar, post.title_en)}
                      </Link>
                      <ContentStatusBadge status={post.status} locale={locale} />
                    </li>
                  ))}
                </ul>
              )}
            </Panel>

            <Panel title={d["admin.dashboard.recentInquiries"]} href="/admin/inquiries">
              {(recent.inquiries || []).length === 0 ? (
                <Muted>{d["common.noResults"]}</Muted>
              ) : (
                <ul className="divide-y divide-line/60">
                  {recent.inquiries.map((inquiry) => (
                    <li key={inquiry.id} className="flex items-center justify-between gap-3 py-2.5">
                      <div className="min-w-0">
                        <p className="truncate text-sm font-semibold text-olive-950">{inquiry.name}</p>
                        <p className="truncate text-[0.7rem] text-ink-soft/70">{inquiry.subject}</p>
                      </div>
                      <StatusBadge status={inquiry.status} kind="inquiry" locale={locale} />
                    </li>
                  ))}
                </ul>
              )}
            </Panel>

            {recent.bookings ? (
              <Panel title={d["admin.dashboard.recentBookings"]} href="/admin/bookings">
                {(recent.bookings || []).length === 0 ? (
                  <Muted>{d["common.noResults"]}</Muted>
                ) : (
                  <ul className="divide-y divide-line/60">
                    {recent.bookings.map((booking) => (
                      <li key={booking.id} className="flex items-center justify-between gap-3 py-2.5">
                        <div className="min-w-0">
                          <p className="truncate text-sm font-semibold text-olive-950">
                            {booking.customer_name}
                            <span className="ms-2 font-mono text-[0.65rem] text-ink-soft/60" dir="ltr">
                              {booking.reference}
                            </span>
                          </p>
                          <p className="truncate text-[0.7rem] text-ink-soft/70">
                            {booking.service_name_ar} · {timeOf(booking.starts_at_local)}
                          </p>
                        </div>
                        <StatusBadge status={booking.status} locale={locale} />
                      </li>
                    ))}
                  </ul>
                )}
              </Panel>
            ) : null}

            {recent.upcoming_bookings ? (
              <Panel title={d["admin.dashboard.upcoming"]} href="/admin/bookings?status=confirmed">
                {(recent.upcoming_bookings || []).length === 0 ? (
                  <Muted>{d["common.noResults"]}</Muted>
                ) : (
                  <ul className="divide-y divide-line/60">
                    {recent.upcoming_bookings.map((booking) => (
                      <li key={booking.id} className="flex items-center justify-between gap-3 py-2.5">
                        <div className="min-w-0">
                          <p className="truncate text-sm font-semibold text-olive-950">
                            {booking.customer_name} · {booking.barber_name_ar}
                          </p>
                          <p className="truncate text-[0.7rem] text-ink-soft/70" dir="ltr">
                            {formatDate(booking.starts_at_local, locale, { weekday: "short" })} ·{" "}
                            {timeOf(booking.starts_at_local)}
                          </p>
                        </div>
                        <StatusBadge status={booking.status} locale={locale} />
                      </li>
                    ))}
                  </ul>
                )}
              </Panel>
            ) : null}
          </div>
        </>
      )}
    </div>
  );
}

function Panel({ title, href, children }) {
  const { locale } = useAdmin();
  return (
    <section className="admin-card p-5 sm:p-6">
      <div className="mb-3 flex items-center justify-between gap-3 border-b border-line/60 pb-3">
        <h2 className="text-[0.95rem] font-extrabold text-olive-950">{title}</h2>
        <Link
          href={href}
          className="shrink-0 rounded-full border border-line px-3 py-1.5 text-[0.7rem] font-bold text-olive-900 transition hover:border-gold hover:bg-gold/10"
        >
          {dict(locale)["cta.viewAll"]}
        </Link>
      </div>
      {children}
    </section>
  );
}

function Muted({ children }) {
  return <p className="py-8 text-center text-sm font-semibold text-ink-soft">{children}</p>;
}

function arDate(locale) {
  return new Intl.DateTimeFormat(locale === "ar" ? "ar-PS" : "en-GB", {
    weekday: "long",
    day: "numeric",
    month: "long",
    year: "numeric",
  }).format(new Date());
}
