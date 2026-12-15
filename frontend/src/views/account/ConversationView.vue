<script setup>
import { watch } from "vue";
import { request } from "@/api/client";
import MessageThread from "@/components/messages/MessageThread.vue";
import RequestState from "@/components/ui/RequestState.vue";
import { useRequest } from "@/composables/useRequest";

const props = defineProps({ id: { type: String, required: true } });

const { data: conversation, error, isLoading, load } = useRequest(() =>
  request("GET", `/me/conversations/${props.id}`),
);
watch(() => props.id, load, { immediate: true });
</script>

<template>
  <h1 class="mb-6 text-2xl">{{ conversation?.subject ?? "Conversation" }}</h1>
  <RequestState :is-loading="isLoading || (!conversation && !error)" :error="error" @retry="load">
    <MessageThread
      v-model="conversation"
      :path="`/me/conversations/${id}`"
      customer-name="Vous"
    />
  </RequestState>
</template>
