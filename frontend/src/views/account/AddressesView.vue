<script setup>
import { ref, useTemplateRef } from "vue";
import { request } from "@/api/client";
import AddressForm from "@/components/form/AddressForm.vue";
import ActionMessage from "@/components/ui/ActionMessage.vue";
import ConfirmDialog from "@/components/ui/ConfirmDialog.vue";
import RequestState from "@/components/ui/RequestState.vue";
import { useAction } from "@/composables/useAction";
import { useRequest } from "@/composables/useRequest";
import { COUNTRIES } from "@/utils/countries";

const {
  data: addresses,
  error: loadError,
  isLoading,
  load,
} = useRequest(() => request("GET", "/me/addresses"));
load();

/** Address being edited, "new" for a creation, or null when the form is closed. */
const edited = ref(null);
const saving = useAction(async (values) => {
  const isNew = edited.value === "new";
  await request(
    isNew ? "POST" : "PUT",
    isNew ? "/me/addresses" : `/me/addresses/${edited.value.id}`,
    values,
  );
  edited.value = null;
  await load();
});

function edit(address) {
  saving.reset();
  edited.value = address;
}

const deletionDialog = useTemplateRef("deletionDialog");
const deleted = ref(null);
const deletion = useAction(async () => {
  await request("DELETE", `/me/addresses/${deleted.value.id}`);
  deletionDialog.value.close();
  await load();
});

function askDeletion(address) {
  deletion.reset();
  deleted.value = address;
  deletionDialog.value.open();
}
</script>

<template>
  <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <h1 class="text-2xl">Mes adresses</h1>
    <button v-if="!edited" type="button" class="btn-brand" @click="edit('new')">
      Ajouter une adresse
    </button>
  </div>

  <div v-if="edited" class="mb-6 rounded-lg bg-cream p-6 shadow-sm">
    <h2 class="mb-5 text-lg">
      {{ edited === "new" ? "Nouvelle adresse" : "Modifier l’adresse" }}
    </h2>
    <AddressForm
      :key="edited.id ?? 'new'"
      :address="edited === 'new' ? null : edited"
      :is-pending="saving.isPending"
      :error="saving.error"
      @submit="saving.run"
      @cancel="edited = null"
    />
  </div>

  <RequestState :is-loading="isLoading" :error="loadError" @retry="load">
    <p v-if="!addresses?.length && !edited">Vous n’avez pas encore enregistré d’adresse.</p>
    <ul class="grid gap-4 sm:grid-cols-2">
      <li
        v-for="address in addresses"
        :key="address.id"
        class="flex flex-col gap-4 rounded-lg bg-cream p-6 shadow-sm"
      >
        <address class="not-italic">
          {{ address.street }}<br />
          {{ address.postalCode }} {{ address.city }}<br />
          {{ COUNTRIES[address.country] }}
        </address>
        <div class="flex flex-wrap gap-3">
          <button
            type="button"
            class="btn-plain"
            :aria-label="`Modifier l’adresse ${address.street}`"
            @click="edit(address)"
          >
            Modifier
          </button>
          <button
            type="button"
            class="btn-plain"
            :aria-label="`Supprimer l’adresse ${address.street}`"
            @click="askDeletion(address)"
          >
            Supprimer
          </button>
        </div>
      </li>
    </ul>
  </RequestState>

  <ConfirmDialog
    ref="deletionDialog"
    title="Supprimer cette adresse ?"
    :is-pending="deletion.isPending"
    @confirm="deletion.run()"
  >
    <p v-if="deleted">{{ deleted.street }}, {{ deleted.postalCode }} {{ deleted.city }}</p>
    <ActionMessage :error="deletion.error" />
  </ConfirmDialog>
</template>
