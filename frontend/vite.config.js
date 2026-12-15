import { fileURLToPath, URL } from "node:url";

import tailwindcss from "@tailwindcss/vite";
import vue from "@vitejs/plugin-vue";
import { defineConfig } from "vite";
import vueDevTools from "vite-plugin-vue-devtools";

// The API and the uploaded photos share the origin of the website, as in production.
// The session cookie therefore stays "SameSite" and no CORS rule is needed.
const proxy = Object.fromEntries(
  ["/api", "/uploads"].map((path) => [
    path,
    { target: process.env.API_URL ?? "http://localhost:8001", changeOrigin: false },
  ]),
);

export default defineConfig({
  plugins: [vue(), vueDevTools(), tailwindcss()],
  resolve: {
    alias: {
      "@": fileURLToPath(new URL("./src", import.meta.url)),
    },
  },
  server: { proxy },
  preview: { proxy },
});
