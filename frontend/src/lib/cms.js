import { cache } from "react";
import { apiGet } from "./api";

/** Request-scoped CMS read shared by page metadata and rendering. */
export const getCmsPage = cache((slug, locale) =>
  apiGet(`/pages/${encodeURIComponent(slug)}`, { locale })
);
