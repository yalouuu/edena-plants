<script setup>
import { computed, ref } from "vue";
import { RouterLink } from "vue-router";
import { requestPage } from "@/api/client";
import RequestState from "@/components/ui/RequestState.vue";
import { useRequest } from "@/composables/useRequest";
import { formatDate, formatPrice } from "@/utils/format";

const PAGE_SIZE = 12;

const page = ref(1);
const { data, error, isLoading, load } = useRequest(() =>
  requestPage("/me/orders", { page: page.value }),
);
load();

const pageCount = computed(() => Math.ceil((data.value?.total ?? 0) / PAGE_SIZE));

function open(number) {
  page.value = number;
  load();
}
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

    <nav v-if="pageCount > 1" aria-label="Pagination" class="mt-8 flex items-center gap-4">
      <button type="button" class="btn-plain" :disabled="page === 1" @click="open(page - 1)">
        Précédent
      </button>
      <span>Page {{ page }} sur {{ pageCount }}</span>
      <button type="button" class="btn-plain" :disabled="page >= pageCount" @click="open(page + 1)">
        Suivant
      </button>
    </nav>
  </RequestState>
</template>
