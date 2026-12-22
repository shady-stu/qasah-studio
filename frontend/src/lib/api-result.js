import { notFound } from "next/navigation";

/**
 * Return successful API data, preserve a genuine 404, and route every upstream
 * failure to the error boundary instead of misreporting it as missing content.
 */
export function requireApiData(result, resource = "content") {
  if (result?.ok && result.data != null) return result.data;
  if (result?.status === 404) notFound();
  throw new Error(`Unable to load ${resource}.`);
}
