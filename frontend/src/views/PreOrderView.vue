<script setup>
import PlantCatalogue from "@/components/plants/PlantCatalogue.vue";
import PageTitle from "@/components/ui/PageTitle.vue";
</script>

<template>
  <section class="mx-auto flex max-w-6xl flex-col gap-8 px-5 py-10 text-forest">
    <PageTitle>Les plantes en précommande</PageTitle>
    <p class="text-ink">
      Ces plantes terminent leur croissance. Réservez la vôtre dès maintenant : elle vous sera
      envoyée dès qu’elle sera prête à voyager.
    </p>
    <div class="text-ink">
      <PlantCatalogue status="pre_order" />
    </div>
  </section>
</template>
