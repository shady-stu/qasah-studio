"use client";

import { useCallback, useEffect, useState } from "react";
import { apiClient, ApiError } from "@/lib/api";
import {
  useAdmin,
  useNotice,
  PageHeader,
  LoadingBlock,
  ErrorBlock,
  EmptyBlock,
  Notice,
  Modal,
  Field,
  Toggle,
  Icon,
} from "@/components/admin/ui";
import { dict } from "@/lib/dictionary";
import { field, pick } from "@/lib/locale";
import { formatDate } from "@/lib/format";

const PERIOD_EMPTY = {
  slug: "",
  name_ar: "",
  name_en: "",
  starts_on: "",
  ends_on: "",
  priority: 0,
  is_active: true,
};

function shortTime(value) {
  return value ? String(value).slice(0, 5) : "";
}

export default function AdminSchedulePage() {
  const { locale } = useAdmin();
  const ar = locale === "ar";
  const d = dict(locale);
  const { notice, show, clear } = useNotice();

  const [periods, setPeriods] = useState([]);
  const [branches, setBranches] = useState([]);
  const [barbers, setBarbers] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  const [selectedPeriod, setSelectedPeriod] = useState(null);
  const [tab, setTab] = useState("branch");
  const [branchId, setBranchId] = useState("");
  const [barberId, setBarberId] = useState("");

  const [branchDays, setBranchDays] = useState([]);
  const [barberDays, setBarberDays] = useState([]);
  const [matrixLoading, setMatrixLoading] = useState(false);
  const [matrixError, setMatrixError] = useState(null);
  const [savingBatch, setSavingBatch] = useState(false);

  const [periodModal, setPeriodModal] = useState(false);
  const [editingPeriod, setEditingPeriod] = useState(null);
  const [periodForm, setPeriodForm] = useState(PERIOD_EMPTY);
  const [periodErrors, setPeriodErrors] = useState({});
  const [periodSaving, setPeriodSaving] = useState(false);

  const loadPeriods = useCallback(async () => {
    setLoading(true);
    try {
      const payload = await apiClient("/admin/schedule-periods", { locale });
      setPeriods(payload.data || []);
      setSelectedPeriod((current) => {
        const list = payload.data || [];
        return list.find((period) => period.id === current?.id) || list[0] || null;
      });
      setError(null);
    } catch (err) {
      setError(err?.message || "load error");
    } finally {
      setLoading(false);
    }
  }, [locale]);

  useEffect(() => {
    loadPeriods();
    apiClient("/admin/branches?per_page=100", { locale })
      .then((payload) => {
        setBranches(payload.data || []);
        setBranchId((current) => current || String(payload.data?.[0]?.id || ""));
      })
      .catch(() => setBranches([]));
    apiClient("/admin/barbers?per_page=100", { locale })
      .then((payload) => {
        setBarbers(payload.data || []);
        setBarberId((current) => current || String(payload.data?.[0]?.id || ""));
      })
      .catch(() => setBarbers([]));
  }, [loadPeriods, locale]);

  const loadBranchHours = useCallback(async () => {
    if (!selectedPeriod || !branchId) return;
    setMatrixLoading(true);
    try {
      const payload = await apiClient(
        `/admin/schedule-periods/${selectedPeriod.id}/branch-hours?branch_id=${branchId}`,
        { locale }
      );
      setBranchDays(
        (payload.data.days || []).map((day) => ({
          ...day,
          opens_at: shortTime(day.opens_at),
          closes_at: shortTime(day.closes_at),
        }))
      );
      setMatrixError(null);
    } catch (err) {
      setMatrixError(err?.message || "load error");
    } finally {
      setMatrixLoading(false);
    }
  }, [selectedPeriod, branchId, locale]);

  const loadBarberSchedule = useCallback(async () => {
    if (!selectedPeriod || !barberId) return;
    setMatrixLoading(true);
    try {
      const payload = await apiClient(
        `/admin/schedule-periods/${selectedPeriod.id}/barbers/${barberId}/schedule`,
        { locale }
      );
      setBarberDays(
        (payload.data.days || []).map((day) => ({
          ...day,
          starts_at: shortTime(day.starts_at),
          ends_at: shortTime(day.ends_at),
          break_start: shortTime(day.break_start),
          break_end: shortTime(day.break_end),
        }))
      );
      setMatrixError(null);
    } catch (err) {
      setMatrixError(err?.message || "load error");
    } finally {
      setMatrixLoading(false);
    }
  }, [selectedPeriod, barberId, locale]);

  useEffect(() => {
    if (tab === "branch") loadBranchHours();
    else loadBarberSchedule();
  }, [tab, loadBranchHours, loadBarberSchedule]);

  async function saveBranchHours() {
    setSavingBatch(true);
    try {
      const payload = await apiClient(
        `/admin/schedule-periods/${selectedPeriod.id}/branch-hours/${branchId}`,
        { method: "PUT", locale, body: { days: branchDays } }
      );
      setBranchDays(
        (payload.data.days || []).map((day) => ({
          ...day,
          opens_at: shortTime(day.opens_at),
          closes_at: shortTime(day.closes_at),
        }))
      );
      show(ar ? "تم حفظ ساعات الفرع." : "Branch hours saved.");
    } catch (err) {
      if (err instanceof ApiError && err.errors) {
        show(String(Object.values(err.errors).flat()[0] || err.message), "error");
      } else {
        show(err?.message || "save error", "error");
      }
    } finally {
      setSavingBatch(false);
    }
  }

  async function saveBarberSchedule() {
    setSavingBatch(true);
    try {
      await apiClient(
        `/admin/schedule-periods/${selectedPeriod.id}/barbers/${barberId}/schedule`,
        { method: "PUT", locale, body: { days: barberDays } }
      );
      show(ar ? "تم حفظ جدول الحلّاق." : "Barber schedule saved.");
      loadBarberSchedule();
    } catch (err) {
      if (err instanceof ApiError && err.errors) {
        show(String(Object.values(err.errors).flat()[0] || err.message), "error");
      } else {
        show(err?.message || "save error", "error");
      }
    } finally {
      setSavingBatch(false);
    }
  }

  function openPeriodCreate() {
    setEditingPeriod(null);
    setPeriodForm({ ...PERIOD_EMPTY });
    setPeriodErrors({});
    setPeriodModal(true);
  }

  function openPeriodEdit(period) {
    setEditingPeriod(period);
    setPeriodForm({
      slug: period.slug || "",
      name_ar: period.name_ar || "",
      name_en: period.name_en || "",
      starts_on: period.starts_on || "",
      ends_on: period.ends_on || "",
      priority: period.priority || 0,
      is_active: !!period.is_active,
    });
    setPeriodErrors({});
    setPeriodModal(true);
  }

  async function savePeriod() {
    setPeriodSaving(true);
    setPeriodErrors({});
    try {
      if (editingPeriod) {
        const body = editingPeriod.is_default
          ? { name_ar: periodForm.name_ar.trim(), name_en: periodForm.name_en.trim() || null, priority: Number(periodForm.priority || 0) }
          : {
              slug: periodForm.slug.trim(),
              name_ar: periodForm.name_ar.trim(),
              name_en: periodForm.name_en.trim() || null,
              starts_on: periodForm.starts_on,
              ends_on: periodForm.ends_on,
              priority: Number(periodForm.priority || 0),
              is_active: !!periodForm.is_active,
            };
        await apiClient(`/admin/schedule-periods/${editingPeriod.id}`, { method: "PATCH", locale, body });
        show(ar ? "تم تحديث الفترة." : "Period updated.");
      } else {
        await apiClient("/admin/schedule-periods", {
          method: "POST",
          locale,
          body: {
            slug: periodForm.slug.trim(),
            name_ar: periodForm.name_ar.trim(),
            name_en: periodForm.name_en.trim() || null,
            starts_on: periodForm.starts_on,
            ends_on: periodForm.ends_on,
            priority: Number(periodForm.priority || 0),
            is_active: !!periodForm.is_active,
          },
        });
        show(ar ? "تم إنشاء الفترة." : "Period created.");
      }
      setPeriodModal(false);
      loadPeriods();
    } catch (err) {
      if (err instanceof ApiError && err.errors) {
        setPeriodErrors(err.errors);
        show(String(Object.values(err.errors).flat()[0] || err.message), "error");
      } else {
        show(err?.message || "save error", "error");
      }
    } finally {
      setPeriodSaving(false);
    }
  }

  async function deletePeriod(period) {
    if (!window.confirm(ar ? "حذف الفترة؟" : "Delete this period?")) return;
    try {
      await apiClient(`/admin/schedule-periods/${period.id}`, { method: "DELETE", locale });
      show(ar ? "تم الحذف." : "Deleted.");
      loadPeriods();
    } catch (err) {
      show(
        err?.code === "DEFAULT_PERIOD_PROTECTED"
          ? ar
            ? "الفترة الافتراضية محمية."
            : "The default period is protected."
          : err?.message || "delete error",
        "error"
      );
    }
  }

  function updateBranchDay(index, patch) {
    setBranchDays((days) =>
      days.map((day, i) => {
        if (i !== index) return day;
        const next = { ...day, ...patch };
        if (next.is_closed) {
          next.opens_at = "";
          next.closes_at = "";
          next.spans_next_day = false;
        }
        return next;
      })
    );
  }

  function updateBarberDay(index, patch) {
    setBarberDays((days) => days.map((day, i) => (i === index ? { ...day, ...patch } : day)));
  }

  const statusLabels = {
    default: d["admin.schedule.default"],
    active: d["admin.schedule.active"],
    upcoming: d["admin.schedule.upcoming"],
    past: d["admin.schedule.past"],
    inactive: d["admin.schedule.inactive"],
  };

  if (loading) return <LoadingBlock />;
  if (error) return <ErrorBlock message={error} onRetry={loadPeriods} retryLabel={ar ? "إعادة" : "Retry"} />;

  return (
    <div>
      <PageHeader
        title={ar ? "الجداول والمواسم" : "Schedules & seasons"}
        subtitle={ar ? "ساعات الفروع، جداول الحلّاقين، وفترات رمضان والعيد." : "Branch hours, barber schedules, and Ramadan/Eid periods."}
        actions={
          <button type="button" className="btn btn-primary btn-sm" onClick={openPeriodCreate}>
            <Icon name="plus" size={14} />
            {ar ? "فترة جديدة" : "New period"}
          </button>
        }
      />

      {notice ? <Notice kind={notice.kind} onClose={clear}>{notice.message}</Notice> : null}

      <div className="grid gap-5 xl:grid-cols-[0.8fr_1.6fr]">
        <section className="admin-card p-3">
          <h2 className="mb-2 px-2 text-[0.62rem] font-bold uppercase tracking-[0.2em] text-ink-soft/60">
            {ar ? "فترات الجدول" : "Schedule periods"}
          </h2>
          {periods.length === 0 ? (
            <EmptyBlock message={ar ? "لا توجد فترات." : "No periods."} />
          ) : (
            <ul className="space-y-1.5">
              {periods.map((period) => {
                const active = selectedPeriod?.id === period.id;
                return (
                  <li key={period.id}>
                    <button
                      type="button"
                      onClick={() => setSelectedPeriod(period)}
                      className={`w-full rounded-xl border px-3 py-2.5 text-start transition ${
                        active ? "border-olive-900 bg-olive-100" : "border-line bg-white hover:border-olive-300"
                      }`}
                    >
                      <div className="flex items-center justify-between gap-2">
                        <span className="text-sm font-extrabold text-olive-950">
                          {period.is_default ? pick(locale, period.name_ar, period.name_en) : field(period, "name", locale)}
                        </span>
                        <span className={`badge ${period.status === "default" || period.status === "active" ? "badge-olive" : period.status === "upcoming" ? "badge-gold" : "badge-neutral"}`}>
                          {statusLabels[period.status] || period.status}
                        </span>
                      </div>
                      <div className="mt-1 flex items-center justify-between gap-2 text-[0.66rem] text-ink-soft/60">
                        <span dir="ltr">
                          {period.starts_on ? `${period.starts_on} → ${period.ends_on}` : ar ? "دائم" : "Permanent"}
                        </span>
                        <span className="flex gap-1.5">
                          <button
                            type="button"
                            className="underline decoration-dotted hover:text-olive-900"
                            onClick={(event) => {
                              event.stopPropagation();
                              openPeriodEdit(period);
                            }}
                          >
                            {ar ? "تعديل" : "Edit"}
                          </button>
                          {!period.is_default ? (
                            <button
                              type="button"
                              className="text-vermilion-dark hover:underline"
                              onClick={(event) => {
                                event.stopPropagation();
                                deletePeriod(period);
                              }}
                            >
                              {ar ? "حذف" : "Delete"}
                            </button>
                          ) : null}
                        </span>
                      </div>
                    </button>
                  </li>
                );
              })}
            </ul>
          )}
        </section>

        <section className="admin-card p-4">
          <div className="mb-4 flex flex-wrap items-center gap-2">
            <div className="flex overflow-hidden rounded-full border border-line">
              <button type="button" className="px-4 py-1.5 text-xs font-bold" data-active={tab === "branch"} onClick={() => setTab("branch")}
                style={tab === "branch" ? { background: "var(--color-olive-900)", color: "#fff" } : {}}>
                {ar ? "ساعات الفرع" : "Branch hours"}
              </button>
              <button type="button" className="px-4 py-1.5 text-xs font-bold" data-active={tab === "barber"} onClick={() => setTab("barber")}
                style={tab === "barber" ? { background: "var(--color-olive-900)", color: "#fff" } : {}}>
                {ar ? "جدول الحلّاق" : "Barber schedule"}
              </button>
            </div>

            {tab === "branch" ? (
              <select className="select ms-auto sm:w-52" value={branchId} onChange={(event) => setBranchId(event.target.value)}>
                {branches.map((branch) => (
                  <option key={branch.id} value={branch.id}>{field(branch, "name", locale)}</option>
                ))}
              </select>
            ) : (
              <select className="select ms-auto sm:w-56" value={barberId} onChange={(event) => setBarberId(event.target.value)}>
                {barbers.map((barber) => (
                  <option key={barber.id} value={barber.id}>
                    {field(barber, "name", locale)} — {field(barber.branch, "name", locale)}
                  </option>
                ))}
              </select>
            )}
          </div>

          {selectedPeriod?.is_default && tab === "branch" ? (
            <p className="mb-3 rounded-lg bg-gold-soft/30 px-3 py-2 text-[0.68rem] text-olive-900">
              {ar
                ? "هذه الفترة الافتراضية تُستخدم خارج فترات المواسم."
                : "This default period applies outside seasonal periods."}
            </p>
          ) : null}

          {matrixLoading ? (
            <LoadingBlock />
          ) : matrixError ? (
            <ErrorBlock message={matrixError} />
          ) : tab === "branch" ? (
            <div className="space-y-2">
              {branchDays.map((day, index) => (
                <div key={day.day_of_week} className="grid items-center gap-2 rounded-xl border border-line bg-white p-2.5 sm:grid-cols-[6rem_5rem_1fr_1fr_auto]">
                  <span className="text-xs font-bold text-olive-900">{d[`weekday.${day.day_of_week}`]}</span>
                  <label className="flex items-center gap-1.5 text-[0.68rem] font-semibold text-ink-soft">
                    <input
                      type="checkbox"
                      checked={!!day.is_closed}
                      onChange={(event) => updateBranchDay(index, { is_closed: event.target.checked })}
                      className="h-3.5 w-3.5 accent-[var(--color-olive-800)]"
                    />
                    {ar ? "مغلق" : "Closed"}
                  </label>
                  <input
                    type="time"
                    className="input !py-1.5"
                    value={day.is_closed ? "" : day.opens_at || ""}
                    disabled={day.is_closed}
                    onChange={(event) => updateBranchDay(index, { opens_at: event.target.value })}
                    aria-label={d["admin.schedule.opening"]}
                  />
                  <input
                    type="time"
                    className="input !py-1.5"
                    value={day.is_closed ? "" : day.closes_at || ""}
                    disabled={day.is_closed}
                    onChange={(event) => updateBranchDay(index, { closes_at: event.target.value })}
                    aria-label={d["admin.schedule.closing"]}
                  />
                  <label className="flex items-center gap-1.5 text-[0.64rem] text-ink-soft">
                    <input
                      type="checkbox"
                      checked={!!day.spans_next_day}
                      disabled={day.is_closed}
                      onChange={(event) => updateBranchDay(index, { spans_next_day: event.target.checked })}
                      className="h-3.5 w-3.5 accent-[var(--color-olive-800)]"
                    />
                    {ar ? "يمتد" : "Next day"}
                  </label>
                </div>
              ))}
              <div className="flex justify-end pt-2">
                <button type="button" className="btn btn-primary btn-sm" onClick={saveBranchHours} disabled={savingBatch}>
                  {savingBatch ? "…" : ar ? "حفظ ساعات الفرع" : "Save branch hours"}
                </button>
              </div>
            </div>
          ) : (
            <div className="space-y-2">
              {barberDays.map((day, index) => (
                <div key={day.day_of_week} className="grid items-center gap-2 rounded-xl border border-line bg-white p-2.5 sm:grid-cols-[5.5rem_auto_auto_1fr_1fr_1fr_1fr]">
                  <span className="text-xs font-bold text-olive-900">{d[`weekday.${day.day_of_week}`]}</span>
                  <label className="flex items-center gap-1 text-[0.64rem] font-semibold text-ink-soft">
                    <input
                      type="checkbox"
                      checked={!!day.inherit}
                      onChange={(event) => updateBarberDay(index, { inherit: event.target.checked, is_day_off: false })}
                      className="h-3.5 w-3.5 accent-[var(--color-olive-800)]"
                    />
                    {ar ? "اتباع" : "Inherit"}
                  </label>
                  <label className="flex items-center gap-1 text-[0.64rem] font-semibold text-ink-soft">
                    <input
                      type="checkbox"
                      checked={!!day.is_day_off}
                      disabled={day.inherit}
                      onChange={(event) => updateBarberDay(index, { is_day_off: event.target.checked })}
                      className="h-3.5 w-3.5 accent-[var(--color-vermilion)]"
                    />
                    {ar ? "إجازة" : "Off"}
                  </label>
                  <input
                    type="time"
                    className="input !py-1.5"
                    value={day.inherit || day.is_day_off ? "" : day.starts_at || ""}
                    disabled={day.inherit || day.is_day_off}
                    onChange={(event) => updateBarberDay(index, { starts_at: event.target.value })}
                    aria-label={d["admin.schedule.start"]}
                  />
                  <input
                    type="time"
                    className="input !py-1.5"
                    value={day.inherit || day.is_day_off ? "" : day.ends_at || ""}
                    disabled={day.inherit || day.is_day_off}
                    onChange={(event) => updateBarberDay(index, { ends_at: event.target.value })}
                    aria-label={d["admin.schedule.end"]}
                  />
                  <input
                    type="time"
                    className="input !py-1.5"
                    value={day.inherit || day.is_day_off ? "" : day.break_start || ""}
                    disabled={day.inherit || day.is_day_off}
                    onChange={(event) => updateBarberDay(index, { break_start: event.target.value })}
                    aria-label={ar ? "بداية الاستراحة" : "Break start"}
                    placeholder={ar ? "استراحة" : "Break"}
                  />
                  <input
                    type="time"
                    className="input !py-1.5"
                    value={day.inherit || day.is_day_off ? "" : day.break_end || ""}
                    disabled={day.inherit || day.is_day_off}
                    onChange={(event) => updateBarberDay(index, { break_end: event.target.value })}
                    aria-label={ar ? "نهاية الاستراحة" : "Break end"}
                  />
                </div>
              ))}
              <div className="flex justify-end pt-2">
                <button type="button" className="btn btn-primary btn-sm" onClick={saveBarberSchedule} disabled={savingBatch}>
                  {savingBatch ? "…" : ar ? "حفظ جدول الحلّاق" : "Save barber schedule"}
                </button>
              </div>
            </div>
          )}
        </section>
      </div>

      <Modal open={periodModal} title={editingPeriod ? (ar ? "تعديل فترة" : "Edit period") : ar ? "فترة جديدة" : "New period"} onClose={() => setPeriodModal(false)} footer={
        <>
          <button type="button" className="btn btn-ghost btn-sm" onClick={() => setPeriodModal(false)}>{ar ? "إلغاء" : "Cancel"}</button>
          <button type="button" className="btn btn-primary btn-sm" onClick={savePeriod} disabled={periodSaving}>{periodSaving ? "…" : ar ? "حفظ" : "Save"}</button>
        </>
      }>
        <div className="grid gap-4 sm:grid-cols-2">
          <Field label={ar ? "الاسم (عربي)" : "Name (Arabic)"} error={periodErrors.name_ar}>
            <input className="input" value={periodForm.name_ar} onChange={(event) => setPeriodForm({ ...periodForm, name_ar: event.target.value })} />
          </Field>
          <Field label={ar ? "الاسم (إنجليزي)" : "Name (English)"} error={periodErrors.name_en}>
            <input className="input" dir="ltr" value={periodForm.name_en} onChange={(event) => setPeriodForm({ ...periodForm, name_en: event.target.value })} />
          </Field>
          {!editingPeriod?.is_default ? (
            <>
              <Field label={ar ? "المعرّف (slug)" : "Slug"} error={periodErrors.slug} className="sm:col-span-2">
                <input className="input font-mono" dir="ltr" value={periodForm.slug} onChange={(event) => setPeriodForm({ ...periodForm, slug: event.target.value })} placeholder="ramadan-1449" />
              </Field>
              <Field label={ar ? "من تاريخ" : "Starts on"} error={periodErrors.starts_on}>
                <input className="input" type="date" value={periodForm.starts_on} onChange={(event) => setPeriodForm({ ...periodForm, starts_on: event.target.value })} />
              </Field>
              <Field label={ar ? "إلى تاريخ" : "Ends on"} error={periodErrors.ends_on}>
                <input className="input" type="date" value={periodForm.ends_on} onChange={(event) => setPeriodForm({ ...periodForm, ends_on: event.target.value })} />
              </Field>
            </>
          ) : (
            <p className="sm:col-span-2 rounded-lg bg-gold-soft/30 px-3 py-2 text-[0.68rem] text-olive-900">
              {ar
                ? "الفترة الافتراضية: يمكن تعديل الاسم والأولوية فقط."
                : "Default period: only name and priority can change."}
            </p>
          )}
          <Field label={ar ? "الأولوية" : "Priority"} error={periodErrors.priority}>
            <input className="input" type="number" min="0" dir="ltr" value={periodForm.priority} onChange={(event) => setPeriodForm({ ...periodForm, priority: event.target.value })} />
          </Field>
          {!editingPeriod?.is_default ? (
            <div className="flex items-end pb-1">
              <Toggle checked={periodForm.is_active} onChange={(value) => setPeriodForm({ ...periodForm, is_active: value })} label={ar ? "فترة مفعّلة" : "Period active"} />
            </div>
          ) : null}
        </div>
      </Modal>
    </div>
  );
}
