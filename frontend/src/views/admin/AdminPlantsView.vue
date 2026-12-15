<script setup>
import { RouterLink } from "vue-router";
import AdminTable from "@/components/admin/AdminTable.vue";
import SearchForm from "@/components/admin/SearchForm.vue";
import PlantPicture from "@/components/plants/PlantPicture.vue";
import PaginationNav from "@/components/ui/PaginationNav.vue";
import RequestState from "@/components/ui/RequestState.vue";
import { useAdminList } from "@/composables/useAdminList";
import { formatPrice } from "@/utils/format";
import { PLANT_STATUSES } from "@/utils/plantStatuses";

const { filters, page, items, total, error, isLoading, load } = useAdminList("/admin/plants", {
  status: "",
  search: "",
});

const COLUMNS = ["Photo", "Plante", "Taille", "Prix", "Stock", "Statut"];
</script>

<template>
  <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <h1 class="text-2xl">Plantes</h1>
    <RouterLink :to="{ name: 'admin-plant', params: { id: 'nouvelle' } }" class="btn-brand">
      Ajouter une plante
    </RouterLink>
  </div>

  <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:max-w-2xl">
    <label class="flex flex-col gap-1 text-sm">
      Statut
      <select v-model="filters.status" class="field">
        <option value="">Tous les statuts</option>
        <option v-for="(label, code) in PLANT_STATUSES" :key="code" :value="code">
          {{ label }}
        </option>
      </select>
    </label>
    <SearchForm v-model="filters.search" label="Rechercher une variété" />
  </div>

  <RequestState :is-loading="isLoading" :error="error" @retry="load">
    <p v-if="total === 0">Aucune plante trouvée.</p>
    <AdminTable v-else caption="Liste des plantes" :columns="COLUMNS">
      <tr v-for="plant in items" :key="plant.id">
        <td>
          <div class="size-14 overflow-hidden rounded-lg"><PlantPicture :photo="plant.photos[0]" /></div>
        </td>
        <td>
          <RouterLink
            :to="{ name: 'admin-plant', params: { id: plant.id } }"
            class="font-medium text-forest underline underline-offset-4"
          >
            {{ plant.variety.name }}
          </RouterLink>
        </td>
        <td>{{ plant.sizeCm }} cm</td>
        <td>{{ formatPrice(plant.price) }}</td>
        <td :class="{ 'font-semibold text-danger': plant.stock === 0 }">{{ plant.stock }}</td>
        <td>{{ PLANT_STATUSES[plant.status.code] }}</td>
      </tr>
    </AdminTable>
    <PaginationNav v-model:page="page" :total="total" />
  </RequestState>
</template>
