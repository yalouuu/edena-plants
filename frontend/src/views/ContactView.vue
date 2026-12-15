<script setup>
import { reactive, ref } from "vue";
import { RouterLink } from "vue-router";
import { Mail, Phone } from "@lucide/vue";
import { request } from "@/api/client";
import TextArea from "@/components/form/TextArea.vue";
import TextField from "@/components/form/TextField.vue";
import ActionMessage from "@/components/ui/ActionMessage.vue";
import PageTitle from "@/components/ui/PageTitle.vue";
import { useAction } from "@/composables/useAction";
import { useAuthStore } from "@/stores/auth";

const auth = useAuthStore();

// The API uses the account of a customer anyway, whatever the browser sends.
const form = reactive({
  name: auth.user ? `${auth.user.firstName} ${auth.user.lastName}` : "",
  email: auth.user?.email ?? "",
  subject: "",
  message: "",
  website: "",
});
const isSent = ref(false);
const sending = useAction(async () => {
  await request("POST", "/contact", form);
  isSent.value = true;
});
</script>

<template>
  <section class="mx-auto flex max-w-5xl flex-col gap-8 px-5 py-10">
    <PageTitle class="text-forest">Nous contacter</PageTitle>

    <div class="grid items-start gap-6 lg:grid-cols-[2fr_1fr]">
      <div v-if="isSent" role="status" class="flex flex-col gap-4 rounded-lg bg-cream p-6 shadow-sm">
        <p class="text-lg font-medium text-forest">Votre message est bien envoyé.</p>
        <p v-if="auth.isAuthenticated">
          La réponse arrivera dans
          <RouterLink :to="{ name: 'account-conversations' }" class="font-medium underline"
            >vos messages</RouterLink
          >.
        </p>
        <p v-else>Nous vous répondrons à l’adresse {{ form.email }}.</p>
      </div>

      <form
        v-else
        class="flex flex-col gap-5 rounded-lg bg-cream p-6 shadow-sm"
        novalidate
        @submit.prevent="sending.run()"
      >
        <div v-if="!auth.isAuthenticated" class="grid gap-5 sm:grid-cols-2">
          <TextField
            id="contact-name"
            v-model="form.name"
            label="Nom"
            autocomplete="name"
            maxlength="101"
            required
            :error="sending.fieldErrors.name"
          />
          <TextField
            id="contact-email"
            v-model="form.email"
            label="Adresse mail"
            type="email"
            autocomplete="email"
            maxlength="180"
            required
            :error="sending.fieldErrors.email"
          />
        </div>
        <p v-else class="text-sm">Vous écrivez en tant que {{ form.name }} ({{ form.email }}).</p>

        <TextField
          id="contact-subject"
          v-model="form.subject"
          label="Sujet"
          maxlength="120"
          required
          :error="sending.fieldErrors.subject"
        />
        <TextArea
          id="contact-message"
          v-model="form.message"
          label="Message"
          maxlength="5000"
          required
          :error="sending.fieldErrors.message"
        />

        <!-- Trap for robots: hidden from everyone, including screen readers and the keyboard. -->
        <div class="hidden" aria-hidden="true">
          <label for="contact-website">Ne pas remplir</label>
          <input
            id="contact-website"
            v-model="form.website"
            type="text"
            tabindex="-1"
            autocomplete="off"
          />
        </div>

        <ActionMessage :error="sending.error" />
        <button type="submit" class="btn-brand self-start" :disabled="sending.isPending">
          {{ sending.isPending ? "Envoi en cours..." : "Envoyer" }}
        </button>
      </form>

      <aside class="flex flex-col gap-4 rounded-lg bg-cream p-6 shadow-sm">
        <h2 class="text-lg">La boutique</h2>
        <a href="mailto:contact@edenaplants.fr" class="flex items-center gap-3 hover:underline">
          <Mail class="size-5 shrink-0 text-forest" aria-hidden="true" />
          contact@edenaplants.fr
        </a>
        <a href="tel:+33601020304" class="flex items-center gap-3 hover:underline">
          <Phone class="size-5 shrink-0 text-forest" aria-hidden="true" />
          06 01 02 03 04
        </a>
      </aside>
    </div>
  </section>
</template>
