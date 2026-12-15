<script setup>
import { RouterLink } from "vue-router";
import { formatPrice } from "@/utils/format";
import PlantPicture from "./PlantPicture.vue";

defineProps({
  plant: { type: Object, required: true },
  headingTag: { type: String, default: "h2" },
  isPriority: { type: Boolean, default: false },
});
</script>

<template>
  <article
    class="relative flex flex-col overflow-hidden rounded-lg bg-cream shadow-sm transition-shadow focus-within:shadow-lg hover:shadow-lg"
  >
    <!-- Without overflow-hidden, a tall photo would stretch the frame. -->
    <div class="aspect-[8/5] overflow-hidden">
      <PlantPicture :photo="plant.photos[0]" :is-priority="isPriority" />
    </div>
    <div class="flex grow flex-col gap-1 p-4">
      <p class="font-display text-forest">{{ plant.variety.species.name }}</p>
      <component :is="headingTag" class="font-sans text-lg font-medium text-ink">
        <!-- The link covers the whole card, so there is a single tab stop per plant. -->
        <RouterLink
          :to="{ name: 'plant', params: { id: plant.id } }"
          class="after:absolute after:inset-0"
        >
          {{ plant.variety.name }}
        </RouterLink>
      </component>
      <p class="text-sm">{{ plant.summary }}</p>
      <p class="mt-auto flex items-baseline justify-between pt-3">
        <span class="text-lg font-semibold text-forest">{{ formatPrice(plant.price) }}</span>
        <span class="text-sm">
          {{ plant.stock > 0 ? `${plant.sizeCm} cm` : "Épuisée" }}
        </span>
      </p>
    </div>
  </article>
</template>
