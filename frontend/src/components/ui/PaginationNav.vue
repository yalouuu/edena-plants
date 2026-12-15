<script setup>
import { computed } from "vue";

const props = defineProps({
  total: { type: Number, default: 0 },
  // Same value as the API (pagination_items_per_page).
  pageSize: { type: Number, default: 12 },
});
const page = defineModel("page", { type: Number, required: true });

const pageCount = computed(() => Math.ceil(props.total / props.pageSize));
</script>

<template>
  <nav
    v-if="pageCount > 1"
    aria-label="Pagination"
    class="mt-10 flex items-center justify-center gap-4"
  >
    <button type="button" class="btn-brand" :disabled="page === 1" @click="page -= 1">
      Précédent
    </button>
    <span>Page {{ page }} sur {{ pageCount }}</span>
    <button type="button" class="btn-brand" :disabled="page >= pageCount" @click="page += 1">
      Suivant
    </button>
  </nav>
</template>
