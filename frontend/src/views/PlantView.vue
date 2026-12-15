<script setup>
/**
 * Plant page: photos, description, price and stock.
 */
import { computed, watch } from "vue";
import { RouterLink } from "vue-router";
import { request } from "@/api/client";
import AddToCart from "@/components/cart/AddToCart.vue";
import PlantGallery from "@/components/plants/PlantGallery.vue";
import PageTitle from "@/components/ui/PageTitle.vue";
import RequestState from "@/components/ui/RequestState.vue";
import { useRequest } from "@/composables/useRequest";
import { formatPrice } from "@/utils/format";
import NotFoundView from "./NotFoundView.vue";

const props = defineProps({ id: { type: String, required: true } });

const { data: plant, error, isLoading, load } = useRequest(() => request("GET", `/plants/${props.id}`));

const stockLabel = computed(() => {
  const { stock, status } = plant.value;
  if (stock === 0) return "Épuisée pour le moment";
  if (status.code === "pre_order") return `Précommande, ${stock} places restantes`;
  return stock <= 3 ? `Plus que ${stock} en stock` : "En stock";
});

watch(() => props.id, load, { immediate: true });
watch(plant, (value) => {
  if (value) document.title = `${value.variety.name} | Edena Plants`;
});
</script>

<template>
  <NotFoundView v-if="error?.status === 404" />
  <RequestState v-else :is-loading="isLoading || !plant" :error="error" @retry="load">
    <section class="mx-auto grid max-w-6xl items-start gap-8 px-5 py-10 lg:grid-cols-2">
      <PlantGallery :photos="plant.photos" />

      <div class="flex flex-col items-center gap-6">
        <div class="flex w-full flex-col gap-5 rounded-lg bg-white p-6 shadow-sm">
          <PageTitle class="text-forest">{{ plant.variety.name }}</PageTitle>
          <!-- Vue escapes the text: a description can never inject HTML. -->
          <p class="whitespace-pre-line">{{ plant.variety.description }}</p>

          <dl class="grid grid-cols-2 gap-y-1">
            <dt>Espèce</dt>
            <dd class="text-right">{{ plant.variety.species.name }}</dd>
            <dt>Taille</dt>
            <dd class="text-right">{{ plant.sizeCm }} cm</dd>
            <dt>Disponibilité</dt>
            <dd class="text-right">{{ stockLabel }}</dd>
          </dl>
          <p class="text-center text-2xl font-semibold text-forest">
            {{ formatPrice(plant.price) }}
          </p>
          <AddToCart :plant="plant" />
        </div>

        <RouterLink :to="{ name: 'care-tips' }" class="btn-brand">
          Voir les conseils d’entretien
        </RouterLink>
      </div>
    </section>
  </RequestState>
</template>
