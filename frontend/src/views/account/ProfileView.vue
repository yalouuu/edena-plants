<script setup>
import { computed, reactive, ref, useTemplateRef } from "vue";
import { useRouter } from "vue-router";
import { request } from "@/api/client";
import PasswordField from "@/components/form/PasswordField.vue";
import TextField from "@/components/form/TextField.vue";
import ActionMessage from "@/components/ui/ActionMessage.vue";
import ConfirmDialog from "@/components/ui/ConfirmDialog.vue";
import { useAction } from "@/composables/useAction";
import { useAuthStore } from "@/stores/auth";
import { PASSWORD_RULES } from "@/utils/validation";

const auth = useAuthStore();
const router = useRouter();

const profile = reactive({ firstName: auth.user.firstName, lastName: auth.user.lastName });
const profileAction = useAction(async () => {
  auth.user = await request("PATCH", "/me", profile);
});

const currentPassword = ref("");
const newPassword = ref("");
const isNewPasswordStrong = computed(() =>
  PASSWORD_RULES.every((rule) => rule.test(newPassword.value)),
);
const passwordAction = useAction(async () => {
  await request("POST", "/me/password", {
    currentPassword: currentPassword.value,
    newPassword: newPassword.value,
  });
  currentPassword.value = "";
  newPassword.value = "";
});

const deletionDialog = useTemplateRef("deletionDialog");
const deletionPassword = ref("");
const deletionAction = useAction(async () => {
  await request("POST", "/me/deletion", { password: deletionPassword.value });
  // The account is gone, but the browser still holds its cookie.
  await auth.logout();
  await router.push({ name: "home" });
});
</script>

<template>
  <h1 class="mb-6 text-2xl">Mes informations</h1>

  <div class="flex flex-col gap-6">
    <form
      class="flex flex-col gap-5 rounded-lg bg-cream p-6 shadow-sm"
      novalidate
      @submit.prevent="profileAction.run()"
    >
      <h2 class="text-lg">Identité</h2>
      <div class="grid gap-5 sm:grid-cols-2">
        <TextField
          id="profile-first-name"
          v-model="profile.firstName"
          label="Prénom"
          autocomplete="given-name"
          maxlength="50"
          required
          :error="profileAction.fieldErrors.firstName"
        />
        <TextField
          id="profile-last-name"
          v-model="profile.lastName"
          label="Nom"
          autocomplete="family-name"
          maxlength="50"
          required
          :error="profileAction.fieldErrors.lastName"
        />
      </div>
      <p class="text-sm">Adresse mail : {{ auth.user?.email }}</p>
      <ActionMessage
        :error="profileAction.error"
        :success="profileAction.isDone ? 'Vos informations sont à jour.' : ''"
      />
      <button
        type="submit"
        class="btn-brand self-start"
        :disabled="profileAction.isPending || !profile.firstName || !profile.lastName"
      >
        Enregistrer
      </button>
    </form>

    <form
      class="flex flex-col gap-5 rounded-lg bg-cream p-6 shadow-sm"
      novalidate
      @submit.prevent="passwordAction.run()"
    >
      <h2 class="text-lg">Mot de passe</h2>
      <PasswordField
        id="current-password"
        v-model="currentPassword"
        label="Mot de passe actuel"
        autocomplete="current-password"
        :error="passwordAction.fieldErrors.currentPassword"
      />
      <PasswordField
        id="new-password"
        v-model="newPassword"
        label="Nouveau mot de passe"
        autocomplete="new-password"
        described-by="new-password-rules"
        :error="passwordAction.fieldErrors.newPassword"
      />
      <p id="new-password-rules" class="text-sm">
        12 caractères minimum, avec un chiffre, une majuscule et un caractère spécial.
      </p>
      <ActionMessage
        :error="passwordAction.error"
        :success="passwordAction.isDone ? 'Votre mot de passe a été modifié.' : ''"
      />
      <button
        type="submit"
        class="btn-brand self-start"
        :disabled="passwordAction.isPending || !currentPassword || !isNewPasswordStrong"
      >
        Modifier le mot de passe
      </button>
    </form>

    <div v-if="!auth.isAdmin" class="flex flex-col gap-4 rounded-lg bg-cream p-6 shadow-sm">
      <h2 class="text-lg">Supprimer mon compte</h2>
      <p>
        Vos informations, vos adresses et vos messages seront effacés définitivement. Vos commandes
        passées sont conservées sans votre nom.
      </p>
      <button type="button" class="btn-danger self-start" @click="deletionDialog.open()">
        Supprimer mon compte
      </button>
    </div>
  </div>

  <ConfirmDialog
    ref="deletionDialog"
    title="Supprimer votre compte ?"
    confirm-label="Supprimer définitivement"
    :is-pending="deletionAction.isPending || !deletionPassword"
    @confirm="deletionAction.run()"
  >
    <p>Cette action est irréversible. Saisissez votre mot de passe pour confirmer.</p>
    <PasswordField
      id="deletion-password"
      v-model="deletionPassword"
      autocomplete="current-password"
      :error="deletionAction.fieldErrors.password"
    />
    <ActionMessage :error="deletionAction.error" />
  </ConfirmDialog>
</template>
