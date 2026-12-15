<script setup>
import { reactive, ref, useTemplateRef } from "vue";
import { request } from "@/api/client";
import AdminTable from "@/components/admin/AdminTable.vue";
import TextArea from "@/components/form/TextArea.vue";
import TextField from "@/components/form/TextField.vue";
import ActionMessage from "@/components/ui/ActionMessage.vue";
import ConfirmDialog from "@/components/ui/ConfirmDialog.vue";
import RequestState from "@/components/ui/RequestState.vue";
import { useAction } from "@/composables/useAction";
import { useRequest } from "@/composables/useRequest";
import { CARE_TIP_ICONS } from "@/utils/careTipIcons";

const COLUMNS = ["Position", "Titre", "Icône", "Actions"];

const { data: tips, error, isLoading, load } = useRequest(() => request("GET", "/care_tips"));
load();

const form = reactive({ id: null, title: "", content: "", icon: "leaf", position: "" });
const formDialog = useTemplateRef("formDialog");
const saving = useAction(async () => {
  const { id, ...values } = form;
  await request(id ? "PUT" : "POST", id ? `/admin/care_tips/${id}` : "/admin/care_tips", {
    ...values,
    position: Number.parseInt(values.position, 10) || 0,
  });
  formDialog.value.close();
  await load();
});

function edit(tip) {
  saving.reset();
  Object.assign(form, {
    id: tip?.id ?? null,
    title: tip?.title ?? "",
    content: tip?.content ?? "",
    icon: tip?.icon ?? "leaf",
    // A new tip goes to the end of the list.
    position: String(tip?.position ?? Math.max(0, ...tips.value.map((item) => item.position)) + 1),
  });
  formDialog.value.open();
}

const deleted = ref(null);
const deletionDialog = useTemplateRef("deletionDialog");
const deletion = useAction(async () => {
  await request("DELETE", `/admin/care_tips/${deleted.value.id}`);
  deletionDialog.value.close();
  await load();
});

function askDeletion(tip) {
  deletion.reset();
  deleted.value = tip;
  deletionDialog.value.open();
}
</script>

<template>
  <RequestState :is-loading="isLoading" :error="error" @retry="load">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
      <h1 class="text-2xl">Conseils d’entretien</h1>
      <button type="button" class="btn-brand" @click="edit(null)">Ajouter un conseil</button>
    </div>
    <AdminTable caption="Liste des conseils" :columns="COLUMNS">
      <tr v-for="tip in tips" :key="tip.id">
        <td>{{ tip.position }}</td>
        <td class="font-medium">{{ tip.title }}</td>
        <td>{{ CARE_TIP_ICONS[tip.icon]?.label }}</td>
        <td>
          <div class="flex flex-wrap gap-3">
            <button
              type="button"
              class="btn-plain"
              :aria-label="`Modifier ${tip.title}`"
              @click="edit(tip)"
            >
              Modifier
            </button>
            <button
              type="button"
              class="btn-plain"
              :aria-label="`Supprimer ${tip.title}`"
              @click="askDeletion(tip)"
            >
              Supprimer
            </button>
          </div>
        </td>
      </tr>
    </AdminTable>
  </RequestState>

  <ConfirmDialog
    ref="formDialog"
    :title="form.id ? 'Modifier le conseil' : 'Nouveau conseil'"
    confirm-label="Enregistrer"
    is-safe
    :is-pending="saving.isPending"
    @confirm="saving.run()"
  >
    <TextField
      id="tip-title"
      v-model="form.title"
      label="Titre"
      maxlength="80"
      required
      :error="saving.fieldErrors.title"
    />
    <TextArea
      id="tip-content"
      v-model="form.content"
      label="Texte"
      rows="4"
      maxlength="2000"
      required
      :error="saving.fieldErrors.content"
    />
    <div class="grid gap-5 sm:grid-cols-2">
      <label class="flex flex-col gap-2 text-sm text-forest">
        Icône
        <select v-model="form.icon" class="field text-ink">
          <option v-for="(icon, code) in CARE_TIP_ICONS" :key="code" :value="code">
            {{ icon.label }}
          </option>
        </select>
      </label>
      <TextField
        id="tip-position"
        v-model="form.position"
        label="Position"
        inputmode="numeric"
        :error="saving.fieldErrors.position"
      />
    </div>
    <ActionMessage :error="saving.error" />
  </ConfirmDialog>

  <ConfirmDialog
    ref="deletionDialog"
    title="Supprimer ce conseil ?"
    :is-pending="deletion.isPending"
    @confirm="deletion.run()"
  >
    <p>{{ deleted?.title }}</p>
    <ActionMessage :error="deletion.error" />
  </ConfirmDialog>
</template>
