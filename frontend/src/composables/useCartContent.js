import { computed, ref } from "vue";
import { requestPage } from "@/api/client";
import { useCartStore } from "@/stores/cart";
import { estimateShipping } from "@/utils/shipping";
import { useRequest } from "./useRequest";

/**
 * Completes the cart with the current plants of the API, and computes the amounts.
 * Shared by the cart and the checkout pages.
 */
export function useCartContent() {
  const cart = useCartStore();
  const hasChanged = ref(false);

  const { data, error, isLoading, load } = useRequest(async () => {
    if (cart.plantIds.length === 0) return [];

    const { items } = await requestPage("/plants", { "id[]": cart.plantIds, itemsPerPage: 50 });
    removeUnavailable(items);
    return items;
  });

  /** The stock may have changed since the plants were added. */
  function removeUnavailable(plants) {
    const before = cart.count;
    const found = new Map(plants.map((plant) => [String(plant.id), plant]));
    for (const id of cart.plantIds) {
      const plant = found.get(id);
      if (plant) cart.setQuantity(plant, cart.quantities[id]);
      else cart.remove(id);
    }
    hasChanged.value = cart.count !== before;
  }

  const lines = computed(() =>
    (data.value ?? [])
      .filter((plant) => cart.quantityOf(plant) > 0)
      .map((plant) => ({ plant, quantity: cart.quantityOf(plant) })),
  );

  // In cents, because 0.1 + 0.2 is not exactly 0.3 in JavaScript.
  const productsTotal = computed(
    () =>
      lines.value.reduce(
        (sum, { plant, quantity }) => sum + Math.round(plant.price * 100) * quantity,
        0,
      ) / 100,
  );
  const shipping = computed(() => estimateShipping(productsTotal.value));
  const total = computed(() => productsTotal.value + shipping.value);

  return { lines, productsTotal, shipping, total, hasChanged, error, isLoading, load };
}
