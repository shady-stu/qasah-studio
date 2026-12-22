"use client";

import { useEffect, useState } from "react";
import { useRouter } from "next/navigation";
import Link from "next/link";
import { apiClient, ApiError } from "@/lib/api";
import { useAdmin } from "@/components/admin/ui";

export default function AdminLoginPage() {
  const { locale } = useAdmin();
  const router = useRouter();
  const ar = locale === "ar";

  const [form, setForm] = useState({ email: "", password: "" });
  const [error, setError] = useState(null);
  const [submitting, setSubmitting] = useState(false);

  useEffect(() => {
    apiClient("/auth/me", { locale })
      .then((payload) => {
        if (payload?.data?.user) router.replace("/admin");
      })
      .catch(() => {});
  }, [locale, router]);

  async function submit(event) {
    event.preventDefault();
    setSubmitting(true);
    setError(null);
    try {
      await apiClient("/auth/login", {
        method: "POST",
        locale,
        body: { email: form.email.trim(), password: form.password },
      });
      router.replace("/admin");
      router.refresh();
    } catch (err) {
      if (err instanceof ApiError && (err.status === 401 || err.status === 422)) {
        setError(ar ? "تحقّق من البريد وكلمة المرور." : "Check your email and password.");
      } else if (err instanceof ApiError && err.status === 403) {
        setError(err.message || (ar ? "الحساب موقوف." : "This account is disabled."));
      } else if (err instanceof ApiError && err.status === 429) {
        setError(
          ar
            ? "محاولات كثيرة. انتظر دقيقة ثم حاول مجدداً."
            : "Too many attempts. Wait a minute and try again."
        );
      } else {
        setError(ar ? "تعذّر الاتصال بالخادم. حاول مجدداً." : "Could not reach the server. Try again.");
      }
    } finally {
      setSubmitting(false);
    }
  }

  return (
    <div className="paper-texture grid min-h-svh place-items-center bg-[#f3eee2] px-4 py-12" dir={ar ? "rtl" : "ltr"}>
      <div className="w-full max-w-md">
        <div className="mb-6 text-center">
          <span className="mx-auto grid h-14 w-14 place-items-center rounded-full bg-olive-900 text-paper">
            <span className="display text-2xl leading-none">ق</span>
          </span>
          <h1 className="display mt-4 text-3xl text-olive-950">
            {ar ? "قصّة ستوديو" : "Qasah Studio"}
          </h1>
          <p className="mt-1 text-sm font-semibold text-ink-soft">
            {ar ? "لوحة إدارة المحتوى والمواعيد" : "Content & booking administration"}
          </p>
        </div>

        <form onSubmit={submit} className="card p-6">
          <h2 className="display text-xl text-olive-950">
            {ar ? "دخول الفريق" : "Team sign in"}
          </h2>

          <div className="mt-5 space-y-4">
            <div>
              <label className="label" htmlFor="adm-email">
                {ar ? "البريد الإلكتروني" : "Email"}
              </label>
              <input
                id="adm-email"
                type="email"
                className="input"
                dir="ltr"
                autoComplete="username"
                data-testid="login-email"
                value={form.email}
                onChange={(event) => setForm({ ...form, email: event.target.value })}
                required
              />
            </div>

            <div>
              <label className="label" htmlFor="adm-pass">
                {ar ? "كلمة المرور" : "Password"}
              </label>
              <input
                id="adm-pass"
                type="password"
                className="input"
                dir="ltr"
                autoComplete="current-password"
                data-testid="login-password"
                value={form.password}
                onChange={(event) => setForm({ ...form, password: event.target.value })}
                required
              />
            </div>
          </div>

          {error ? (
            <p role="alert" className="mt-4 rounded-xl border border-vermilion/40 bg-vermilion-soft/50 px-4 py-3 text-sm font-semibold text-vermilion-dark">
              {error}
            </p>
          ) : null}

          <button type="submit" className="btn btn-primary mt-5 w-full" data-testid="login-submit" disabled={submitting}>
            {submitting ? (ar ? "جارٍ الدخول…" : "Signing in…") : ar ? "دخول" : "Sign in"}
          </button>

          <div className="mt-5 rounded-xl bg-paper-2/60 px-4 py-3 text-[0.68rem] leading-6 text-ink-soft">
            <p className="font-bold text-olive-900">
              {ar ? "حسابات تجريبية" : "Demo accounts"}
            </p>
            <p dir="ltr">admin@qasahstudio.ps</p>
            <p dir="ltr">editor@qasahstudio.ps</p>
            <p className="mt-1 opacity-70">
              {ar
                ? "كلمات المرور موثّقة في README المشروع المحلي."
                : "Passwords are documented in the project's local README."}
            </p>
          </div>
        </form>

        <p className="mt-5 text-center text-xs text-ink-soft/60">
          <Link href="/" className="hover:text-olive-900">
            {ar ? "← العودة إلى الموقع" : "← Back to the site"}
          </Link>
        </p>
      </div>
    </div>
  );
}
