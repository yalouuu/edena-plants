<script setup>
import { RouterLink } from "vue-router";
</script>

<template>
  <section class="mx-auto flex max-w-xl flex-col items-center gap-6 px-5 py-24 text-center">
    <h1 class="text-3xl">Page introuvable</h1>
    <p>Cette page n’existe pas ou a été déplacée.</p>
    <RouterLink :to="{ name: 'home' }" class="btn-brand">Retour à l’accueil</RouterLink>
  </section>
</template>
