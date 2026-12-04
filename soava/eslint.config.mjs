import { defineConfig, globalIgnores } from "eslint/config";
import nextVitals from "eslint-config-next/core-web-vitals";
import nextTs from "eslint-config-next/typescript";

const eslintConfig = defineConfig([
  ...nextVitals,
  ...nextTs,
  // Pagination obligatoire : les listes se lisent via components/portail/store (voir lib/pagination).
  {
    files: ["src/**/*.{ts,tsx}"],
    ignores: ["src/components/portail/store.ts"],
    rules: {
      "no-restricted-imports": [
        "error",
        {
          patterns: [
            {
              group: ["**/colis"],
              importNames: ["COLIS_EXEMPLES", "COMPTES"],
              message: "Lecture directe interdite : utiliser useColisPagines / useActivite / useComptesPagines (components/portail/store).",
            },
          ],
        },
      ],
    },
  },
  // Override default ignores of eslint-config-next.
  globalIgnores([
    // Default ignores of eslint-config-next:
    ".next/**",
    "out/**",
    "build/**",
    "next-env.d.ts",
  ]),
]);

export default eslintConfig;
