<script setup>
/**
 * Plant form. A new plant is saved first, then its photos can be added on the same page.
 */
import { computed, reactive, ref, useTemplateRef, watch } from "vue";
import { RouterLink, useRouter } from "vue-router";
import { ApiError, request } from "@/api/client";
import PhotoManager from "@/components/admin/PhotoManager.vue";
import VarietyDialog from "@/components/admin/VarietyDialog.vue";
import TextArea from "@/components/form/TextArea.vue";
import TextField from "@/components/form/TextField.vue";
import ActionMessage from "@/components/ui/ActionMessage.vue";
import ConfirmDialog from "@/components/ui/ConfirmDialog.vue";
import RequestState from "@/components/ui/RequestState.vue";
import { useAction } from "@/composables/useAction";
import { useRequest } from "@/composables/useRequest";
import { PLANT_STATUSES } from "@/utils/plantStatuses";

const props = defineProps({ id: { type: String, required: true } });
const router = useRouter();

const isNew = computed(() => props.id === "nouvelle");
const plant = ref(null);
const varieties = ref([]);
const form = reactive({
  varietyId: 0,
  status: "acclimating",
  price: "",
  sizeCm: "",
  stock: "",
  summary: "",
});

const { error, isLoading, load } = useRequest(async () => {
  varieties.value = await request("GET", "/admin/varieties");
  // After a creation the plant is already there: loading it again would hide the message.
  if (isNew.value || String(plant.value?.id) === props.id) return;

  plant.value = await request("GET", `/admin/plants/${props.id}`);
  Object.assign(form, {
    varietyId: plant.value.variety.id,
    status: plant.value.status.code,
    price: plant.value.price,
    sizeCm: String(plant.value.sizeCm),
    stock: String(plant.value.stock),
    summary: plant.value.summary,
  });
});
watch(() => props.id, load, { immediate: true });

const speciesNames = computed(() => [
  ...new Set(varieties.value.map(({ species }) => species.name)),
]);
const selectedVariety = computed(() => varieties.value.find(({ id }) => id === form.varietyId));

/** An empty stock must not silently become 0: the plant would look sold out. */
function toInteger(field) {
  if (!/^\d+$/.test(form[field])) {
    const message = "Saisissez un nombre entier.";
    throw new ApiError(422, "Certaines informations sont incorrectes.", { [field]: message });
  }
  return Number(form[field]);
}

const saving = useAction(async () => {
  const values = {
    ...form,
    // A French keyboard types "39,99".
    price: form.price.replace(",", "."),
    sizeCm: toInteger("sizeCm"),
    stock: toInteger("stock"),
  };
  plant.value = await request(
    isNew.value ? "POST" : "PUT",
    isNew.value ? "/admin/plants" : `/admin/plants/${props.id}`,
    values,
  );
  if (isNew.value) {
    await router.replace({ name: "admin-plant", params: { id: plant.value.id } });
  }
});

const varietyDialog = useTemplateRef("varietyDialog");
async function selectVariety({ id }) {
  varieties.value = await request("GET", "/admin/varieties");
  form.varietyId = id;
}

const deletionDialog = useTemplateRef("deletionDialog");
const deletion = useAction(async () => {
  await request("DELETE", `/admin/plants/${props.id}`);
  await router.push({ name: "admin-plants" });
});
</script>

<template>
  <p class="mb-4">
    <RouterLink :to="{ name: 'admin-plants' }" class="font-medium text-forest underline">
      Toutes les plantes
    </RouterLink>
  </p>
  <h1 class="mb-6 text-2xl">
    {{ plant ? plant.variety.name : isNew ? "Nouvelle plante" : "Plante" }}
  </h1>

  <RequestState :is-loading="isLoading && !varieties.length" :error="error" @retry="load">
    <div class="grid items-start gap-6 lg:grid-cols-2">
      <form
        class="flex flex-col gap-5 rounded-lg bg-cream p-6 shadow-sm"
        novalidate
        @submit.prevent="saving.run()"
      >
        <div class="flex flex-col gap-2">
          <label for="plant-variety" class="text-sm text-forest">Variété</label>
          <select id="plant-variety" v-model="form.varietyId" class="field">
            <option :value="0" disabled>Choisir une variété</option>
            <option v-for="variety in varieties" :key="variety.id" :value="variety.id">
              {{ variety.name }}
            </option>
          </select>
          <p v-if="saving.fieldErrors.varietyId" class="text-sm font-medium text-danger">
            {{ saving.fieldErrors.varietyId }}
          </p>
          <div class="flex flex-wrap gap-3">
            <button type="button" class="btn-plain" @click="varietyDialog.open()">
              Nouvelle variété
            </button>
            <button
              v-if="selectedVariety"
              type="button"
              class="btn-plain"
              @click="varietyDialog.open(selectedVariety)"
            >
              Modifier la variété
            </button>
          </div>
        </div>

        <TextArea
          id="plant-summary"
          v-model="form.summary"
          label="Résumé affiché dans la boutique"
          rows="3"
          maxlength="255"
          required
          :error="saving.fieldErrors.summary"
        />
        <div class="grid gap-5 sm:grid-cols-3">
          <TextField
            id="plant-price"
            v-model="form.price"
            label="Prix (€)"
            inputmode="decimal"
            required
            :error="saving.fieldErrors.price"
          />
          <TextField
            id="plant-size"
            v-model="form.sizeCm"
            label="Taille (cm)"
            inputmode="numeric"
            required
            :error="saving.fieldErrors.sizeCm"
          />
          <TextField
            id="plant-stock"
            v-model="form.stock"
            label="Stock"
            inputmode="numeric"
            required
            :error="saving.fieldErrors.stock"
          />
        </div>
        <label class="flex flex-col gap-2 text-sm text-forest">
          Statut
          <select v-model="form.status" class="field text-ink">
            <option v-for="(label, code) in PLANT_STATUSES" :key="code" :value="code">
              {{ label }}
            </option>
          </select>
        </label>

        <ActionMessage
          :error="saving.error"
          :success="saving.isDone ? 'La plante est enregistrée.' : ''"
        />
        <div class="flex flex-wrap gap-3">
          <button type="submit" class="btn-brand" :disabled="saving.isPending">Enregistrer</button>
          <button v-if="!isNew" type="button" class="btn-danger" @click="deletionDialog.open()">
            Supprimer
          </button>
        </div>
      </form>

      <PhotoManager v-if="plant" v-model="plant" />
      <p v-else class="rounded-lg bg-cream p-6 shadow-sm">
        Enregistrez la plante pour lui ajouter des photos.
      </p>
    </div>
  </RequestState>

  <VarietyDialog ref="varietyDialog" :species-names="speciesNames" @saved="selectVariety" />
  <ConfirmDialog
    ref="deletionDialog"
    title="Supprimer cette plante ?"
    :is-pending="deletion.isPending"
    @confirm="deletion.run()"
  >
    <p>La plante et ses photos seront effacées définitivement.</p>
    <ActionMessage :error="deletion.error" />
  </ConfirmDialog>
</template>
