<script setup>
import { computed, ref } from "vue";
import { isValidEmail } from "@/utils/validation";
import PasswordField from "@/components/form/PasswordField.vue";

const props = defineProps({
  isPending: { type: Boolean, default: false },
});
const emit = defineEmits(["submit"]);

const email = ref("");
const password = ref("");

const isEmailValid = computed(() => isValidEmail(email.value));
const canSubmit = computed(
  () => isEmailValid.value && password.value !== "" && !props.isPending,
);

/** Sends the credentials to the parent view, only once the form is complete. */
function submit() {
  if (canSubmit.value) {
    emit("submit", { email: email.value, password: password.value });
  }
}
</script>

<template>
  <form class="flex flex-col gap-5" novalidate @submit.prevent="submit">
    <div class="flex flex-col gap-2">
      <label for="login-email" class="text-sm text-forest">Email</label>
      <input
        id="login-email"
        v-model.trim="email"
        type="email"
        autocomplete="email"
        placeholder="exemple@mail.fr"
        required
        class="field"
      />
      <p v-if="isEmailValid" class="text-sm text-forest">Adresse mail valide</p>
    </div>

    <PasswordField
      id="login-password"
      v-model="password"
      autocomplete="current-password"
      placeholder="Votre mot de passe"
    />

    <button type="submit" class="btn-brand self-center" :disabled="!canSubmit">Se connecter</button>
  </form>
</template>
