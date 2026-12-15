<script setup>
/**
 * Filterable plant list, shared by the shop and the pre-order pages.
 * Filters live in the address: a filtered list can be shared, and the back button works.
 */
import { computed, onMounted, ref, watch } from "vue";
import { useRoute, useRouter } from "vue-router";
import { Search } from "@lucide/vue";
import { request, requestPage } from "@/api/client";
import RequestState from "@/components/ui/RequestState.vue";
import { useRequest } from "@/composables/useRequest";
import PlantCard from "./PlantCard.vue";

const props = defineProps({ status: { type: String, required: true } });

const PAGE_SIZE = 12;
const SORTS = {
  newest: { label: "Nouveautés", query: { "order[createdAt]": "desc" } },
  cheapest: { label: "Prix croissant", query: { "order[price]": "asc" } },
  dearest: { label: "Prix décroissant", query: { "order[price]": "desc" } },
  name: { label: "Nom (A à Z)", query: { "order[name]": "asc" } },
};

const route = useRoute();
const router = useRouter();

const species = ref([]);
const varieties = ref([]);
const search = ref(route.query.search ?? "");

const page = computed(() => Math.max(1, Number.parseInt(route.query.page, 10) || 1));
const sort = computed(() => (route.query.sort in SORTS ? route.query.sort : "newest"));
const varietyOptions = computed(() =>
  varieties.value.filter(
    (variety) => !route.query.species || String(variety.species.id) === route.query.species,
  ),
);

const { data, error, isLoading, load } = useRequest(() =>
  requestPage("/plants", {
    status: props.status,
    species: route.query.species,
    variety: route.query.variety,
    search: route.query.search,
    page: page.value,
    ...SORTS[sort.value].query,
  }),
);
const pageCount = computed(() => Math.ceil((data.value?.total ?? 0) / PAGE_SIZE));

/** Changing a filter always goes back to the first page. */
function applyFilters(changes) {
  const query = { ...route.query, page: undefined, ...changes };
  router.push({ query: Object.fromEntries(Object.entries(query).filter(([, value]) => value)) });
}

onMounted(async () => {
  // The list stays usable without the options, so a failure here is not shown.
  [species.value, varieties.value] = await Promise.all(
    ["/species", "/varieties"].map((path) => request("GET", path).catch(() => [])),
  );
});
watch(
  () => route.query,
  (query) => {
    search.value = query.search ?? "";
    load();
  },
  { immediate: true },
);
</script>

<template>
  <form
    role="search"
    aria-label="Filtrer les plantes"
    class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4"
    @submit.prevent="applyFilters({ search: search.trim() })"
  >
    <label class="flex flex-col gap-1 text-sm">
      Espèce
      <select
        class="field"
        :value="route.query.species ?? ''"
        @change="applyFilters({ species: $event.target.value, variety: undefined })"
      >
        <option value="">Toutes les espèces</option>
        <option v-for="item in species" :key="item.id" :value="item.id">{{ item.name }}</option>
      </select>
    </label>

    <label class="flex flex-col gap-1 text-sm">
      Variété
      <select
        class="field"
        :value="route.query.variety ?? ''"
        @change="applyFilters({ variety: $event.target.value })"
      >
        <option value="">Toutes les variétés</option>
        <option v-for="item in varietyOptions" :key="item.id" :value="item.id">
          {{ item.name }}
        </option>
      </select>
    </label>

    <label class="flex flex-col gap-1 text-sm">
      Tri
      <select class="field" :value="sort" @change="applyFilters({ sort: $event.target.value })">
        <option v-for="(option, key) in SORTS" :key="key" :value="key">{{ option.label }}</option>
      </select>
    </label>

    <div class="flex flex-col gap-1 text-sm">
      <label for="plant-search">Recherche</label>
      <div class="relative">
        <input
          id="plant-search"
          v-model="search"
          type="search"
          maxlength="80"
          placeholder="Rechercher"
          class="field pr-12"
        />
        <button
          type="submit"
          aria-label="Lancer la recherche"
          class="absolute top-1/2 right-1 -translate-y-1/2 cursor-pointer rounded-lg p-2.5 text-forest hover:bg-mint/30"
        >
          <Search class="size-5" aria-hidden="true" />
        </button>
      </div>
    </div>
  </form>

  <RequestState :is-loading="isLoading" :error="error" @retry="load">
    <p role="status" class="my-6 text-sm">
      {{
        data?.total
          ? `${data.total} ${data.total > 1 ? "plantes trouvées" : "plante trouvée"}`
          : "Aucune plante ne correspond à votre recherche."
      }}
    </p>

    <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
      <li v-for="(plant, index) in data?.items" :key="plant.id" class="flex *:grow">
        <PlantCard :plant="plant" :is-priority="index < 3" />
      </li>
    </ul>

    <nav
      v-if="pageCount > 1"
      aria-label="Pagination"
      class="mt-10 flex items-center justify-center gap-4"
    >
      <button
        type="button"
        class="btn-brand"
        :disabled="page === 1"
        @click="applyFilters({ page: page - 1 })"
      >
        Précédent
      </button>
      <span>Page {{ page }} sur {{ pageCount }}</span>
      <button
        type="button"
        class="btn-brand"
        :disabled="page >= pageCount"
        @click="applyFilters({ page: page + 1 })"
      >
        Suivant
      </button>
    </nav>
  </RequestState>
</template>
