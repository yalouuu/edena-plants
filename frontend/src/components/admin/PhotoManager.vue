<script setup>
/**
 * Photos of a plant: adds and removes them one by one.
 */
import { ref, useTemplateRef } from "vue";
import { ApiError, request } from "@/api/client";
import TextField from "@/components/form/TextField.vue";
import ActionMessage from "@/components/ui/ActionMessage.vue";
import ConfirmDialog from "@/components/ui/ConfirmDialog.vue";
import { useAction } from "@/composables/useAction";

const MAX_SIZE = 8 * 1024 * 1024;
const TYPES = ["image/jpeg", "image/png", "image/webp"];

const plant = defineModel({ type: Object, required: true });

const fileInput = useTemplateRef("fileInput");
const altText = ref("");
const upload = useAction(async () => {
  const file = fileInput.value.files[0];
  checkFile(file);

  const form = new FormData();
  form.append("file", file);
  form.append("altText", altText.value);
  plant.value = await request("POST", `/admin/plants/${plant.value.id}/photos`, form);
  altText.value = "";
  fileInput.value.value = "";
});

/** Faster feedback than a refused upload. The API checks the content itself. */
function checkFile(file) {
  if (!file) throw new ApiError(422, "Choisissez une photo.");
  if (!TYPES.includes(file.type)) {
    throw new ApiError(422, "Formats acceptés : JPEG, PNG et WebP.");
  }
  if (file.size > MAX_SIZE) throw new ApiError(422, "La photo dépasse 8 Mo.");
}

const deletionDialog = useTemplateRef("deletionDialog");
const deletedPhoto = ref(null);
const deletion = useAction(async () => {
  await request("DELETE", `/admin/photos/${deletedPhoto.value.id}`);
  plant.value = {
    ...plant.value,
    photos: plant.value.photos.filter(({ id }) => id !== deletedPhoto.value.id),
  };
  deletionDialog.value.close();
});

function askDeletion(photo) {
  deletion.reset();
  deletedPhoto.value = photo;
  deletionDialog.value.open();
}
</script>

<template>
  <div class="flex flex-col gap-5 rounded-lg bg-cream p-6 shadow-sm">
    <h2 class="text-lg">Photos</h2>
    <p v-if="plant.photos.length === 0">Cette plante n’a pas encore de photo.</p>
    <ul class="grid grid-cols-2 gap-4 sm:grid-cols-3">
      <li v-for="photo in plant.photos" :key="photo.id" class="flex flex-col gap-2">
        <img :src="photo.path" :alt="photo.altText" class="aspect-square rounded-lg object-cover" />
        <button
          type="button"
          class="btn-plain"
          :aria-label="`Supprimer la photo : ${photo.altText}`"
          @click="askDeletion(photo)"
        >
          Supprimer
        </button>
      </li>
    </ul>

    <form
      v-if="plant.photos.length < 6"
      class="flex flex-col gap-4 border-t border-ink/20 pt-5"
      novalidate
      @submit.prevent="upload.run()"
    >
      <label class="flex flex-col gap-2 text-sm text-forest">
        Nouvelle photo (JPEG, PNG ou WebP, 8 Mo maximum)
        <input ref="fileInput" type="file" :accept="TYPES.join()" class="field py-3 text-ink" />
      </label>
      <TextField
        id="photo-alt"
        v-model="altText"
        label="Description pour les personnes malvoyantes"
        maxlength="150"
        required
        :error="upload.fieldErrors.altText"
      />
      <p v-if="upload.fieldErrors.file" class="text-sm font-medium text-danger">
        {{ upload.fieldErrors.file }}
      </p>
      <ActionMessage :error="upload.error" :success="upload.isDone ? 'Photo ajoutée.' : ''" />
      <button type="submit" class="btn-brand self-start" :disabled="upload.isPending">
        {{ upload.isPending ? "Envoi en cours..." : "Ajouter la photo" }}
      </button>
    </form>
  </div>

  <ConfirmDialog
    ref="deletionDialog"
    title="Supprimer cette photo ?"
    :is-pending="deletion.isPending"
    @confirm="deletion.run()"
  >
    <p>{{ deletedPhoto?.altText }}</p>
    <ActionMessage :error="deletion.error" />
  </ConfirmDialog>
</template>
