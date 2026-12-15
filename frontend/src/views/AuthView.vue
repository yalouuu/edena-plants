<script setup>
/**
 * Login and registration page. Both forms keep their values when switching tabs.
 */
import { ref } from "vue";
import LoginForm from "@/components/auth/LoginForm.vue";
import RegisterForm from "@/components/auth/RegisterForm.vue";

const tabs = [
  { id: "login", label: "Connexion", form: LoginForm, pendingMessage: "Connexion en cours..." },
  {
    id: "register",
    label: "Inscription",
    form: RegisterForm,
    pendingMessage: "Inscription en cours...",
  },
];

const activeTab = ref(tabs[0]);
const message = ref("");

/** A message only concerns the form it comes from. */
function selectTab(tab) {
  activeTab.value = tab;
  message.value = "";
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
            tab === activeTab
              ? 'border-b-4 border-forest font-semibold text-forest'
              : 'text-ink/75 hover:text-ink'
          "
          :aria-pressed="tab === activeTab"
          @click="selectTab(tab)"
        >
          {{ tab.label }}
        </button>
      </div>

      <KeepAlive>
        <component :is="activeTab.form" @submit="message = activeTab.pendingMessage" />
      </KeepAlive>

      <p role="status" class="mt-4 text-center text-forest">{{ message }}</p>
    </div>
  </section>
</template>
