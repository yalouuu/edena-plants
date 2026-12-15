<script setup>
import { computed, ref } from "vue";
import { Check, X } from "@lucide/vue";
import { isValidEmail, PASSWORD_RULES } from "@/utils/validation";
import PasswordField from "@/components/form/PasswordField.vue";
import TextField from "@/components/form/TextField.vue";

const props = defineProps({
  isPending: { type: Boolean, default: false },
  // Messages sent by the API, for example when the email is already used.
  errors: { type: Object, default: () => ({}) },
});
const emit = defineEmits(["submit"]);

const firstName = ref("");
const lastName = ref("");
const email = ref("");
const emailConfirmation = ref("");
const password = ref("");

const isEmailValid = computed(() => isValidEmail(email.value));
const emailsMatch = computed(() => email.value === emailConfirmation.value);

// Each rule keeps its own status so the user knows exactly what is missing.
const passwordRules = computed(() =>
  PASSWORD_RULES.map((rule) => ({ ...rule, isMet: rule.test(password.value) })),
);
const metRulesCount = computed(() => passwordRules.value.filter((rule) => rule.isMet).length);

const canSubmit = computed(
  () =>
    firstName.value !== "" &&
    lastName.value !== "" &&
    isEmailValid.value &&
    emailsMatch.value &&
    metRulesCount.value === passwordRules.value.length &&
    !props.isPending,
);

/** Sends the new account to the parent view, only once every rule is met. */
function submit() {
  if (canSubmit.value) {
    emit("submit", {
      firstName: firstName.value,
      lastName: lastName.value,
      email: email.value,
      password: password.value,
    });
  }
}
</script>

<template>
  <form class="flex flex-col gap-5" novalidate @submit.prevent="submit">
    <div class="grid gap-5 sm:grid-cols-2">
      <TextField
        id="register-first-name"
        v-model="firstName"
        label="Prénom"
        autocomplete="given-name"
        maxlength="50"
        required
        :error="errors.firstName"
      />
      <TextField
        id="register-last-name"
        v-model="lastName"
        label="Nom"
        autocomplete="family-name"
        maxlength="50"
        required
        :error="errors.lastName"
      />
    </div>

    <div class="flex flex-col gap-2">
      <label for="register-email" class="text-sm text-forest">Email</label>
      <input
        id="register-email"
        v-model.trim="email"
        type="email"
        autocomplete="email"
        placeholder="exemple@mail.fr"
        required
        class="field"
      />
      <p v-if="errors.email" class="text-sm font-medium text-danger">{{ errors.email }}</p>
      <p v-else-if="isEmailValid" class="text-sm text-forest">Adresse mail valide</p>
    </div>

    <div class="flex flex-col gap-2">
      <label for="register-email-confirmation" class="text-sm text-forest">Confirmer l’email</label>
      <input
        id="register-email-confirmation"
        v-model.trim="emailConfirmation"
        type="email"
        autocomplete="off"
        placeholder="Retapez votre email"
        required
        :aria-invalid="emailConfirmation !== '' && !emailsMatch"
        aria-describedby="register-email-match"
        class="field"
      />
      <p id="register-email-match" aria-live="polite" class="text-sm">
        <template v-if="emailConfirmation !== ''">
          <span v-if="emailsMatch" class="text-forest">Les adresses sont identiques</span>
          <span v-else class="font-medium text-danger">
            Les deux adresses mail ne sont pas identiques
          </span>
        </template>
      </p>
    </div>

    <div class="flex flex-col gap-2">
      <PasswordField
        id="register-password"
        v-model="password"
        autocomplete="new-password"
        placeholder="12 caractères minimum"
        described-by="register-password-rules"
      />
      <p v-if="errors.password" class="text-sm font-medium text-danger">{{ errors.password }}</p>
      <progress
        class="progress w-full text-forest"
        aria-label="Critères de mot de passe validés"
        :value="metRulesCount"
        :max="passwordRules.length"
      ></progress>
      <ul id="register-password-rules" class="text-sm">
        <li
          v-for="rule in passwordRules"
          :key="rule.id"
          class="flex items-center gap-2"
          :class="rule.isMet ? 'font-semibold text-forest' : 'text-ink/75'"
        >
          <component :is="rule.isMet ? Check : X" class="size-4 shrink-0" aria-hidden="true" />
          {{ rule.label }}
          <span class="sr-only">{{ rule.isMet ? "(validé)" : "(manquant)" }}</span>
        </li>
      </ul>
    </div>

    <button type="submit" class="btn-brand self-center" :disabled="!canSubmit">
      Créer mon compte
    </button>
  </form>
</template>
