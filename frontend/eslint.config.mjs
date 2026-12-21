import { defineConfig, globalIgnores } from "eslint/config";
import nextVitals from "eslint-config-next/core-web-vitals";

const eslintConfig = defineConfig([
  ...nextVitals,
  {
    rules: {
      // Admin screens fetch data on mount and hydrate state from the API.
      // The React Compiler heuristic for synchronous setState in effects is
      // advisory here; these effects run once per request/filter change.
      "react-hooks/set-state-in-effect": "off",
      // Media lives on the Laravel storage origin; plain <img> keeps the app
      // free of an image-optimizer round trip and remotePatterns coupling.
      "@next/next/no-img-element": "off",
    },
  },
  // Override default ignores of eslint-config-next.
  globalIgnores([
    // Default ignores of eslint-config-next:
    ".next/**",
    "out/**",
    "build/**",
    "next-env.d.ts",
    // Test artifacts and generated documentation output:
    "playwright-report/**",
    "test-results/**",
    "coverage/**",
    "scripts/**",
  ]),
]);

export default eslintConfig;
