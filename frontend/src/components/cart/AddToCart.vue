<script setup>
/**
 * Button of the plant page. The quantity can never go over the stock.
 */
import { computed, ref, watch } from "vue";
import { RouterLink } from "vue-router";
import { useCartStore } from "@/stores/cart";
import { plantLabel } from "@/utils/format";
import QuantityPicker from "./QuantityPicker.vue";

const props = defineProps({ plant: { type: Object, required: true } });

const cart = useCartStore();
const quantity = ref(1);
const isAdded = ref(false);

const remaining = computed(() => props.plant.stock - cart.quantityOf(props.plant));

function add() {
  cart.add(props.plant, quantity.value);
  quantity.value = 1;
  isAdded.value = true;
}

watch(
  () => props.plant.id,
  () => {
    isAdded.value = false;
    quantity.value = 1;
  },
);
</script>

<template>
  <div class="flex flex-col items-center gap-4">
    <div v-if="remaining > 0" class="flex flex-wrap items-center justify-center gap-4">
      <QuantityPicker v-model="quantity" :label="plantLabel(plant)" :max="remaining" />
      <button type="button" class="btn-brand" @click="add">
        {{ plant.status.code === "pre_order" ? "Précommander" : "Ajouter au panier" }}
      </button>
    </div>
    <p v-else class="text-center font-medium">
      {{
        plant.stock === 0
          ? "Cette plante est épuisée pour le moment."
          : "Tout le stock disponible est déjà dans votre panier."
      }}
    </p>

    <p role="status" class="text-center">
      <template v-if="isAdded">
        Ajouté au panier.
        <RouterLink :to="{ name: 'cart' }" class="font-medium text-forest underline">
          Voir le panier
        </RouterLink>
      </template>
    </p>
  </div>
</template>
