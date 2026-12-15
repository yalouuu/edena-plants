<script setup>
import { RouterLink } from "vue-router";
import AdminTable from "@/components/admin/AdminTable.vue";
import PaginationNav from "@/components/ui/PaginationNav.vue";
import RequestState from "@/components/ui/RequestState.vue";
import { useAdminList } from "@/composables/useAdminList";
import { formatDate } from "@/utils/format";

const { page, items, total, error, isLoading, load } = useAdminList("/admin/conversations");

const COLUMNS = ["Sujet", "De", "Date", "Non lus"];
</script>

<template>
  <h1 class="mb-6 text-2xl">Messages</h1>

  <RequestState :is-loading="isLoading" :error="error" @retry="load">
    <p v-if="total === 0">Aucun message pour le moment.</p>
    <AdminTable v-else caption="Liste des conversations" :columns="COLUMNS">
      <tr
        v-for="conversation in items"
        :key="conversation.id"
        :class="{ 'font-semibold': conversation.unreadCount > 0 }"
      >
        <td>
          <RouterLink
            :to="{ name: 'admin-conversation', params: { id: conversation.id } }"
            class="text-forest underline underline-offset-4"
          >
            {{ conversation.subject }}
          </RouterLink>
        </td>
        <td>{{ conversation.contactName }}</td>
        <td>{{ formatDate(conversation.createdAt) }}</td>
        <td>{{ conversation.unreadCount }}</td>
      </tr>
    </AdminTable>
    <PaginationNav v-model:page="page" :total="total" />
  </RequestState>
</template>
