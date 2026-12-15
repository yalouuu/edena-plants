import { defineConfig, globalIgnores } from "eslint/config";
import globals from "globals";
import js from "@eslint/js";
import pluginVue from "eslint-plugin-vue";
import pluginOxlint from "eslint-plugin-oxlint";

export default defineConfig([
  {
    name: "app/files-to-lint",
    files: ["**/*.{vue,js,mjs,jsx}"],
  },

  globalIgnores(["**/dist/**", "**/coverage/**"]),

  {
    name: "app/browser",
    files: ["src/**/*.{vue,js}"],
    languageOptions: { globals: { ...globals.browser } },
  },

  {
    // Configuration files run in Node.js, not in the browser.
    name: "app/node-config",
    files: ["*.config.js"],
    languageOptions: { globals: { ...globals.node } },
  },

  {
    name: "app/cypress",
    files: ["cypress/**/*.js"],
    languageOptions: {
      globals: { ...globals.mocha, cy: "readonly", Cypress: "readonly", expect: "readonly" },
    },
  },

  js.configs.recommended,
  ...pluginVue.configs["flat/essential"],

  ...pluginOxlint.buildFromOxlintConfigFile(".oxlintrc.json"),
]);
