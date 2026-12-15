<script setup>
/**
 * Footer: contact details, social networks and legal links.
 */
import { RouterLink } from "vue-router";
import { Mail, Phone } from "@lucide/vue";

// Brand logos are drawn here because icon libraries no longer ship them.
const socialLinks = [
  {
    name: "LinkedIn",
    url: "https://www.linkedin.com/",
    path: "M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445-2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267 2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 1 1 0-4.125 2.062 2.062 0 0 1 0 4.125zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0 22.222 0h.003z",
  },
  {
    name: "X",
    url: "https://x.com/",
    path: "M18.901 1.153h3.68l-8.04 9.19L24 22.846h-7.406l-5.8-7.584-6.64 7.584H.47l8.6-9.835L0 1.154h7.594l5.243 6.932 6.064-6.933Zm-1.29 19.49h2.039L6.487 3.24H4.3l13.311 17.403Z",
  },
  {
    name: "Instagram",
    url: "https://www.instagram.com/",
    path: "M7 0h10a7 7 0 0 1 7 7v10a7 7 0 0 1-7 7H7a7 7 0 0 1-7-7V7a7 7 0 0 1 7-7Zm0 2.2A4.8 4.8 0 0 0 2.2 7v10A4.8 4.8 0 0 0 7 21.800h10a4.800 4.800 0 0 0 4.800-4.800V7A4.800 4.800 0 0 0 17 2.200H7Zm5 3.600a6.200 6.200 0 1 1 0 12.400 6.200 6.200 0 0 1 0-12.400Zm0 2.200a4 4 0 1 0 0 8 4 4 0 0 0 0-8Zm6.400-3.900a1.500 1.500 0 1 1 0 3 1.500 1.500 0 0 1 0-3Z",
  },
];

const legalLinks = [
  { to: "/cguv", label: "CGUV" },
  { to: "/mentions-legales", label: "Mentions légales" },
  { to: "/cookies", label: "Cookies" },
];
</script>

<template>
  <footer class="px-3 py-4 text-forest sm:px-6 lg:px-8">
    <div class="rounded-[40px] bg-cream/75 px-5 py-7 sm:px-8 lg:px-10">
      <div class="mx-auto grid max-w-5xl items-center gap-8 min-[420px]:grid-cols-2 lg:grid-cols-3">
        <RouterLink
          :to="{ name: 'home' }"
          aria-label="Edena Plants, accueil"
          class="justify-self-center lg:order-2"
        >
          <img src="/logo-edena-plants.webp" alt="" width="144" height="144" class="size-36" />
        </RouterLink>

        <address
          class="flex flex-col items-center gap-3 not-italic min-[420px]:items-start lg:order-3 lg:justify-self-end"
        >
          <h2 class="text-xl">Contact</h2>
          <a
            href="mailto:contact@edenaplants.fr"
            class="flex items-center gap-3 py-1 underline-offset-4 hover:underline"
          >
            <Mail class="size-5 shrink-0" aria-hidden="true" />
            contact@edenaplants.fr
          </a>
          <a
            href="tel:+33601020304"
            class="flex items-center gap-3 py-1 underline-offset-4 hover:underline"
          >
            <Phone class="size-5 shrink-0" aria-hidden="true" />
            06 01 02 03 04
          </a>
        </address>

        <ul
          class="flex justify-center gap-4 min-[420px]:col-span-2 lg:order-1 lg:col-span-1 lg:flex-col lg:justify-self-start"
        >
          <li v-for="social in socialLinks" :key="social.name">
            <a
              :href="social.url"
              target="_blank"
              rel="noopener noreferrer"
              :aria-label="`Edena Plants sur ${social.name} (nouvel onglet)`"
              class="inline-flex rounded p-2 hover:text-moss"
            >
              <svg viewBox="0 0 24 24" fill="currentColor" class="size-6" aria-hidden="true">
                <path :d="social.path" />
              </svg>
            </a>
          </li>
        </ul>
      </div>

      <p class="mt-8 text-center text-sm">© 2026 EdenaPlants. Tous droits réservés.</p>

      <nav
        aria-label="Liens légaux"
        class="mx-auto mt-5 max-w-5xl border-t border-forest pt-5 text-sm"
      >
        <ul class="flex flex-wrap items-center justify-center gap-x-8 gap-y-3">
          <li v-for="link in legalLinks" :key="link.to">
            <RouterLink :to="link.to" class="underline-offset-4 hover:underline">
              {{ link.label }}
            </RouterLink>
          </li>
        </ul>
      </nav>
    </div>
  </footer>
</template>
