<script setup>
import { formatPrice } from "@/utils/format";

defineProps({
  productsTotal: { type: Number, required: true },
  shipping: { type: Number, required: true },
  total: { type: Number, required: true },
});
</script>

<template>
  <div class="flex flex-col gap-3 rounded-lg bg-cream p-6 shadow-sm">
    <dl class="grid grid-cols-2 gap-y-2">
      <dt>Produits</dt>
      <dd class="text-right">{{ formatPrice(productsTotal) }}</dd>
      <dt>Livraison estimée</dt>
      <dd class="text-right">{{ shipping === 0 ? "Offerte" : formatPrice(shipping) }}</dd>
      <dt class="border-t border-ink/30 pt-3 text-lg font-medium">Total estimé</dt>
      <dd class="border-t border-ink/30 pt-3 text-right text-lg font-semibold text-forest">
        {{ formatPrice(total) }}
      </dd>
    </dl>
    <slot />
  </div>
</template>
