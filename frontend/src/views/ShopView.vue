<script setup>
import PlantCatalogue from "@/components/plants/PlantCatalogue.vue";
import PageTitle from "@/components/ui/PageTitle.vue";
</script>

<template>
  <section class="mx-auto flex max-w-6xl flex-col gap-8 px-5 py-10 text-forest">
    <PageTitle>Les plantes disponibles</PageTitle>
    <p class="text-ink">
      La culture in vitro est une méthode moderne de multiplication des plantes, à partir de petits
      morceaux de tissus cultivés en laboratoire, dans un environnement stérile. Chez Edena Plants,
      je réalise chaque étape moi-même : la culture en laboratoire, puis l’acclimatation des jeunes
      plants, pour vous proposer des plantes de qualité, prêtes à s’épanouir chez vous.
    </p>
    <div class="text-ink">
      <PlantCatalogue status="available" />
    </div>
  </section>
</template>
