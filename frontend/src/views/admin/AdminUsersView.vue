<script setup>
import { ref, useTemplateRef } from "vue";
import { request } from "@/api/client";
import AdminTable from "@/components/admin/AdminTable.vue";
import SearchForm from "@/components/admin/SearchForm.vue";
import ActionMessage from "@/components/ui/ActionMessage.vue";
import ConfirmDialog from "@/components/ui/ConfirmDialog.vue";
import PaginationNav from "@/components/ui/PaginationNav.vue";
import RequestState from "@/components/ui/RequestState.vue";
import { useAction } from "@/composables/useAction";
import { useAdminList } from "@/composables/useAdminList";
import { formatDate } from "@/utils/format";

const { filters, page, items, total, error, isLoading, load } = useAdminList("/admin/users", {
  search: "",
});

const COLUMNS = ["Nom", "Adresse mail", "Inscription", "État", "Action"];

const isAdmin = (user) => user.roles.includes("ROLE_ADMIN");
function stateOf(user) {
  if (user.deleted) return "Supprimé";
  if (user.banned) return "Banni";
  return isAdmin(user) ? "Administrateur" : "Actif";
}

const dialog = useTemplateRef("dialog");
const selected = ref(null);
const ban = useAction(async () => {
  await request(selected.value.banned ? "DELETE" : "POST", `/admin/users/${selected.value.id}/ban`);
  dialog.value.close();
  await load();
});

function askBan(user) {
  ban.reset();
  selected.value = user;
  dialog.value.open();
}
</script>

<template>
  <h1 class="mb-6 text-2xl">Clients</h1>
  <SearchForm
    v-model="filters.search"
    label="Rechercher une adresse mail"
    class="mb-6 lg:max-w-sm"
  />

  <RequestState :is-loading="isLoading" :error="error" @retry="load">
    <p v-if="total === 0">Aucun client trouvé.</p>
    <AdminTable v-else caption="Liste des clients" :columns="COLUMNS">
      <tr v-for="user in items" :key="user.id">
        <td class="font-medium">{{ user.firstName }} {{ user.lastName }}</td>
        <td>{{ user.deleted ? "" : user.email }}</td>
        <td>{{ formatDate(user.createdAt) }}</td>
        <td :class="{ 'font-semibold text-danger': user.banned }">{{ stateOf(user) }}</td>
        <td>
          <button
            v-if="!isAdmin(user) && !user.deleted"
            type="button"
            class="btn-plain"
            :aria-label="`${user.banned ? 'Réactiver' : 'Bannir'} ${user.email}`"
            @click="askBan(user)"
          >
            {{ user.banned ? "Réactiver" : "Bannir" }}
          </button>
        </td>
      </tr>
    </AdminTable>
    <PaginationNav v-model:page="page" :total="total" />
  </RequestState>

  <ConfirmDialog
    ref="dialog"
    :title="selected?.banned ? 'Réactiver ce compte ?' : 'Bannir ce compte ?'"
    :confirm-label="selected?.banned ? 'Réactiver' : 'Bannir'"
    :is-safe="selected?.banned"
    :is-pending="ban.isPending"
    @confirm="ban.run()"
  >
    <p>
      {{ selected?.email }}
      {{ selected?.banned ? "pourra de nouveau se connecter." : "sera déconnecté immédiatement." }}
    </p>
    <ActionMessage :error="ban.error" />
  </ConfirmDialog>
</template>
