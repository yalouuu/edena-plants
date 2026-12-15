<script setup>
/**
 * Login and registration page. Both forms keep their values when switching tabs.
 */
import { computed, ref } from "vue";
import { useRoute, useRouter } from "vue-router";
import LoginForm from "@/components/auth/LoginForm.vue";
import RegisterForm from "@/components/auth/RegisterForm.vue";
import { useAuthStore } from "@/stores/auth";

const auth = useAuthStore();
const route = useRoute();
const router = useRouter();

const tabs = [
  { id: "login", label: "Connexion", form: LoginForm, send: auth.login },
  { id: "register", label: "Inscription", form: RegisterForm, send: auth.register },
];

// Only the identifier is reactive: Vue would wrap a whole tab in a proxy, never equal to the original.
const activeTabId = ref("login");
const activeTab = computed(() => tabs.find((tab) => tab.id === activeTabId.value));
const isPending = ref(false);
const error = ref(null);

/** An error only concerns the form it comes from. */
function selectTab(id) {
  activeTabId.value = id;
  error.value = null;
}

/**
 * Address to open after the login. Only internal paths are accepted, otherwise a forged link
 * could send the visitor to another website.
 */
function destination() {
  const { redirect } = route.query;
  const isInternal = typeof redirect === "string" && /^\/(?![/\\])/.test(redirect);
  return isInternal ? redirect : { name: "account" };
}

async function submit(data) {
  isPending.value = true;
  error.value = null;
  try {
    await activeTab.value.send(data);
    await router.replace(destination());
  } catch (failure) {
    error.value = failure;
  } finally {
    isPending.value = false;
  }
}
</script>

<template>
  <section class="flex justify-center px-5 py-16">
    <div class="w-full max-w-md rounded-lg bg-cream p-8 shadow-md">
      <h1 class="mb-6 text-center text-2xl">Bienvenue chez Edena Plants</h1>

      <div class="mb-6 flex border-b-2 border-sand">
        <button
          v-for="tab in tabs"
          :key="tab.id"
          type="button"
          class="-mb-0.5 flex-1 cursor-pointer py-2"
          :class="
            tab.id === activeTabId
              ? 'border-b-4 border-forest font-semibold text-forest'
              : 'text-ink/75 hover:text-ink'
          "
          :aria-pressed="tab.id === activeTabId"
          @click="selectTab(tab.id)"
        >
          {{ tab.label }}
        </button>
      </div>

      <KeepAlive>
        <component
          :is="activeTab.form"
          :is-pending="isPending"
          :errors="error?.fields"
          @submit="submit"
        />
      </KeepAlive>

      <p role="status" class="mt-4 text-center text-forest">
        {{ isPending ? "Envoi en cours..." : "" }}
      </p>
      <p v-if="error" role="alert" class="mt-2 text-center font-medium text-danger">
        {{ error.message }}
      </p>
    </div>
  </section>
</template>
