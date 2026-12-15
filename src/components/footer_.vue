<script setup>
import { Instagram, Linkedin, Mail, Phone } from 'lucide-vue-next'
</script>

<template>
    <footer class="w-full px-3 py-4 text-[#1A3A1F] sm:px-6 lg:px-8">
        <div
            class="footer-cadre rounded-[40px] bg-[#F5F5F5]/75 px-5 py-7 backdrop-blur-sm sm:rounded-[60px] sm:px-8 lg:px-10">
            <!-- Logo, coordonnées et réseaux -->
            <div
                class="footer-contenu grid grid-cols-1 items-center gap-6 min-[400px]:grid-cols-[auto_1fr] sm:gap-8 lg:grid-cols-3">
                <!-- Logo -->
                <RouterLink to="/" aria-label="Edena Plants — Accueil"
                    class="footer-logo block lg:col-start-2 lg:row-start-1">
                    <img src="/logo-edena-plants.png" alt="Logo Edena Plants"
                        class="h-32 w-auto object-contain sm:h-44 lg:h-30" />
                </RouterLink>

                <!-- Contact -->
                <div
                    class="min-w-0 justify-self-center text-center min-[400px]:justify-self-start min-[400px]:text-left lg:col-start-3 lg:row-start-1 lg:justify-self-end">
                    <h2 class="mb-4 text-xl font-medium sm:text-2xl">
                        Contact
                    </h2>

                    <div class="flex flex-col gap-4">
                        <!-- Email -->
                        <a href="mailto:contact@edenaplants.fr"
                            class="flex items-center justify-center gap-3 text-sm transition-colors hover:text-[#28734A] min-[400px]:justify-start sm:gap-5 sm:text-base">
                            <Mail :size="24" :stroke-width="1.5" class="shrink-0" aria-hidden="true" />

                            <span class="break-all">
                                contact@edenaplants.fr
                            </span>
                        </a>

                        <!-- Téléphone -->
                        <a href="tel:+33601020304"
                            class="flex items-center justify-center gap-3 text-sm transition-colors hover:text-[#28734A] min-[400px]:justify-start sm:gap-5 sm:text-base">
                            <Phone :size="24" :stroke-width="1.5" class="shrink-0" aria-hidden="true" />

                            <span>06 01 02 03 04</span>
                        </a>
                    </div>
                </div>

                <!-- Réseaux sociaux -->
                <div
                    class="flex items-center justify-center gap-6 min-[400px]:col-span-2 lg:col-span-1 lg:col-start-1 lg:row-start-1 lg:flex-col lg:gap-4">
                    <!-- LinkedIn -->
                    <a href="https://www.linkedin.com/" target="_blank" rel="noopener noreferrer"
                        aria-label="Edena Plants sur LinkedIn — nouvel onglet"
                        class="rounded transition-colors hover:text-[#28734A] focus-visible:outline-2 focus-visible:outline-offset-4">
                        <Linkedin :size="32" aria-hidden="true" />
                    </a>

                    <!-- X -->
                    <a href="https://x.com/" target="_blank" rel="noopener noreferrer"
                        aria-label="Edena Plants sur X — nouvel onglet"
                        class="rounded transition-colors hover:text-[#28734A] focus-visible:outline-2 focus-visible:outline-offset-4">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-8 w-8"
                            aria-hidden="true">
                            <path
                                d="M18.901 1.153h3.68l-8.04 9.19L24 22.846h-7.406l-5.8-7.584-6.64 7.584H.47l8.6-9.835L0 1.154h7.594l5.243 6.932 6.064-6.933Zm-1.29 19.49h2.039L6.487 3.24H4.3l13.311 17.403Z" />
                        </svg>
                    </a>

                    <!-- Instagram -->
                    <a href="https://www.instagram.com/" target="_blank" rel="noopener noreferrer"
                        aria-label="Edena Plants sur Instagram — nouvel onglet"
                        class="rounded transition-colors hover:text-[#28734A] focus-visible:outline-2 focus-visible:outline-offset-4">
                        <Instagram :size="32" aria-hidden="true" />
                    </a>
                </div>
            </div>

            <!-- Copyright -->
            <p class="mt-8 text-center text-sm sm:text-base">
                © 2026 EdenaPlants. Tous droits réservés.
            </p>

            <!-- Séparateur et liens légaux -->
            <div class="footer-contenu mt-5 border-t border-[#1A3A1F] pt-5">
                <nav aria-label="Liens légaux">
                    <ul
                        class="flex flex-wrap items-center justify-center gap-x-4 gap-y-3 text-sm sm:gap-x-8 sm:text-base">
                        <li>
                            <RouterLink to="/cguv" class="underline-offset-4 hover:underline">
                                CGUV
                            </RouterLink>
                        </li>

                        <li aria-hidden="true">•</li>

                        <li>
                            <RouterLink to="/mentions-legales" class="underline-offset-4 hover:underline">
                                Mentions légales
                            </RouterLink>
                        </li>

                        <li aria-hidden="true">•</li>

                        <li>
                            <RouterLink to="/cookies" class="underline-offset-4 hover:underline">
                                Cookies
                            </RouterLink>
                        </li>
                    </ul>
                </nav>
            </div>
        </div>
    </footer>
</template>