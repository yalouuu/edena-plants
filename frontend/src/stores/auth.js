import { defineStore } from "pinia";
import { computed, ref } from "vue";
import { request } from "@/api/client";

// The token is in an HttpOnly cookie, so JavaScript cannot tell whether it exists.
// This flag only avoids a useless request for visitors who never logged in. It grants nothing.
const SESSION_HINT = "edena-session";

/**
 * Account of the current visitor. The API checks every permission again:
 * the getters below only decide what the interface shows.
 */
export const useAuthStore = defineStore("auth", () => {
  const user = ref(null);
  let restoration;

  const isAuthenticated = computed(() => user.value !== null);
  const isAdmin = computed(() => user.value?.roles.includes("ROLE_ADMIN") ?? false);

  /**
   * Loads the account once per visit. Concurrent calls share the same request.
   *
   * A refusal of the API (401) closes the session in main.js. Any other failure, such as a lost
   * network, proves nothing about the session: it is checked again at the next navigation.
   */
  function restore() {
    restoration ??= localStorage.getItem(SESSION_HINT)
      ? loadUser().catch(() => {
          restoration = undefined;
        })
      : Promise.resolve();
    return restoration;
  }

  async function loadUser() {
    user.value = await request("GET", "/me");
    localStorage.setItem(SESSION_HINT, "1");
  }

  async function login(credentials) {
    await request("POST", "/login", credentials);
    await loadUser();
  }

  /** Creates the account, then logs in so the visitor does not type everything twice. */
  async function register(account) {
    await request("POST", "/register", account);
    await login({ email: account.email, password: account.password });
  }

  async function logout() {
    await request("POST", "/logout");
    clear();
  }

  function clear() {
    user.value = null;
    localStorage.removeItem(SESSION_HINT);
  }

  return { user, isAuthenticated, isAdmin, restore, login, register, logout, clear };
});
