<script setup>
/**
 * Messages of a conversation and the answer form. Shared by the customer and the back office.
 */
import { ref } from "vue";
import { request } from "@/api/client";
import TextArea from "@/components/form/TextArea.vue";
import ActionMessage from "@/components/ui/ActionMessage.vue";
import { useAction } from "@/composables/useAction";
import { formatDateTime } from "@/utils/format";

const props = defineProps({
  // API path of the conversation.
  path: { type: String, required: true },
  customerName: { type: String, required: true },
  isShop: { type: Boolean, default: false },
  canReply: { type: Boolean, default: true },
});
const conversation = defineModel({ type: Object, required: true });

const content = ref("");
const reply = useAction(async () => {
  conversation.value = await request("POST", `${props.path}/messages`, { content: content.value });
  content.value = "";
});
</script>

<template>
  <ol class="flex flex-col gap-4" aria-label="Messages">
    <li
      v-for="message in conversation.messages"
      :key="message.id"
      class="flex max-w-[85%] flex-col gap-2 rounded-lg p-4 shadow-sm"
      :class="message.fromShop === isShop ? 'self-end bg-mint/30' : 'self-start bg-cream'"
    >
      <p class="text-sm">
        <span class="font-semibold">{{ message.fromShop ? "Edena Plants" : customerName }}</span
        >, {{ formatDateTime(message.createdAt) }}
      </p>
      <p class="wrap-anywhere whitespace-pre-line">{{ message.content }}</p>
    </li>
  </ol>

  <form v-if="canReply" class="mt-8 flex flex-col gap-4" novalidate @submit.prevent="reply.run()">
    <TextArea
      id="reply"
      v-model="content"
      label="Votre réponse"
      maxlength="5000"
      required
      :error="reply.fieldErrors.content"
    />
    <ActionMessage :error="reply.error" :success="reply.isDone ? 'Message envoyé.' : ''" />
    <button
      type="submit"
      class="btn-brand self-start"
      :disabled="reply.isPending || !content.trim()"
    >
      Envoyer
    </button>
  </form>
</template>
