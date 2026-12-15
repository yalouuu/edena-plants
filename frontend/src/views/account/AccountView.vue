<script setup>
/**
 * Customer account: menu on the left, current section on the right.
 */
import { RouterLink, RouterView, useRoute, useRouter } from "vue-router";
import { useAuthStore } from "@/stores/auth";

const auth = useAuthStore();
const route = useRoute();
const router = useRouter();

const sections = [
  { name: "account-orders", label: "Mes commandes", detail: "account-order" },
  { name: "account-conversations", label: "Mes messages", detail: "account-conversation" },
  { name: "account-profile", label: "Mes informations" },
  { name: "account-addresses", label: "Mes adresses" },
];

/** A section stays highlighted on its detail page. */
const isActive = ({ name, detail }) => [name, detail].includes(route.name);

async function logout() {
  await auth.logout();
  await router.push({ name: "home" });
}
</script>

<template>
  <div class="mx-auto grid max-w-6xl items-start gap-8 px-5 py-10 lg:grid-cols-[16rem_1fr]">
    <aside class="flex flex-col gap-5 rounded-lg bg-cream p-5 shadow-sm">
      <p class="font-display text-lg text-forest">Bonjour {{ auth.user?.firstName }}</p>
      <nav aria-label="Mon compte">
        <ul class="flex flex-col gap-1">
          <li v-for="section in sections" :key="section.name">
            <RouterLink
              :to="{ name: section.name }"
              class="block rounded-lg px-4 py-3 text-forest hover:bg-mint/20"
              :class="{ 'bg-mint/30 font-semibold': isActive(section) }"
              :aria-current="isActive(section) ? 'page' : undefined"
            >
              {{ section.label }}
            </RouterLink>
          </li>
        </ul>
      </nav>
      <button type="button" class="btn-plain" @click="logout">Se déconnecter</button>
    </aside>

    <section class="min-w-0">
      <RouterView />
    </section>
  </div>
</template>
