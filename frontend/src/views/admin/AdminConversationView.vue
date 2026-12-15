<script setup>
import { watch } from "vue";
import { RouterLink } from "vue-router";
import { request } from "@/api/client";
import MessageThread from "@/components/messages/MessageThread.vue";
import RequestState from "@/components/ui/RequestState.vue";
import { useRequest } from "@/composables/useRequest";

const props = defineProps({ id: { type: String, required: true } });

// Opening a conversation marks it as read. The answer contains its messages.
const { data: conversation, error, isLoading, load } = useRequest(() =>
  request("POST", `/admin/conversations/${props.id}/read`),
);
watch(() => props.id, load, { immediate: true });
</script>

<template>
  <p class="mb-4">
    <RouterLink :to="{ name: 'admin-conversations' }" class="font-medium text-forest underline">
      Tous les messages
    </RouterLink>
  </p>
  <h1 class="mb-6 text-2xl">{{ conversation?.subject ?? "Conversation" }}</h1>

  <RequestState :is-loading="isLoading || (!conversation && !error)" :error="error" @retry="load">
    <p class="mb-6">
      {{ conversation.contactName }},
      <a :href="`mailto:${conversation.contactEmail}`" class="wrap-anywhere text-forest underline">{{
        conversation.contactEmail
      }}</a>
    </p>
    <p v-if="!conversation.hasAccount" class="mb-6 rounded-lg bg-mint/40 p-4">
      Cette personne n’a pas de compte : répondez-lui par mail, elle ne verrait pas une réponse
      écrite ici.
    </p>
    <MessageThread
      v-model="conversation"
      :path="`/admin/conversations/${id}`"
      :customer-name="conversation.contactName"
      :can-reply="conversation.hasAccount"
      is-shop
    />
  </RequestState>
</template>
