<script setup>
/**
 * Back office layout. The API checks the administrator role again for each request.
 */
import { RouterLink, RouterView, useRoute } from "vue-router";

const route = useRoute();

const sections = [
  { name: "admin-plants", label: "Plantes", details: ["admin-plant"] },
  { name: "admin-orders", label: "Commandes", details: ["admin-order"] },
  { name: "admin-conversations", label: "Messages", details: ["admin-conversation"] },
  { name: "admin-users", label: "Clients" },
  { name: "admin-care-tips", label: "Conseils" },
];

/** A section stays highlighted on its detail pages. */
const isActive = ({ name, details = [] }) => [name, ...details].includes(route.name);
</script>

<template>
  <div class="mx-auto flex max-w-7xl flex-col gap-8 px-5 py-8">
    <nav aria-label="Administration" class="rounded-lg bg-forest p-2">
      <ul class="flex flex-wrap gap-1">
        <li v-for="section in sections" :key="section.name">
          <RouterLink
            :to="{ name: section.name }"
            class="block rounded-lg px-5 py-3 text-cream hover:bg-moss"
            :class="{ 'bg-moss font-semibold underline underline-offset-4': isActive(section) }"
            :aria-current="isActive(section) ? 'page' : undefined"
          >
            {{ section.label }}
          </RouterLink>
        </li>
      </ul>
    </nav>
    <section class="min-w-0">
      <RouterView />
    </section>
  </div>
</template>
