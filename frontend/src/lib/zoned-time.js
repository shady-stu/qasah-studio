const HEBRON_PARTS = new Intl.DateTimeFormat("en-CA", {
  timeZone: "Asia/Hebron",
  year: "numeric",
  month: "2-digit",
  day: "2-digit",
  hour: "2-digit",
  minute: "2-digit",
  second: "2-digit",
  hourCycle: "h23",
});

function timeZoneOffset(timestamp) {
  const values = {};
  for (const part of HEBRON_PARTS.formatToParts(new Date(timestamp))) {
    if (part.type !== "literal") values[part.type] = Number(part.value);
  }
  const representedAsUtc = Date.UTC(
    values.year,
    values.month - 1,
    values.day,
    values.hour,
    values.minute,
    values.second
  );
  return representedAsUtc - timestamp;
}

/**
 * Convert a datetime-local value in Asia/Hebron to an ISO UTC timestamp.
 * Unlike new Date(value), the result does not depend on the browser timezone.
 */
export function hebronLocalToIso(value) {
  const match = String(value || "").match(
    /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})(?::(\d{2}))?$/
  );
  if (!match) return "";

  const [, year, month, day, hour, minute, second = "00"] = match;
  const numbers = [year, month, day, hour, minute, second].map(Number);
  const [y, m, d, h, min, s] = numbers;
  const localAsUtc = Date.UTC(y, m - 1, d, h, min, s);
  const calendarCheck = new Date(localAsUtc);
  if (
    calendarCheck.getUTCFullYear() !== y ||
    calendarCheck.getUTCMonth() !== m - 1 ||
    calendarCheck.getUTCDate() !== d ||
    calendarCheck.getUTCHours() !== h ||
    calendarCheck.getUTCMinutes() !== min ||
    calendarCheck.getUTCSeconds() !== s
  ) {
    return "";
  }

  // Recalculate once at the adjusted instant to handle DST transitions.
  let utc = localAsUtc - timeZoneOffset(localAsUtc);
  utc = localAsUtc - timeZoneOffset(utc);
  return new Date(utc).toISOString();
}
