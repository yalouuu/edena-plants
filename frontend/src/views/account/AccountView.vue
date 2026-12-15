<script setup>
/**
 * Customer account home.
 */
import { useRouter } from "vue-router";
import { useAuthStore } from "@/stores/auth";

const auth = useAuthStore();
const router = useRouter();

async function logout() {
  await auth.logout();
  await router.push({ name: "home" });
}
</script>

<template>
  <section class="mx-auto max-w-5xl px-5 py-16">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <h1 class="text-2xl">Bonjour {{ auth.user?.firstName }}</h1>
      <button type="button" class="btn-brand" @click="logout">Se déconnecter</button>
    </div>
  </section>
</template>
