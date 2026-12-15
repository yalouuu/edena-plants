<script setup>
/**
 * Plants, amounts and delivery address of an order. Shared with the back office.
 */
import { COUNTRIES } from "@/utils/countries";
import { formatPrice, plantLabel } from "@/utils/format";

defineProps({ order: { type: Object, required: true } });
</script>

<template>
  <ul class="flex flex-col divide-y divide-ink/20">
    <li
      v-for="item in order.items"
      :key="item.plant.id"
      class="flex flex-wrap justify-between gap-3 py-3"
    >
      <span>{{ item.quantity }} x {{ plantLabel(item.plant) }}</span>
      <span>{{ formatPrice(item.unitPrice * item.quantity) }}</span>
    </li>
  </ul>
  <dl class="grid grid-cols-2 gap-y-2 border-t border-ink/30 pt-3">
    <dt>Livraison</dt>
    <dd class="text-right">
      {{ Number(order.shippingCost) === 0 ? "Offerte" : formatPrice(order.shippingCost) }}
    </dd>
    <dt class="text-lg font-medium">Total</dt>
    <dd class="text-right text-lg font-semibold text-forest">{{ formatPrice(order.total) }}</dd>
  </dl>
  <address class="not-italic">
    <span class="font-medium">{{ order.shippingName }}</span
    ><br />
    {{ order.shippingStreet }}<br />
    {{ order.shippingPostalCode }} {{ order.shippingCity }}<br />
    {{ COUNTRIES[order.shippingCountry] }}
  </address>
</template>
