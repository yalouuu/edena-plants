<script setup>
import { RouterLink } from "vue-router";
import { requestPage } from "@/api/client";
import PersonCard from "@/components/home/PersonCard.vue";
import PlantCard from "@/components/plants/PlantCard.vue";
import PageTitle from "@/components/ui/PageTitle.vue";
import RequestState from "@/components/ui/RequestState.vue";
import { useRequest } from "@/composables/useRequest";

const { data, error, isLoading, load } = useRequest(() =>
  requestPage("/plants", { status: "available", "order[createdAt]": "desc", itemsPerPage: 3 }),
);
load();
</script>

<template>
  <!-- Plain colour: the contrast of a text cannot be guaranteed over a gradient or a photo. -->
  <section class="bg-sage">
    <div
      class="mx-auto flex max-w-5xl flex-col items-center justify-between gap-8 px-5 py-10 text-center lg:flex-row lg:text-left"
    >
      <div class="flex flex-col items-center gap-6 lg:items-start">
        <h1 class="max-w-md text-4xl leading-tight sm:text-5xl">Votre collection commence ici</h1>
        <RouterLink :to="{ name: 'shop' }" class="btn-brand">Voir les disponibilités</RouterLink>
      </div>
      <img
        src="/logo-edena-plants.webp"
        alt=""
        width="320"
        height="320"
        fetchpriority="high"
        class="size-64 lg:size-80"
      />
    </div>
  </section>

  <section class="bg-white px-5 py-14 text-forest" aria-labelledby="about-title">
    <PageTitle id="about-title" tag="h2">Qui sommes-nous ?</PageTitle>
    <div class="mx-auto mt-10 grid max-w-3xl gap-8 text-ink sm:grid-cols-2">
      <PersonCard
        photo="/founder.webp"
        alt="Yaëlle, souriante, devant une grande plante tropicale"
        role="Fondatrice"
        name="Yaëlle"
      >
        <p>
          Je suis la personne derrière les colis soigneusement emballés, les photos sous la
          meilleure lumière et les réponses à vos messages à 23 h.
        </p>
        <p>
          Je sélectionne chaque plante avec soin, je connais leur caractère, leurs caprices, et je
          m’assure qu’elles arrivent chez vous dans le meilleur état possible. Ici, pas de vente à
          la chaîne : chaque commande est préparée avec attention.
        </p>
      </PersonCard>
      <PersonCard
        photo="/mascot.webp"
        alt="Pépère, un caméléon panthère turquoise, sur sa branche"
        role="Associé & mascotte"
        name="Pépère"
      >
        <p>
          Caméléon panthère, roi du perchoir et expert en curiosité et exploration. Il supervise les
          opérations depuis son poste stratégique, installé sous sa lampe chauffante avec l’air de
          quelqu’un de très occupé.
        </p>
        <p>
          Il figure fièrement sur le logo d’Edena Plants et, franchement, c’est amplement mérité.
        </p>
      </PersonCard>
    </div>
  </section>

  <section class="mx-auto max-w-6xl px-5 py-14" aria-labelledby="favourites-title">
    <PageTitle id="favourites-title" tag="h2" class="text-forest">Vos coups de cœur</PageTitle>
    <RequestState :is-loading="isLoading" :error="error" @retry="load">
      <ul class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        <li v-for="plant in data?.items" :key="plant.id" class="flex *:grow">
          <PlantCard :plant="plant" heading-tag="h3" />
        </li>
      </ul>
    </RequestState>
  </section>
</template>
