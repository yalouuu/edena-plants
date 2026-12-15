<script setup>
import { ref } from 'vue'
import {
  ShoppingCart,
  UserRound,
  Menu,
  X,
} from 'lucide-vue-next'

const menuOuvert = ref(false)
</script>

<template>
  <header class="px-3 py-4 sm:px-6 lg:px-8">
    <nav class="mx-auto flex h-17 max-w-[1530px] items-center justify-between rounded-full bg-[#F5F5F5]/75 px-5 shadow-sm backdrop-blur-sm sm:px-8 lg:px-10">
      <!-- Logo -->
      <RouterLink to="/" class="flex h-5 items-center" @click="menuOuvert = false">
        <img src="/logo-edena-plants.png" alt="Logo Edena Plants" class="h-16 w-auto object-contain">
      </RouterLink>

      <!-- Liens desktop -->
      <div class="hidden items-center gap-8 lg:flex">
        <RouterLink to="/" class="text-lg font-medium text-[#1A3A1F] underline-offset-8 decoration-2 decoration-[#27EAAB] hover:underline">
          Accueil</RouterLink>

        <RouterLink to="/conseils" class="text-lg font-medium text-[#1A3A1F] underline-offset-8 decoration-2 decoration-[#27EAAB] hover:underline">
          Conseils d’entretien</RouterLink>

        <RouterLink to="/boutique" class="text-lg font-medium text-[#1A3A1F] underline-offset-8 decoration-2 decoration-[#27EAAB] hover:underline">
          Boutique</RouterLink>

        <RouterLink to="/precommande" class="text-lg font-medium text-[#1A3A1F] underline-offset-8 decoration-2 decoration-[#27EAAB] hover:underline">
          Précommande</RouterLink>

        <RouterLink to="/contact" class="text-lg font-medium text-[#1A3A1F] underline-offset-8 decoration-2 decoration-[#27EAAB] hover:underline">
          Contact</RouterLink>
      </div>

      <!-- Icônes desktop -->
      <div class="hidden items-center gap-7 lg:flex">
        <RouterLink to="/panier" class="text-[#1A3A1F] hover:text-[#27EAAB]">
          <ShoppingCart :size="38" />
        </RouterLink>

        <RouterLink to="/connexion" class="text-[#1A3A1F] hover:text-[#27EAAB]">
          <UserRound :size="38" />
        </RouterLink>
      </div>

      <!-- Icônes mobile -->
      <div class="flex items-center gap-4 lg:hidden">
        <RouterLink to="/panier" class="text-[#1A3A1F]">
          <ShoppingCart :size="30" />
        </RouterLink>

        <RouterLink to="/connexion" class="text-[#1A3A1F]">
          <UserRound :size="30" />
        </RouterLink>

        <button
          type="button"
          class="text-[#1A3A1F]"
          @click="menuOuvert = !menuOuvert"
        >
          <X v-if="menuOuvert" :size="32" />
          <Menu v-else :size="32" />
        </button>
      </div>
    </nav>

    <!-- Menu mobile -->
    <div
      v-if="menuOuvert"
      class="mx-3 mt-3 rounded-3xl bg-[#F5F5F5]/75 p-5 lg:hidden"
    >
      <div class="flex flex-col gap-2">
        <RouterLink
          to="/"
          class="rounded-xl px-4 py-3 text-[#1A3A1F] hover:bg-[#27EAAB]/20"
          @click="menuOuvert = false"
        >
          Accueil
        </RouterLink>

        <RouterLink
          to="/conseils"
          class="rounded-xl px-4 py-3 text-[#1A3A1F] hover:bg-[#27EAAB]/20"
          @click="menuOuvert = false"
        >
          Conseils d’entretien
        </RouterLink>

        <RouterLink
          to="/boutique"
          class="rounded-xl px-4 py-3 text-[#1A3A1F] hover:bg-[#27EAAB]/20"
          @click="menuOuvert = false"
        >
          Boutique
        </RouterLink>

        <RouterLink
          to="/precommande"
          class="rounded-xl px-4 py-3 text-[#1A3A1F] hover:bg-[#27EAAB]/20"
          @click="menuOuvert = false"
        >
          Précommande
        </RouterLink>

        <RouterLink
          to="/contact"
          class="rounded-xl px-4 py-3 text-[#1A3A1F] hover:bg-[#27EAAB]/20"
          @click="menuOuvert = false"
        >
          Contact
        </RouterLink>
      </div>
    </div>
  </header>
</template>