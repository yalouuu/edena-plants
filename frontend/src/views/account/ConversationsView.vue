<script setup>
import { RouterLink } from "vue-router";
import { requestPage } from "@/api/client";
import RequestState from "@/components/ui/RequestState.vue";
import { useRequest } from "@/composables/useRequest";
import { formatDate } from "@/utils/format";

const { data, error, isLoading, load } = useRequest(() =>
  requestPage("/me/conversations", { itemsPerPage: 50 }),
);
load();
</script>

<template>
  <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <h1 class="text-2xl">Mes messages</h1>
    <RouterLink :to="{ name: 'contact' }" class="btn-brand">Écrire à la boutique</RouterLink>
  </div>

  <RequestState :is-loading="isLoading" :error="error" @retry="load">
    <p v-if="!data?.total">Vous n’avez pas encore écrit à la boutique.</p>
    <ul class="flex flex-col gap-4">
      <li
        v-for="conversation in data?.items"
        :key="conversation.id"
        class="relative rounded-lg bg-cream p-6 shadow-sm focus-within:shadow-lg hover:shadow-lg"
      >
        <h2 class="font-sans text-lg font-medium">
          <RouterLink
            :to="{ name: 'account-conversation', params: { id: conversation.id } }"
            class="after:absolute after:inset-0"
          >
            {{ conversation.subject }}
          </RouterLink>
        </h2>
        <p class="text-sm">{{ formatDate(conversation.createdAt) }}</p>
      </li>
    </ul>
  </RequestState>
</template>
