<script setup>
/**
 * Last step before an order: delivery address and summary.
 */
import { ref } from "vue";
import { RouterLink, useRouter } from "vue-router";
import { request } from "@/api/client";
import CartSummary from "@/components/cart/CartSummary.vue";
import AddressForm from "@/components/form/AddressForm.vue";
import ActionMessage from "@/components/ui/ActionMessage.vue";
import RequestState from "@/components/ui/RequestState.vue";
import { useAction } from "@/composables/useAction";
import { useCartContent } from "@/composables/useCartContent";
import { useRequest } from "@/composables/useRequest";
import { useCartStore } from "@/stores/cart";
import { COUNTRIES } from "@/utils/countries";
import { plantLabel } from "@/utils/format";

const cart = useCartStore();
const router = useRouter();
const content = useCartContent();
const { lines, productsTotal, shipping, total, hasChanged } = content;

const selectedAddressId = ref(null);
const isAddingAddress = ref(false);
const addresses = useRequest(async () => {
  const list = await request("GET", "/me/addresses");
  selectedAddressId.value ??= list[0]?.id ?? null;
  isAddingAddress.value = list.length === 0;
  return list;
});
content.load();
addresses.load();

const addressCreation = useAction(async (values) => {
  const created = await request("POST", "/me/addresses", values);
  selectedAddressId.value = created.id;
  await addresses.load();
});

const ordering = useAction(async () => {
  const order = await request("POST", "/me/orders", {
    addressId: selectedAddressId.value,
    items: lines.value.map(({ plant, quantity }) => ({ plantId: plant.id, quantity })),
  });
  await router.replace({
    name: "account-order",
    params: { reference: order.reference },
    query: { nouvelle: "" },
  });
  cart.clear();
});

async function placeOrder() {
  const isAccepted = await ordering.run();
  // Somebody may have bought the last plant in the meantime: show the current stock.
  if (!isAccepted && ordering.error?.status === 409) await content.load();
}
</script>

<template>
  <section class="mx-auto max-w-6xl px-5 py-10">
    <h1 class="mb-8 text-center text-2xl">Votre commande</h1>

    <RequestState
      :is-loading="content.isLoading.value || addresses.isLoading.value"
      :error="content.error.value ?? addresses.error.value"
      @retry="
        content.load();
        addresses.load();
      "
    >
      <div v-if="lines.length === 0" class="flex flex-col items-center gap-6 py-10">
        <ActionMessage :error="ordering.error" />
        <p>Votre panier est vide.</p>
        <RouterLink :to="{ name: 'shop' }" class="btn-brand">Découvrir les plantes</RouterLink>
      </div>

      <div v-else class="grid items-start gap-6 lg:grid-cols-[2fr_1fr]">
        <div class="rounded-lg bg-cream p-6 shadow-sm">
          <fieldset v-if="!isAddingAddress" class="flex flex-col gap-4">
            <legend class="mb-4 font-display text-lg text-forest">Adresse de livraison</legend>
            <label
              v-for="address in addresses.data.value"
              :key="address.id"
              class="flex cursor-pointer items-center gap-4 rounded-lg border border-ink/40 bg-white p-4 has-checked:border-2 has-checked:border-forest"
            >
              <input
                v-model="selectedAddressId"
                type="radio"
                name="address"
                :value="address.id"
                class="size-5 accent-forest"
              />
              <span>
                {{ address.street }}, {{ address.postalCode }} {{ address.city }},
                {{ COUNTRIES[address.country] }}
              </span>
            </label>
            <button type="button" class="btn-plain self-start" @click="isAddingAddress = true">
              Ajouter une adresse
            </button>
          </fieldset>

          <template v-else>
            <h2 class="mb-4 text-lg">Nouvelle adresse de livraison</h2>
            <AddressForm
              :is-pending="addressCreation.isPending"
              :error="addressCreation.error"
              @submit="addressCreation.run"
              @cancel="isAddingAddress = false"
            />
          </template>
        </div>

        <CartSummary :products-total="productsTotal" :shipping="shipping" :total="total">
          <ul class="border-t border-ink/30 pt-3 text-sm">
            <li v-for="{ plant, quantity } in lines" :key="plant.id">
              {{ quantity }} x {{ plantLabel(plant) }}
            </li>
          </ul>
          <p v-if="hasChanged" role="status" class="rounded-lg bg-mint/40 p-3">
            Le stock a changé : votre panier a été mis à jour.
          </p>
          <p class="text-sm">
            En commandant, vous acceptez nos
            <RouterLink :to="{ name: 'terms' }" class="text-forest underline"
              >conditions générales de vente</RouterLink
            >.
          </p>
          <ActionMessage :error="ordering.error" />
          <button
            type="button"
            class="btn-brand"
            :disabled="ordering.isPending || !selectedAddressId || isAddingAddress"
            @click="placeOrder"
          >
            {{ ordering.isPending ? "Envoi en cours..." : "Commander" }}
          </button>
        </CartSummary>
      </div>
    </RequestState>
  </section>
</template>
