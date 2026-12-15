import { createRouter, createWebHistory } from "vue-router";

import HomeView from "@/views/HomeView.vue";
import ConseilsView from "@/views/ConseilsView.vue";
import BoutiqueView from "@/views/BoutiqueView.vue";
import PrecommandeView from "@/views/PrecommandeView.vue";
import ContactView from "@/views/ContactView.vue";
import PanierView from "@/views/PanierView.vue";
import ConnexionView from "@/views/ConnexionView.vue";

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),

  routes: [
    {
      path: "/",
      name: "home",
      component: HomeView,
    },
    {
      path: "/conseils",
      name: "conseils",
      component: ConseilsView,
    },
    {
      path: "/boutique",
      name: "boutique",
      component: BoutiqueView,
    },
    {
      path: "/precommande",
      name: "precommande",
      component: PrecommandeView,
    },
    {
      path: "/contact",
      name: "contact",
      component: ContactView,
    },
    {
      path: "/panier",
      name: "panier",
      component: PanierView,
    },
    {
      path: "/connexion",
      name: "connexion",
      component: ConnexionView,
    },
  ],
});

export default router;
