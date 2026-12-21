import { cache } from "react";
import { apiGet } from "./api";

/**
 * Request-scoped memoization for site settings/navigation.
 * Both the layout and metadata need them; this fetches once per request.
 */
export const getSite = cache((locale) => apiGet("/site", { locale }));
