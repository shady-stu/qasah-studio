"use client";

import Link from "next/link";
import { usePathname, useRouter } from "next/navigation";
import { useEffect, useRef, useState } from "react";
import { apiClient, ApiError, resetCsrf } from "@/lib/api";
import { dict } from "@/lib/dictionary";
import { useLocale } from "@/lib/client-locale";
import { AdminContext, Icon } from "./ui";
import CommandPalette from "./CommandPalette";

const NAV_SECTIONS = [
  {
    label: "admin.nav.content",
    items: [
      { href: "/admin", icon: "dashboard", label: "admin.nav.dashboard", permission: "dashboard.view", exact: true },
      { href: "/admin/pages", icon: "document", label: "admin.nav.pages", permission: "content.manage" },
      { href: "/admin/posts", icon: "pen", label: "admin.nav.posts", permission: "content.manage" },
      { href: "/admin/services", icon: "scissors", label: "admin.nav.services", permission: "content.manage" },
      { href: "/admin/categories", icon: "tag", label: "admin.nav.categories", permission: "content.manage" },
      { href: "/admin/media", icon: "image", label: "admin.nav.media", permission: "media.manage" },
      { href: "/admin/ai", icon: "sparkles", label: "admin.nav.ai", permission: "ai.use" },
    ],
  },
  {
    label: "admin.nav.operations",
    items: [
      { href: "/admin/bookings", icon: "calendar", label: "admin.nav.bookings", permission: "bookings.manage" },
      { href: "/admin/inquiries", icon: "inbox", label: "admin.nav.inquiries", permission: "inquiries.manage" },
      { href: "/admin/reviews", icon: "star", label: "admin.nav.reviews", permission: "reviews.manage" },
      { href: "/admin/branches", icon: "map", label: "admin.nav.branches", permission: "schedule.manage" },
      { href: "/admin/barbers", icon: "user", label: "admin.nav.barbers", permission: "schedule.manage" },
      { href: "/admin/schedule", icon: "clock", label: "admin.nav.schedule", permission: "schedule.manage" },
    ],
  },
  {
    label: "admin.nav.management",
    items: [
      { href: "/admin/navigation", icon: "menu", label: "admin.nav.navigation", permission: "navigation.manage" },
      { href: "/admin/settings", icon: "settings", label: "admin.nav.settings", permission: "settings.manage" },
      { href: "/admin/users", icon: "users", label: "admin.nav.users", permission: "users.manage" },
    ],
  },
];

