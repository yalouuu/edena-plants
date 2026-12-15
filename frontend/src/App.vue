<script setup>
import { RouterView } from "vue-router";
import SiteFooter from "@/components/SiteFooter.vue";
import SiteHeader from "@/components/SiteHeader.vue";
</script>

<template>
  <div class="flex min-h-screen flex-col">
    <!-- Lets keyboard users jump over the navigation -->
    <a
      href="#main-content"
      class="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:m-3 focus:rounded-lg focus:bg-cream focus:p-3"
    >
      Aller au contenu principal
    </a>

    <SiteHeader />

    <!-- As high as the screen, so the footer does not jump when the content arrives -->
    <main id="main-content" tabindex="-1" class="min-h-screen grow outline-none">
      <RouterView />
    </main>

    <SiteFooter />
  </div>
</template>
