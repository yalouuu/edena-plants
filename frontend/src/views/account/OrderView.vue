<script setup>
import { watch } from "vue";
import { RouterLink, useRoute } from "vue-router";
import { request } from "@/api/client";
import OrderDetails from "@/components/orders/OrderDetails.vue";
import OrderProgress from "@/components/orders/OrderProgress.vue";
import RequestState from "@/components/ui/RequestState.vue";
import { useRequest } from "@/composables/useRequest";
import { formatDate } from "@/utils/format";

const props = defineProps({ reference: { type: String, required: true } });
const route = useRoute();

const { data: order, error, isLoading, load } = useRequest(() =>
  request("GET", `/me/orders/${encodeURIComponent(props.reference)}`),
);
watch(() => props.reference, load, { immediate: true });
</script>

<template>
  <h1 class="mb-6 text-2xl">Commande {{ reference }}</h1>

  <p v-if="'nouvelle' in route.query" role="status" class="mb-6 rounded-lg bg-mint/40 p-5">
    Merci, votre commande est enregistrée ! Le paiement en ligne n’est pas encore ouvert : nous vous
    contactons par mail pour le règlement.
  </p>

  <RequestState :is-loading="isLoading || (!order && !error)" :error="error" @retry="load">
    <div class="flex flex-col gap-6 rounded-lg bg-cream p-6 shadow-sm">
      <p>Passée le {{ formatDate(order.createdAt) }}</p>
      <OrderProgress :status="order.status" />
      <OrderDetails :order="order" />
    </div>
  </RequestState>

  <p class="mt-6">
    <RouterLink :to="{ name: 'account-orders' }" class="font-medium text-forest underline">
      Toutes mes commandes
    </RouterLink>
  </p>
</template>
