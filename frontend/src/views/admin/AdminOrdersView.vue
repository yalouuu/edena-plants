<script setup>
import { RouterLink } from "vue-router";
import AdminTable from "@/components/admin/AdminTable.vue";
import SearchForm from "@/components/admin/SearchForm.vue";
import PaginationNav from "@/components/ui/PaginationNav.vue";
import RequestState from "@/components/ui/RequestState.vue";
import { useAdminList } from "@/composables/useAdminList";
import { formatDate, formatPrice } from "@/utils/format";
import { ORDER_STATUSES } from "@/utils/orderStatuses";

const { filters, page, items, total, error, isLoading, load } = useAdminList("/admin/orders", {
  status: "",
  search: "",
});

const COLUMNS = ["Référence", "Date", "Client", "Total", "Statut"];
</script>

<template>
  <h1 class="mb-6 text-2xl">Commandes</h1>

  <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:max-w-2xl">
    <label class="flex flex-col gap-1 text-sm">
      Statut
      <select v-model="filters.status" class="field">
        <option value="">Tous les statuts</option>
        <option v-for="(label, code) in ORDER_STATUSES" :key="code" :value="code">
          {{ label }}
        </option>
      </select>
    </label>
    <SearchForm v-model="filters.search" label="Rechercher une référence" />
  </div>

  <RequestState :is-loading="isLoading" :error="error" @retry="load">
    <p v-if="total === 0">Aucune commande trouvée.</p>
    <AdminTable v-else caption="Liste des commandes" :columns="COLUMNS">
      <tr v-for="order in items" :key="order.reference">
        <td>
          <RouterLink
            :to="{ name: 'admin-order', params: { reference: order.reference } }"
            class="font-medium whitespace-nowrap text-forest underline underline-offset-4"
          >
            {{ order.reference }}
          </RouterLink>
        </td>
        <td>{{ formatDate(order.createdAt) }}</td>
        <td>{{ order.shippingName }}</td>
        <td>{{ formatPrice(order.total) }}</td>
        <td>{{ order.status.label }}</td>
      </tr>
    </AdminTable>
    <PaginationNav v-model:page="page" :total="total" />
  </RequestState>
</template>