export default function AdminShell({ children }) {
  const pathname = usePathname();
  const router = useRouter();
  const isLogin = pathname === "/admin/login";

  const [locale, setLocaleState] = useLocale();
  const d = dict(locale);
  const [user, setUser] = useState(null);
  const [loading, setLoading] = useState(!isLogin);
  const [authError, setAuthError] = useState(null);
  const [authAttempt, setAuthAttempt] = useState(0);
  const [navOpen, setNavOpen] = useState(false);
  const authenticated = useRef(false);

  useEffect(() => {
    if (isLogin) {
      setLoading(false);
      return;
    }
    let alive = true;
    // Locale changes refresh permissions in the background without unmounting
    // editors, filters, or other unsaved page state.
    if (!authenticated.current) setLoading(true);
    setAuthError(null);
    apiClient("/auth/me", { locale })
      .then((payload) => {
        if (!alive) return;
        const nextUser = payload.data?.user || null;
        authenticated.current = Boolean(nextUser);
        setUser(nextUser);
        if (!nextUser) router.replace("/admin/login");
      })
      .catch((error) => {
        if (!alive) return;
        if (error instanceof ApiError && (error.status === 401 || error.status === 403)) {
          authenticated.current = false;
          setUser(null);
          router.replace("/admin/login");
        } else {
          setAuthError(error?.message || (locale === "ar" ? "تعذّر التحقق من الجلسة." : "Could not verify your session."));
        }
      })
      .finally(() => alive && setLoading(false));
    return () => {
      alive = false;
    };
  }, [isLogin, locale, router, authAttempt]);

  useEffect(() => setNavOpen(false), [pathname]);

  useEffect(() => {
    function expireSession() {
      authenticated.current = false;
      setUser(null);
      setLoading(false);
      resetCsrf();
      router.replace("/admin/login");
    }
    window.addEventListener("qs:session-expired", expireSession);
    return () => window.removeEventListener("qs:session-expired", expireSession);
  }, [router]);

  function toggleLocale() {
    setLocaleState(locale === "ar" ? "en" : "ar");
  }

  async function logout() {
    try {
      await apiClient("/auth/logout", { method: "POST", locale });
    } catch {
      // Ignore: the session may already be gone.
    }
    resetCsrf();
    authenticated.current = false;
    setUser(null);
    router.replace("/admin/login");
  }

  const context = { user, setUser, locale, setLocale: setLocaleState, d };

  if (isLogin) {
    return <AdminContext.Provider value={context}>{children}</AdminContext.Provider>;
  }

  if (loading) {
    return (
      <div className="grid min-h-svh place-items-center bg-[#f3eee2]">
        <div className="flex flex-col items-center gap-3 text-sm text-ink-soft">
          <span className="h-9 w-9 rounded-full border-2 border-olive-200 border-t-olive-800 spin" />
          {d["common.loading"]}
        </div>
      </div>
    );
  }

  if (authError && !user) {
    return (
      <div className="grid min-h-svh place-items-center bg-[#f3eee2] px-4">
        <div className="card max-w-md p-6 text-center" role="alert">
          <h1 className="display text-2xl text-olive-950">{d["common.error"]}</h1>
          <p className="mt-2 text-sm leading-6 text-ink-soft">{authError}</p>
          <button type="button" className="btn btn-primary mt-5" onClick={() => setAuthAttempt((value) => value + 1)}>
            {d["common.retry"]}
          </button>
        </div>
      </div>
    );
  }

  const permissions = user?.permissions || [];
  const routeItem = NAV_SECTIONS.flatMap((section) => section.items).find((item) =>
    item.exact ? pathname === item.href : pathname.startsWith(item.href)
  );
  const denied = Boolean(routeItem?.permission && !permissions.includes(routeItem.permission));
  const paletteItems = NAV_SECTIONS.flatMap((section) =>
    section.items
      .filter((item) => !item.permission || permissions.includes(item.permission))
      .map((item) => ({
        href: item.href,
        icon: item.icon,
        label: d[item.label],
        section: d[section.label],
      }))
  );

  return (
    <AdminContext.Provider value={context}>
      <div className="admin-shell min-h-svh lg:flex" dir={locale === "ar" ? "rtl" : "ltr"}>
        <aside
          data-open={navOpen}
          className="admin-sidebar z-50 flex w-72 shrink-0 flex-col"
        >
          <div className="flex items-center justify-between gap-2 px-5 py-5">
            <Link href="/admin" className="flex items-center gap-3">
              <span className="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-gold text-olive-950 shadow-[0_8px_20px_-8px_rgba(185,150,67,0.9)]">
                <span className="display text-xl leading-none">ق</span>
              </span>
              <span>
                <span className="display block text-base text-paper">{d["brand.name"]}</span>
                <span className="block text-[0.62rem] font-bold uppercase tracking-[0.2em] text-paper/55">
                  {d["admin.title"]}
                </span>
              </span>
            </Link>
            <button
              type="button"
              className="grid h-10 w-10 shrink-0 place-items-center rounded-full text-paper/70 transition hover:bg-white/10 hover:text-paper lg:hidden"
              onClick={() => setNavOpen(false)}
              aria-label={d["common.close"]}
            >
              <Icon name="close" size={16} />
            </button>
          </div>

          <nav className="flex-1 space-y-6 overflow-y-auto px-3 pb-4" aria-label={d["admin.title"]}>
            {NAV_SECTIONS.map((section) => {
              const items = section.items.filter(
                (item) => !item.permission || permissions.includes(item.permission)
              );
              if (!items.length) return null;
              return (
                <div key={section.label}>
                  <p className="mb-2 px-3 text-[0.65rem] font-bold uppercase tracking-[0.18em] text-paper/55">
                    {d[section.label]}
                  </p>
                  <div className="space-y-1">
                    {items.map((item) => {
                      const active = item.exact
                        ? pathname === item.href
                        : pathname.startsWith(item.href);
                      return (
                        <Link
                          key={item.href}
                          href={item.href}
                          className="admin-nav-link"
                          data-active={active}
                          aria-current={active ? "page" : undefined}
                        >
                          <Icon name={item.icon} size={18} />
                          <span className="truncate">{d[item.label]}</span>
                        </Link>
                      );
                    })}
                  </div>
                </div>
              );
            })}
          </nav>

          <div className="border-t border-white/10 px-3 py-3">
            <div className="mb-2 flex items-center gap-2.5 rounded-xl bg-white/5 px-3 py-2">
              <span className="grid h-8 w-8 place-items-center rounded-full bg-olive-700 text-xs font-bold text-paper">
                {(user?.name || "?").charAt(0)}
              </span>
              <div className="min-w-0">
                <div className="truncate text-xs font-bold text-paper">{user?.name}</div>
                <div className="truncate text-[0.6rem] text-paper/45">
                  {d[`admin.users.role.${user?.role}`] || user?.role}
                </div>
              </div>
            </div>
            <div className="flex gap-1.5">
              <Link
                href="/"
                target="_blank"
                className="admin-nav-link flex-1 justify-center !px-2 !py-1.5 text-[0.7rem]"
              >
                <Icon name="external" size={13} />
                {d["admin.nav.site"]}
              </Link>
              <button
                type="button"
                onClick={logout}
                className="admin-nav-link flex-1 justify-center !px-2 !py-1.5 text-[0.7rem]"
              >
                <Icon name="logout" size={13} />
                {d["admin.signOut"]}
              </button>
            </div>
          </div>
        </aside>

        {navOpen ? (
          <button
            type="button"
            aria-label="close"
            className="fixed inset-0 z-40 bg-olive-950/40 lg:hidden"
            onClick={() => setNavOpen(false)}
          />
        ) : null}

        <div className="min-w-0 flex-1">
          <header className="sticky top-0 z-30 border-b border-line bg-[#f7f2e7]/90 backdrop-blur">
            <div className="flex items-center justify-between gap-3 px-4 py-2.5 sm:px-6 lg:px-8">
              <div className="flex items-center gap-2">
                <button
                  type="button"
                  className="grid h-10 w-10 shrink-0 place-items-center rounded-xl border border-line bg-white/60 text-olive-900 transition hover:border-olive-400 lg:hidden"
                  onClick={() => setNavOpen(true)}
                  aria-label={d["nav.menu"]}
                >
                  <Icon name="menu" size={17} />
                </button>
                <div className="min-w-0">
                  <p className="truncate text-sm font-extrabold text-olive-950">
                    {routeItem ? d[routeItem.label] : d["admin.title"]}
                  </p>
                  <p className="truncate text-[0.68rem] font-semibold text-ink-soft">
                    {user?.name} · {d[`admin.users.role.${user?.role}`] || user?.role}
                  </p>
                </div>
              </div>

              <div className="flex items-center gap-2">
                <button
                  type="button"
                  onClick={() => window.dispatchEvent(new Event("qs:command"))}
                  className="hidden min-h-10 items-center gap-2 rounded-full border border-line bg-white/60 px-4 text-xs font-bold text-ink-soft transition hover:border-olive-400 hover:text-olive-900 sm:flex"
                >
                  <Icon name="search" size={14} />
                  <span>{d["admin.command.search"]}</span>
                  <kbd className="command-kbd" dir="ltr">
                    Ctrl K
                  </kbd>
                </button>
                <button
                  type="button"
                  onClick={() => window.dispatchEvent(new Event("qs:command"))}
                  className="grid h-10 w-10 shrink-0 place-items-center rounded-xl border border-line bg-white/60 text-olive-900 sm:hidden"
                  aria-label={d["admin.command.open"]}
                >
                  <Icon name="search" size={16} />
                </button>
                <button
                  type="button"
                  onClick={toggleLocale}
                  className="min-h-10 rounded-full border border-line bg-white/60 px-4 text-xs font-bold text-olive-900 transition hover:border-olive-500"
                >
                  {locale === "ar" ? "English" : "العربية"}
                </button>
                <span className="hidden rounded-full bg-olive-100 px-3 py-1.5 text-xs font-bold text-olive-800 sm:inline">
                  {d[`admin.users.role.${user?.role}`] || user?.role}
                </span>
              </div>
            </div>
          </header>

          <main className="mx-auto w-full max-w-[1440px] px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
            {denied ? (
              <section className="card mx-auto max-w-xl p-8 text-center" role="alert">
                <span className="mx-auto grid h-12 w-12 place-items-center rounded-full bg-vermilion-soft text-vermilion-dark">
                  <Icon name="close" size={20} />
                </span>
                <h1 className="display mt-4 text-2xl text-olive-950">
                  {locale === "ar" ? "غير مصرّح بالوصول" : "Access denied"}
                </h1>
                <p className="mt-2 text-sm leading-7 text-ink-soft">
                  {locale === "ar"
                    ? "هذا القسم مخصّص لدور آخر. لم يتم إرسال أي طلب إلى بياناته."
                    : "This section requires another role. No request was sent to its data."}
                </p>
                <Link href="/admin" className="btn btn-primary mt-5">
                  {d["admin.nav.dashboard"]}
                </Link>
              </section>
            ) : children}
          </main>
        </div>
      </div>
      <CommandPalette items={paletteItems} locale={locale} />
    </AdminContext.Provider>
  );
}
