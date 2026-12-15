<script setup>
/**
 * Creates or edits a variety without leaving the plant form.
 */
import { reactive, useTemplateRef } from "vue";
import { request } from "@/api/client";
import TextArea from "@/components/form/TextArea.vue";
import TextField from "@/components/form/TextField.vue";
import ActionMessage from "@/components/ui/ActionMessage.vue";
import ConfirmDialog from "@/components/ui/ConfirmDialog.vue";
import { useAction } from "@/composables/useAction";

defineProps({ speciesNames: { type: Array, required: true } });
const emit = defineEmits(["saved"]);

const dialog = useTemplateRef("dialog");
const form = reactive({ id: null, name: "", species: "", description: "" });

const saving = useAction(async () => {
  const { id, ...values } = form;
  const variety = await request(
    id ? "PUT" : "POST",
    id ? `/admin/varieties/${id}` : "/admin/varieties",
    values,
  );
  dialog.value.close();
  emit("saved", variety);
});

defineExpose({
  /** @param {object} [variety] empty for a new variety */
  open(variety) {
    saving.reset();
    form.id = variety?.id ?? null;
    form.name = variety?.name ?? "";
    form.species = variety?.species.name ?? "";
    form.description = variety?.description ?? "";
    dialog.value.open();
  },
});
</script>

<template>
  <ConfirmDialog
    ref="dialog"
    :title="form.id ? 'Modifier la variété' : 'Nouvelle variété'"
    confirm-label="Enregistrer la variété"
    :is-pending="saving.isPending"
    is-safe
    @confirm="saving.run()"
  >
    <TextField
      id="variety-name"
      v-model="form.name"
      label="Nom de la variété"
      maxlength="80"
      required
      :error="saving.fieldErrors.name"
    />
    <TextField
      id="variety-species"
      v-model="form.species"
      label="Espèce (existante ou nouvelle)"
      list="species-names"
      maxlength="80"
      required
      :error="saving.fieldErrors.species"
    />
    <datalist id="species-names">
      <option v-for="name in speciesNames" :key="name" :value="name"></option>
    </datalist>
    <TextArea
      id="variety-description"
      v-model="form.description"
      label="Description"
      maxlength="5000"
      required
      :error="saving.fieldErrors.description"
    />
    <ActionMessage :error="saving.error" />
  </ConfirmDialog>
</template>
