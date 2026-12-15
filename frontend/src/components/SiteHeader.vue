<script setup>
/**
 * Navigation bar: full links on desktop, collapsible menu below the "lg" breakpoint.
 */
import { computed, ref } from "vue";
import { RouterLink, useRouter } from "vue-router";
import { Menu, ShoppingCart, UserRound, X } from "@lucide/vue";
import { useAuthStore } from "@/stores/auth";
import { useCartStore } from "@/stores/cart";

const auth = useAuthStore();
const cart = useCartStore();

const publicLinks = [
  { to: { name: "home" }, label: "Accueil" },
  { to: { name: "care-tips" }, label: "Conseils d’entretien" },
  { to: { name: "shop" }, label: "Boutique" },
  { to: { name: "pre-order" }, label: "Précommande" },
  { to: { name: "contact" }, label: "Contact" },
];

// The back office link only appears for administrators.
const links = computed(() =>
  auth.isAdmin ? [...publicLinks, { to: { name: "admin" }, label: "Admin" }] : publicLinks,
);

const isMenuOpen = ref(false);

// Every navigation closes the mobile menu, including the browser back button.
useRouter().afterEach(() => {
  isMenuOpen.value = false;
});
</script>

<template>
  <header class="px-3 py-4 sm:px-6 lg:px-8" @keydown.esc="isMenuOpen = false">
    <nav
      aria-label="Navigation principale"
      class="mx-auto flex h-17 max-w-[1530px] items-center justify-between rounded-full bg-cream/75 px-5 shadow-sm sm:px-8 lg:px-10"
    >
      <RouterLink :to="{ name: 'home' }" aria-label="Edena Plants, accueil">
        <img src="/logo-edena-plants.webp" alt="" width="64" height="64" class="size-16" />
      </RouterLink>

      <ul class="hidden items-center gap-8 lg:flex">
        <li v-for="link in links" :key="link.label">
          <RouterLink
            :to="link.to"
            class="text-lg font-medium text-forest decoration-mint decoration-2 underline-offset-8 hover:underline"
            active-class="underline"
          >
            {{ link.label }}
          </RouterLink>
        </li>
      </ul>

      <div class="flex items-center gap-2 lg:gap-4">
        <RouterLink
          :to="{ name: 'cart' }"
          :aria-label="cart.count > 0 ? `Panier, ${cart.count} articles` : 'Panier'"
          class="relative rounded-full p-2 text-forest hover:bg-mint/30"
        >
          <ShoppingCart class="size-7 lg:size-8" aria-hidden="true" />
          <span
            v-if="cart.count > 0"
            aria-hidden="true"
            class="absolute top-0 right-0 min-w-5 rounded-full bg-mint px-1 text-center text-sm font-semibold"
          >
            {{ cart.count }}
          </span>
        </RouterLink>

        <RouterLink
          :to="{ name: auth.isAuthenticated ? 'account' : 'auth' }"
          :aria-label="auth.isAuthenticated ? 'Mon compte' : 'Se connecter'"
          class="rounded-full p-2 text-forest hover:bg-mint/30"
        >
          <UserRound class="size-7 lg:size-8" aria-hidden="true" />
        </RouterLink>

        <button
          type="button"
          class="cursor-pointer rounded-full p-2 text-forest hover:bg-mint/30 lg:hidden"
          :aria-expanded="isMenuOpen"
          aria-controls="mobile-menu"
          :aria-label="isMenuOpen ? 'Fermer le menu' : 'Ouvrir le menu'"
          @click="isMenuOpen = !isMenuOpen"
        >
          <X v-if="isMenuOpen" class="size-7" aria-hidden="true" />
          <Menu v-else class="size-7" aria-hidden="true" />
        </button>
      </div>
    </nav>

    <nav
      v-show="isMenuOpen"
      id="mobile-menu"
      aria-label="Menu mobile"
      class="mx-3 mt-3 rounded-3xl bg-cream p-5 shadow-sm lg:hidden"
    >
      <ul class="flex flex-col gap-2">
        <li v-for="link in links" :key="link.label">
          <RouterLink
            :to="link.to"
            class="block rounded-xl px-4 py-3 text-forest hover:bg-mint/20"
            active-class="font-semibold"
          >
            {{ link.label }}
          </RouterLink>
        </li>
      </ul>
    </nav>
  </header>
</template>
