import "./assets/main.css";

import { createPinia } from "pinia";
import { createApp } from "vue";
import { setSessionExpiredHandler } from "./api/client";
import App from "./App.vue";
import router from "./router";
import { useAuthStore } from "./stores/auth";

const app = createApp(App).use(createPinia());
const auth = useAuthStore();

// The session can end at any time: expired token or banned account.
setSessionExpiredHandler(() => {
  auth.clear();
  if (router.currentRoute.value.meta.requiresAuth) {
    router.push({ name: "auth", query: { redirect: router.currentRoute.value.fullPath } });
  }
});

app.use(router).mount("#app");
