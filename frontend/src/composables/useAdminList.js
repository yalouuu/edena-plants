import { computed, reactive, ref, watch } from "vue";
import { requestPage } from "@/api/client";
import { useRequest } from "./useRequest";

/**
 * Filterable and paginated list of the back office.
 *
 * @param {string} path API path
 * @param {Record<string, string>} initialFilters
 */
export function useAdminList(path, initialFilters = {}) {
  const filters = reactive({ ...initialFilters });
  const page = ref(1);
  const { data, error, isLoading, load } = useRequest(() =>
    requestPage(path, { ...filters, page: page.value }),
  );

  // A new filter starts again at the first page.
  watch(filters, () => (page.value === 1 ? load() : (page.value = 1)));
  watch(page, load);
  load();

  return {
    filters,
    page,
    items: computed(() => data.value?.items ?? []),
    total: computed(() => data.value?.total ?? 0),
    error,
    isLoading,
    load,
  };
}
