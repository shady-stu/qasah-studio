"use client";

import { useCallback, useEffect, useState } from "react";
import { apiClient, ApiError } from "@/lib/api";
import {
  useAdmin,
  useNotice,
  PageHeader,
  Table,
  LoadingBlock,
  ErrorBlock,
  EmptyBlock,
  Notice,
  Modal,
  Field,
  Toggle,
  Icon,
} from "@/components/admin/ui";
import { formatDateTime } from "@/lib/format";

const EMPTY = {
  name: "",
  email: "",
  password: "",
  password_confirmation: "",
  role: "editor",
  is_active: true,
};

export default function AdminUsersPage() {
  const { locale, user: me } = useAdmin();
  const ar = locale === "ar";
  const { notice, show, clear } = useNotice();

  const [rows, setRows] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);
  const [open, setOpen] = useState(false);
  const [editing, setEditing] = useState(null);
  const [form, setForm] = useState(EMPTY);
  const [errors, setErrors] = useState({});
  const [saving, setSaving] = useState(false);

  const load = useCallback(async () => {
    setLoading(true);
    try {
      const payload = await apiClient("/admin/users?per_page=100", { locale });
      setRows(payload.data || []);
      setError(null);
    } catch (err) {
      setError(err?.message || "load error");
    } finally {
      setLoading(false);
    }
  }, [locale]);

  useEffect(() => {
    load();
  }, [load]);

  function openCreate() {
    setEditing(null);
    setForm(EMPTY);
    setErrors({});
    setOpen(true);
  }

  function openEdit(row) {
    setEditing(row);
    setForm({
      name: row.name || "",
      email: row.email || "",
      password: "",
      password_confirmation: "",
      role: row.role,
      is_active: !!row.is_active,
    });
    setErrors({});
    setOpen(true);
  }

  async function save() {
    setSaving(true);
    setErrors({});
    const payload = {
      name: form.name.trim(),
      email: form.email.trim(),
      role: form.role,
      is_active: !!form.is_active,
    };
    if (form.password) {
      payload.password = form.password;
      payload.password_confirmation = form.password_confirmation;
    }
    try {
      if (editing) {
        await apiClient(`/admin/users/${editing.id}`, { method: "PATCH", locale, body: payload });
        show(ar ? "تم التحديث." : "Updated.");
      } else {
        await apiClient("/admin/users", { method: "POST", locale, body: payload });
        show(ar ? "تم إنشاء المستخدم." : "User created.");
      }
      setOpen(false);
      load();
    } catch (err) {
      if (err?.code === "SELF_ACTION_NOT_ALLOWED") {
        show(ar ? "لا يمكنك تعديل دورك أو تعطيل حسابك." : "You cannot change your own role or deactivate yourself.", "error");
      } else if (err?.code === "LAST_ADMIN_PROTECTED") {
        show(ar ? "لا يمكن ترك النظام بلا مدير نشط." : "At least one active admin must remain.", "error");
      } else if (err instanceof ApiError && err.errors) {
        setErrors(err.errors);
        show(String(Object.values(err.errors).flat()[0] || err.message), "error");
      } else {
        show(err?.message || "save error", "error");
      }
    } finally {
      setSaving(false);
    }
  }

  async function remove(row) {
    if (!window.confirm(ar ? "حذف المستخدم؟" : "Delete this user?")) return;
    try {
      await apiClient(`/admin/users/${row.id}`, { method: "DELETE", locale });
      show(ar ? "تم الحذف." : "Deleted.");
      load();
    } catch (err) {
      show(
        err?.code === "SELF_ACTION_NOT_ALLOWED"
          ? ar
            ? "لا يمكنك حذف حسابك."
            : "You cannot delete your own account."
          : err?.code === "LAST_ADMIN_PROTECTED"
            ? ar
              ? "لا يمكن حذف آخر مدير نشط."
              : "The last active admin cannot be deleted."
            : err?.message || "delete error",
        "error"
      );
    }
  }

  return (
    <div>
      <PageHeader
        title={ar ? "المستخدمون" : "Users"}
        subtitle={ar ? "حسابات الفريق وصلاحياتها." : "Team accounts and their roles."}
        actions={
          <button type="button" className="btn btn-primary btn-sm" onClick={openCreate}>
            <Icon name="plus" size={14} />
            {ar ? "مستخدم جديد" : "New user"}
          </button>
        }
      />

      {notice ? <Notice kind={notice.kind} onClose={clear}>{notice.message}</Notice> : null}

      {loading ? (
        <LoadingBlock />
      ) : error ? (
        <ErrorBlock message={error} onRetry={load} retryLabel={ar ? "إعادة" : "Retry"} />
      ) : (
        <Table
          columns={[ar ? "الاسم" : "Name", ar ? "البريد" : "Email", ar ? "الدور" : "Role", ar ? "الحالة" : "Status", ar ? "آخر دخول" : "Last login", ""]}
          count={rows.length}
          empty={<EmptyBlock message={ar ? "لا يوجد مستخدمون." : "No users."} />}
        >
          {rows.map((row) => (
            <tr key={row.id}>
              <td>
                <div className="font-semibold text-olive-950">
                  {row.name}
                  {row.id === me?.id ? (
                    <span className="badge badge-gold ms-2">{ar ? "أنت" : "You"}</span>
                  ) : null}
                </div>
              </td>
              <td className="text-xs text-ink-soft" dir="ltr">{row.email}</td>
              <td>
                <span className={`badge ${row.role === "admin" ? "badge-olive" : "badge-neutral"}`}>
                  {ar ? (row.role === "admin" ? "مدير" : "محرّر") : row.role}
                </span>
              </td>
              <td>
                <span className={`badge ${row.is_active ? "badge-olive" : "badge-vermilion"}`}>
                  {row.is_active ? (ar ? "نشط" : "Active") : ar ? "موقوف" : "Inactive"}
                </span>
              </td>
              <td className="text-[0.7rem] text-ink-soft">{formatDateTime(row.last_login_at, locale)}</td>
              <td>
                <div className="flex justify-end gap-1.5">
                  <button type="button" className="btn btn-ghost btn-sm !px-2.5" onClick={() => openEdit(row)}>{ar ? "تعديل" : "Edit"}</button>
                  <button type="button" className="btn btn-danger btn-sm !px-2.5" onClick={() => remove(row)}>{ar ? "حذف" : "Delete"}</button>
                </div>
              </td>
            </tr>
          ))}
        </Table>
      )}

      <Modal open={open} title={editing ? (ar ? "تعديل مستخدم" : "Edit user") : ar ? "مستخدم جديد" : "New user"} onClose={() => setOpen(false)} footer={
        <>
          <button type="button" className="btn btn-ghost btn-sm" onClick={() => setOpen(false)}>{ar ? "إلغاء" : "Cancel"}</button>
          <button type="button" className="btn btn-primary btn-sm" onClick={save} disabled={saving}>{saving ? "…" : ar ? "حفظ" : "Save"}</button>
        </>
      }>
        <div className="grid gap-4 sm:grid-cols-2">
          <Field label={ar ? "الاسم" : "Name"} error={errors.name}>
            <input className="input" value={form.name} onChange={(event) => setForm({ ...form, name: event.target.value })} />
          </Field>
          <Field label={ar ? "البريد الإلكتروني" : "Email"} error={errors.email}>
            <input className="input" type="email" dir="ltr" value={form.email} onChange={(event) => setForm({ ...form, email: event.target.value })} />
          </Field>
          <Field label={ar ? "الدور" : "Role"} error={errors.role}>
            <select
              className="select"
              value={form.role}
              disabled={editing?.id === me?.id}
              onChange={(event) => setForm({ ...form, role: event.target.value })}
            >
              <option value="editor">{ar ? "محرّر" : "Editor"}</option>
              <option value="admin">{ar ? "مدير" : "Admin"}</option>
            </select>
          </Field>
          <div className="flex items-end pb-1">
            <Toggle
              checked={form.is_active}
              onChange={(value) => (editing?.id === me?.id ? null : setForm({ ...form, is_active: value }))}
              label={ar ? "حساب نشط" : "Active account"}
            />
          </div>
          <Field
            label={editing ? (ar ? "كلمة مرور جديدة (اختياري)" : "New password (optional)") : ar ? "كلمة المرور" : "Password"}
            error={errors.password}
            className="sm:col-span-2"
          >
            <input className="input" type="password" dir="ltr" autoComplete="new-password" value={form.password} onChange={(event) => setForm({ ...form, password: event.target.value })} />
            <p className="hint">{ar ? "12 حرفاً على الأقل، مع حروف وأرقام." : "At least 12 characters with letters and numbers."}</p>
          </Field>
          <Field label={ar ? "تأكيد كلمة المرور" : "Confirm password"} error={errors.password_confirmation} className="sm:col-span-2">
            <input className="input" type="password" dir="ltr" autoComplete="new-password" value={form.password_confirmation} onChange={(event) => setForm({ ...form, password_confirmation: event.target.value })} />
          </Field>
          {editing ? (
            <p className="sm:col-span-2 rounded-lg bg-paper-2/60 px-3 py-2 text-[0.66rem] leading-5 text-ink-soft">
              {ar
                ? "تغيير كلمة المرور يُنهي جلسات المستخدم الأخرى. لا يمكنك تعديل دورك أو تعطيل حسابك بنفسك."
                : "Changing a password ends the user's other sessions. You cannot change your own role or deactivate yourself."}
            </p>
          ) : null}
        </div>
      </Modal>
    </div>
  );
}
