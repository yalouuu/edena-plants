<script setup>
import { RouterLink } from "vue-router";
import { Package, Sprout, Trash2, Truck } from "@lucide/vue";
import CartSummary from "@/components/cart/CartSummary.vue";
import QuantityPicker from "@/components/cart/QuantityPicker.vue";
import PlantPicture from "@/components/plants/PlantPicture.vue";
import RequestState from "@/components/ui/RequestState.vue";
import { useCartContent } from "@/composables/useCartContent";
import { useCartStore } from "@/stores/cart";
import { formatPrice, plantLabel } from "@/utils/format";

const cart = useCartStore();
const { lines, productsTotal, shipping, total, hasChanged, error, isLoading, load } =
  useCartContent();
load();

const advantages = [
  { icon: Package, text: "Expédition lundi et mardi uniquement" },
  { icon: Truck, text: "Frais de port offerts dès 100 € d’achat" },
  { icon: Sprout, text: "Une baby plante offerte dès 200 € d’achat" },
];
</script>

<template>
  <section class="mx-auto max-w-6xl px-5 py-10">
    <h1 class="mb-8 text-center text-2xl">Votre panier</h1>

    <RequestState :is-loading="isLoading" :error="error" @retry="load">
      <p v-if="hasChanged" role="status" class="mb-6 rounded-lg bg-mint/40 p-4 text-center">
        Le stock a changé : votre panier a été mis à jour.
      </p>

      <div v-if="lines.length === 0" class="flex flex-col items-center gap-6 py-10">
        <p>Votre panier est vide.</p>
        <RouterLink :to="{ name: 'shop' }" class="btn-brand">Découvrir les plantes</RouterLink>
      </div>

      <div v-else class="grid items-start gap-6 lg:grid-cols-[2fr_1fr]">
        <ul class="flex flex-col gap-4" aria-label="Plantes du panier">
          <li
            v-for="{ plant, quantity } in lines"
            :key="plant.id"
            class="flex items-stretch overflow-hidden rounded-lg bg-cream shadow-sm"
          >
            <div class="w-28 shrink-0 overflow-hidden sm:w-40">
              <PlantPicture :photo="plant.photos[0]" />
            </div>
            <div class="flex grow flex-wrap items-center justify-between gap-4 p-4 sm:px-6">
              <div class="flex flex-col gap-3">
                <RouterLink
                  :to="{ name: 'plant', params: { id: plant.id } }"
                  class="text-lg font-medium hover:underline"
                >
                  {{ plant.variety.name }}
                </RouterLink>
                <p class="text-sm">
                  {{ plant.sizeCm }} cm{{ plant.status.code === "pre_order" ? ", précommande" : "" }}
                </p>
                <QuantityPicker
                  class="self-start"
                  :model-value="quantity"
                  :label="plantLabel(plant)"
                  :max="plant.stock"
                  @update:model-value="cart.setQuantity(plant, $event)"
                />
              </div>
              <div class="flex items-center gap-4">
                <span class="text-lg font-semibold text-forest">
                  {{ formatPrice(plant.price * quantity) }}
                </span>
                <button
                  type="button"
                  class="cursor-pointer rounded-lg p-3 text-forest hover:bg-mint/30"
                  :aria-label="`Supprimer du panier, ${plantLabel(plant)}`"
                  @click="cart.remove(plant.id)"
                >
                  <Trash2 class="size-5" aria-hidden="true" />
                </button>
              </div>
            </div>
          </li>
        </ul>

        <div class="flex flex-col gap-6">
          <CartSummary :products-total="productsTotal" :shipping="shipping" :total="total">
            <RouterLink :to="{ name: 'checkout' }" class="btn-brand">Valider ma commande</RouterLink>
          </CartSummary>
          <ul class="flex flex-col gap-4 rounded-lg bg-cream p-6 shadow-sm">
            <li v-for="{ icon, text } in advantages" :key="text" class="flex items-center gap-4">
              <component :is="icon" class="size-6 shrink-0 text-forest" aria-hidden="true" />
              {{ text }}
            </li>
          </ul>
        </div>
      </div>
    </RequestState>
  </section>
</template>
