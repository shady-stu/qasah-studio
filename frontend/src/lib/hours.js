function minutesOf(value) {
  if (!value) return null;
  const match = String(value).match(/^(\d{1,2}):(\d{2})/);
  if (!match) return null;
  return Number(match[1]) * 60 + Number(match[2]);
}

function nowMinutesIn(timeZone = "Asia/Hebron") {
  const parts = new Intl.DateTimeFormat("en-GB", {
    timeZone,
    hour: "2-digit",
    minute: "2-digit",
    hour12: false,
  }).formatToParts(new Date());

  const hour = Number(parts.find((part) => part.type === "hour")?.value ?? 0);
  const minute = Number(parts.find((part) => part.type === "minute")?.value ?? 0);
  return hour * 60 + minute;
}

function clock(minutes) {
  const hour = String(Math.floor(minutes / 60)).padStart(2, "0");
  const minute = String(minutes % 60).padStart(2, "0");
  return `${hour}:${minute}`;
}

/**
 * Compute today's open/closed state from the branch weekly hours returned by
 * Laravel (weekly_hours[0] is today in Asia/Hebron).
 */
export function openStatus(weeklyHours, locale = "ar") {
  const today = Array.isArray(weeklyHours) ? weeklyHours[0] : null;
  if (!today) return null;

  if (today.is_closed) {
    return { open: false, label: locale === "ar" ? "مغلق اليوم" : "Closed today" };
  }

  const opens = minutesOf(today.opens_at);
  const closes = minutesOf(today.closes_at);
  if (opens === null || closes === null) return null;

  const now = nowMinutesIn();
  const spans = Boolean(today.spans_next_day) || closes <= opens;
  const isOpen = spans
    ? now >= opens || now < closes
    : now >= opens && now < closes;

  if (isOpen) {
    const until = closes === 0 ? "24:00" : clock(closes);
    return {
      open: true,
      label:
        locale === "ar" ? `مفتوح الآن · حتى ${until}` : `Open now · until ${until}`,
    };
  }

  if (!spans && now < opens) {
    return {
      open: false,
      label: locale === "ar" ? `يفتح ${clock(opens)}` : `Opens ${clock(opens)}`,
    };
  }

  return { open: false, label: locale === "ar" ? "مغلق الآن" : "Closed now" };
}
