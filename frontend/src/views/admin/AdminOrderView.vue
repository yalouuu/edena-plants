<script setup>
import { computed, ref, useTemplateRef, watch } from "vue";
import { RouterLink } from "vue-router";
import { request } from "@/api/client";
import OrderDetails from "@/components/orders/OrderDetails.vue";
import OrderProgress from "@/components/orders/OrderProgress.vue";
import ActionMessage from "@/components/ui/ActionMessage.vue";
import ConfirmDialog from "@/components/ui/ConfirmDialog.vue";
import RequestState from "@/components/ui/RequestState.vue";
import { useAction } from "@/composables/useAction";
import { useRequest } from "@/composables/useRequest";
import { formatDate } from "@/utils/format";
import { CLOSED_STATUSES, ORDER_STATUSES } from "@/utils/orderStatuses";

const props = defineProps({ reference: { type: String, required: true } });
const path = computed(() => `/admin/orders/${encodeURIComponent(props.reference)}`);

const status = ref("");
const { data: order, error, isLoading, load } = useRequest(async () => {
  const loaded = await request("GET", path.value);
  status.value = loaded.status.code;
  return loaded;
});
watch(path, load, { immediate: true });

const isClosed = computed(() => CLOSED_STATUSES.includes(order.value?.status.code));

const cancelDialog = useTemplateRef("cancelDialog");
const saving = useAction(async () => {
  order.value = await request("PUT", `${path.value}/status`, { status: status.value });
  cancelDialog.value.close();
});

/** A cancellation cannot be undone, so it asks for a confirmation. */
function submit() {
  if (status.value === "cancelled") cancelDialog.value.open();
  else saving.run();
}
</script>

<template>
  <p class="mb-4">
    <RouterLink :to="{ name: 'admin-orders' }" class="font-medium text-forest underline">
      Toutes les commandes
    </RouterLink>
  </p>
  <h1 class="mb-6 text-2xl">Commande {{ reference }}</h1>

  <RequestState :is-loading="isLoading || (!order && !error)" :error="error" @retry="load">
    <div class="grid items-start gap-6 lg:grid-cols-[2fr_1fr]">
      <div class="flex flex-col gap-6 rounded-lg bg-cream p-6 shadow-sm">
        <p>Passée le {{ formatDate(order.createdAt) }}</p>
        <OrderProgress :status="order.status" />
        <OrderDetails :order="order" />
      </div>

      <div class="flex flex-col gap-6">
        <form
          class="flex flex-col gap-4 rounded-lg bg-cream p-6 shadow-sm"
          novalidate
          @submit.prevent="submit"
        >
          <h2 class="text-lg">Suivi</h2>
          <p v-if="isClosed">Cette commande est terminée : son statut ne peut plus changer.</p>
          <template v-else>
            <label class="flex flex-col gap-2 text-sm text-forest">
              Statut
              <select v-model="status" class="field text-ink">
                <option v-for="(label, code) in ORDER_STATUSES" :key="code" :value="code">
                  {{ label }}
                </option>
              </select>
            </label>
            <button
              type="submit"
              class="btn-brand"
              :disabled="saving.isPending || status === order.status.code"
            >
              Mettre à jour
            </button>
          </template>
          <ActionMessage
            :error="saving.error"
            :success="saving.isDone ? 'Le statut est à jour.' : ''"
          />
        </form>

        <div class="flex flex-col gap-2 rounded-lg bg-cream p-6 shadow-sm">
          <h2 class="text-lg">Client</h2>
          <p>{{ order.user.firstName }} {{ order.user.lastName }}</p>
          <a :href="`mailto:${order.user.email}`" class="wrap-anywhere text-forest underline">
            {{ order.user.email }}
          </a>
        </div>
      </div>
    </div>
  </RequestState>

  <ConfirmDialog
    ref="cancelDialog"
    title="Annuler cette commande ?"
    confirm-label="Annuler la commande"
    dismiss-label="Retour"
    :is-pending="saving.isPending"
    @confirm="saving.run()"
  >
    <p>Les plantes seront remises en vente. Cette action est définitive.</p>
    <ActionMessage :error="saving.error" />
  </ConfirmDialog>
</template>
