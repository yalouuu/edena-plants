import { defineConfig } from "cypress";

// End-to-end test configuration. Run "npm run test:e2e" to build and test.
export default defineConfig({
  e2e: {
    baseUrl: "http://localhost:5173",
    supportFile: false,
    // Retries only hide flakiness locally, so they are limited to CI runs.
    retries: { runMode: process.env.CI ? 1 : 0, openMode: 0 },
  },
});
