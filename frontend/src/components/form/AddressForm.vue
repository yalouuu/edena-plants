<script setup>
/**
 * Address fields, shared by the account and the checkout.
 */
import { reactive, useId } from "vue";
import ActionMessage from "@/components/ui/ActionMessage.vue";
import { COUNTRIES } from "@/utils/countries";
import TextField from "./TextField.vue";

const props = defineProps({
  address: { type: Object, default: null },
  isPending: { type: Boolean, default: false },
  error: { type: Object, default: null },
});
const emit = defineEmits(["submit", "cancel"]);

const id = useId();
// A copy: the list must not change before the API accepts the address.
const form = reactive({
  street: props.address?.street ?? "",
  postalCode: props.address?.postalCode ?? "",
  city: props.address?.city ?? "",
  country: props.address?.country ?? "FR",
});
</script>

<template>
  <form class="flex flex-col gap-5" novalidate @submit.prevent="emit('submit', { ...form })">
    <TextField
      :id="`${id}-street`"
      v-model="form.street"
      label="Adresse"
      autocomplete="street-address"
      maxlength="100"
      required
      :error="error?.fields?.street"
    />
    <div class="grid gap-5 sm:grid-cols-2">
      <TextField
        :id="`${id}-postal-code`"
        v-model="form.postalCode"
        label="Code postal"
        autocomplete="postal-code"
        inputmode="numeric"
        maxlength="5"
        required
        :error="error?.fields?.postalCode"
      />
      <TextField
        :id="`${id}-city`"
        v-model="form.city"
        label="Ville"
        autocomplete="address-level2"
        maxlength="50"
        required
        :error="error?.fields?.city"
      />
    </div>
    <label class="flex flex-col gap-2 text-sm text-forest">
      Pays
      <select v-model="form.country" class="field text-base text-ink" autocomplete="country">
        <option v-for="(name, code) in COUNTRIES" :key="code" :value="code">{{ name }}</option>
      </select>
    </label>
    <ActionMessage :error="error" />
    <div class="flex flex-wrap gap-3">
      <button type="submit" class="btn-brand" :disabled="isPending">Enregistrer l’adresse</button>
      <button type="button" class="btn-plain" @click="emit('cancel')">Annuler</button>
    </div>
  </form>
</template>
