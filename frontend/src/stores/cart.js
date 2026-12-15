import { defineStore } from "pinia";
import { computed, ref, watch } from "vue";

const STORAGE_KEY = "edena-cart";

/** Reads the saved cart. Anything unexpected is ignored: the visitor can edit this value. */
function readSavedCart() {
  try {
    const saved = JSON.parse(localStorage.getItem(STORAGE_KEY)) ?? {};
    return Object.fromEntries(
      Object.entries(saved).filter(
        ([id, quantity]) => /^\d+$/.test(id) && Number.isInteger(quantity) && quantity > 0,
      ),
    );
  } catch {
    return {};
  }
}

/**
 * Cart kept in the browser, so it also works without an account.
 *
 * It only stores plant numbers and quantities. Prices and stock always come from the API,
 * otherwise a visitor could change them or order at an outdated price.
 */
export const useCartStore = defineStore("cart", () => {
  /** @type {import("vue").Ref<Record<string, number>>} quantity of each plant */
  const quantities = ref(readSavedCart());

  const plantIds = computed(() => Object.keys(quantities.value));
  const count = computed(() =>
    Object.values(quantities.value).reduce((sum, quantity) => sum + quantity, 0),
  );

  const quantityOf = (plant) => quantities.value[plant.id] ?? 0;

  /** Sets a quantity between 1 and the stock. A plant out of stock leaves the cart. */
  function setQuantity(plant, quantity) {
    const allowed = Math.min(quantity, plant.stock);
    if (allowed < 1) {
      remove(plant.id);
    } else {
      quantities.value = { ...quantities.value, [plant.id]: allowed };
    }
  }

  function add(plant, quantity = 1) {
    setQuantity(plant, quantityOf(plant) + quantity);
  }

  function remove(plantId) {
    quantities.value = Object.fromEntries(
      Object.entries(quantities.value).filter(([id]) => id !== String(plantId)),
    );
  }

  function clear() {
    quantities.value = {};
  }

  watch(quantities, (value) => localStorage.setItem(STORAGE_KEY, JSON.stringify(value)));
  // Keeps two open tabs identical.
  window.addEventListener("storage", (event) => {
    if (event.key === STORAGE_KEY) quantities.value = readSavedCart();
  });

  return { quantities, plantIds, count, quantityOf, setQuantity, add, remove, clear };
});
