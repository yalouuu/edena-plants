<script setup>
import { ref, watch } from "vue";
import { RouterLink } from "vue-router";
import { requestPage } from "@/api/client";
import PaginationNav from "@/components/ui/PaginationNav.vue";
import RequestState from "@/components/ui/RequestState.vue";
import { useRequest } from "@/composables/useRequest";
import { formatDate, formatPrice } from "@/utils/format";

const page = ref(1);
const { data, error, isLoading, load } = useRequest(() =>
  requestPage("/me/orders", { page: page.value }),
);
watch(page, load, { immediate: true });
</script>

<template>
  <h1 class="mb-6 text-2xl">Mes commandes</h1>

  <RequestState :is-loading="isLoading" :error="error" @retry="load">
    <div v-if="!data?.total" class="flex flex-col items-start gap-5">
      <p>Vous n’avez pas encore passé de commande.</p>
      <RouterLink :to="{ name: 'shop' }" class="btn-brand">Découvrir les plantes</RouterLink>
    </div>

    <ul class="flex flex-col gap-4">
      <li
        v-for="order in data?.items"
        :key="order.reference"
        class="relative flex flex-wrap items-center justify-between gap-4 rounded-lg bg-cream p-6 shadow-sm focus-within:shadow-lg hover:shadow-lg"
      >
        <div class="flex flex-col gap-1">
          <h2 class="font-sans text-lg font-medium">
            <RouterLink
              :to="{ name: 'account-order', params: { reference: order.reference } }"
              class="after:absolute after:inset-0"
            >
              Commande {{ order.reference }}
            </RouterLink>
          </h2>
          <p class="text-sm">{{ formatDate(order.createdAt) }}</p>
        </div>
        <p class="font-medium">{{ order.status.label }}</p>
        <p class="text-lg font-semibold text-forest">{{ formatPrice(order.total) }}</p>
      </li>
    </ul>

    <PaginationNav v-model:page="page" :total="data?.total" />
  </RequestState>
</template>
