"use client";

import { useState } from "react";
import { apiClient, ApiError } from "@/lib/api";
import { dict } from "@/lib/dictionary";
import { field } from "@/lib/locale";

const PHONE_RE = /^(?:\+970|00970|0)?5[69]\d{7}$/;

export default function ContactForm({ branches = [], locale = "ar" }) {
  const d = dict(locale);
  const [form, setForm] = useState({
    name: "",
    phone: "",
    email: "",
    branch_id: "",
    subject: "",
    message: "",
    website: "",
  });
  const [errors, setErrors] = useState({});
  const [submitting, setSubmitting] = useState(false);
  const [sent, setSent] = useState(false);
  const [error, setError] = useState(null);

  function update(key, value) {
    setForm((current) => ({ ...current, [key]: value }));
  }

  async function submit(event) {
    event.preventDefault();
    if (submitting) return;

    const nextErrors = {};
    const name = form.name.trim();
    const phone = form.phone.trim();
    const email = form.email.trim();
    const subject = form.subject.trim();
    const message = form.message.trim();
    if (name.length < 2) nextErrors.name = name ? d["book.errors.validation"] : d["admin.form.required"];
    if (!PHONE_RE.test(phone)) nextErrors.phone = phone ? d["book.errors.validation"] : d["admin.form.required"];
    if (email && !/^\S+@\S+\.\S+$/.test(email)) nextErrors.email = d["book.errors.validation"];
    if (subject.length < 3) nextErrors.subject = subject ? d["book.errors.validation"] : d["admin.form.required"];
    if (message.length < 10) nextErrors.message = message ? d["book.errors.validation"] : d["admin.form.required"];

    setErrors(nextErrors);
    setError(null);
    if (Object.keys(nextErrors).length) {
      setError(d["book.errors.validation"]);
      return;
    }

    setSubmitting(true);
    try {
      await apiClient("/contact-inquiries", {
        method: "POST",
        locale,
        body: {
          name: form.name.trim(),
          phone: form.phone.trim(),
          ...(form.email.trim() ? { email: form.email.trim() } : {}),
          ...(form.branch_id ? { branch_id: Number(form.branch_id) } : {}),
          subject: form.subject.trim(),
          message: form.message.trim(),
          website: form.website,
          locale,
        },
      });
      setSent(true);
      setForm({
        name: "",
        phone: "",
        email: "",
        branch_id: "",
        subject: "",
        message: "",
        website: "",
      });
    } catch (err) {
      if (err instanceof ApiError && err.code === "VALIDATION_ERROR" && err.errors) {
        setErrors(err.errors);
        setError(d["contact.form.error"]);
      } else if (err instanceof ApiError && err.status === 429) {
        setError(
          locale === "ar"
            ? "أرسلت رسائل كثيرة. انتظر دقيقة ثم حاول مجدداً."
            : "Too many messages. Wait a minute and try again."
        );
      } else {
        setError(d["contact.form.error"]);
      }
    } finally {
      setSubmitting(false);
    }
  }

  if (sent) {
    return (
      <div className="card p-8 text-center" role="status" aria-live="polite">
        <span className="mx-auto mb-4 grid h-14 w-14 place-items-center rounded-full bg-olive-100 text-2xl text-olive-800">
          ✓
        </span>
        <h2 className="display text-2xl text-olive-950">{d["contact.form.success"]}</h2>
        <button
          type="button"
          className="btn btn-ghost mt-6"
          onClick={() => setSent(false)}
        >
          {d["contact.form.title"]}
        </button>
      </div>
    );
  }

  return (
    <form
      onSubmit={submit}
      className="card p-6"
      noValidate
      data-contact-dirty={["name", "phone", "email", "subject", "message"].some((key) => form[key].trim())}
    >
      <h2 className="display text-xl text-olive-950">{d["contact.form.title"]}</h2>

      <div className="mt-5 grid gap-4 sm:grid-cols-2">
        <div>
          <label className="label" htmlFor="ct-name">
            {d["contact.form.name"]} *
          </label>
          <input
            id="ct-name"
            className="input"
            value={form.name}
            autoComplete="name"
            required
            minLength={2}
            maxLength={100}
            aria-invalid={Boolean(errors.name)}
            aria-describedby={errors.name ? "ct-name-error" : undefined}
            onChange={(event) => update("name", event.target.value)}
          />
          {errors.name ? <p id="ct-name-error" className="field-error">{String(errors.name)}</p> : null}
        </div>

        <div>
          <label className="label" htmlFor="ct-phone">
            {d["contact.form.phone"]} *
          </label>
          <input
            id="ct-phone"
            className="input"
            value={form.phone}
            inputMode="tel"
            dir="ltr"
            autoComplete="tel"
            required
            maxLength={25}
            aria-invalid={Boolean(errors.phone)}
            aria-describedby={errors.phone ? "ct-phone-error" : undefined}
            onChange={(event) => update("phone", event.target.value)}
            placeholder="0591234567"
          />
          {errors.phone ? <p id="ct-phone-error" className="field-error">{String(errors.phone)}</p> : null}
        </div>

        <div>
          <label className="label" htmlFor="ct-email">
            {d["contact.form.email"]}
          </label>
          <input
            id="ct-email"
            className="input"
            type="email"
            dir="ltr"
            autoComplete="email"
            maxLength={190}
            aria-invalid={Boolean(errors.email)}
            aria-describedby={errors.email ? "ct-email-error" : undefined}
            value={form.email}
            onChange={(event) => update("email", event.target.value)}
          />
          {errors.email ? <p id="ct-email-error" className="field-error">{String(errors.email)}</p> : null}
        </div>

        <div>
          <label className="label" htmlFor="ct-branch">
            {d["contact.form.branch"]}
          </label>
          <select
            id="ct-branch"
            className="select"
            value={form.branch_id}
            onChange={(event) => update("branch_id", event.target.value)}
          >
            <option value="">{d["common.none"]}</option>
            {branches.map((branch) => (
              <option key={branch.id} value={branch.id}>
                {field(branch, "name", locale)}
              </option>
            ))}
          </select>
        </div>

        <div className="sm:col-span-2">
          <label className="label" htmlFor="ct-subject">
            {d["contact.form.subject"]} *
          </label>
          <input
            id="ct-subject"
            className="input"
            value={form.subject}
            required
            minLength={3}
            maxLength={150}
            aria-invalid={Boolean(errors.subject)}
            aria-describedby={errors.subject ? "ct-subject-error" : undefined}
            onChange={(event) => update("subject", event.target.value)}
          />
          {errors.subject ? <p id="ct-subject-error" className="field-error">{String(errors.subject)}</p> : null}
        </div>

        <div className="sm:col-span-2">
          <label className="label" htmlFor="ct-message">
            {d["contact.form.message"]} *
          </label>
          <textarea
            id="ct-message"
            className="textarea"
            rows={5}
            value={form.message}
            required
            minLength={10}
            maxLength={2000}
            aria-invalid={Boolean(errors.message)}
            aria-describedby={errors.message ? "ct-message-error" : undefined}
            onChange={(event) => update("message", event.target.value)}
          />
          {errors.message ? <p id="ct-message-error" className="field-error">{String(errors.message)}</p> : null}
        </div>

        {/* Honeypot: hidden from people, tempting for bots. */}
        <div className="hidden" aria-hidden="true">
          <label htmlFor="ct-website">Website</label>
          <input
            id="ct-website"
            tabIndex={-1}
            autoComplete="off"
            value={form.website}
            onChange={(event) => update("website", event.target.value)}
          />
        </div>
      </div>

      {error ? (
        <p role="alert" className="mt-4 rounded-xl border border-vermilion/40 bg-vermilion-soft/50 px-4 py-3 text-sm font-semibold text-vermilion-dark">
          {error}
        </p>
      ) : null}

      <button type="submit" className="btn btn-primary mt-5" disabled={submitting}>
        {submitting ? d["contact.form.sending"] : d["contact.form.submit"]}
      </button>
    </form>
  );
}
