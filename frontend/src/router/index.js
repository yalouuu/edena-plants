import { createRouter, createWebHistory } from "vue-router";
import HomeView from "@/views/HomeView.vue";

const SITE_NAME = "Edena Plants";

// Paths are in French because visitors see them. Route names are in English.
// Every page except the home page is loaded on demand to keep the first visit fast.
const routes = [
  { path: "/", name: "home", component: HomeView, meta: { title: "Accueil" } },
  {
    path: "/conseils",
    name: "care-tips",
    component: () => import("@/views/CareTipsView.vue"),
    meta: { title: "Conseils d’entretien" },
  },
  {
    path: "/boutique",
    name: "shop",
    component: () => import("@/views/ShopView.vue"),
    meta: { title: "Boutique" },
  },
  {
    path: "/precommande",
    name: "pre-order",
    component: () => import("@/views/PreOrderView.vue"),
    meta: { title: "Précommande" },
  },
  {
    path: "/contact",
    name: "contact",
    component: () => import("@/views/ContactView.vue"),
    meta: { title: "Contact" },
  },
  {
    path: "/panier",
    name: "cart",
    component: () => import("@/views/CartView.vue"),
    meta: { title: "Panier" },
  },
  {
    path: "/connexion",
    name: "auth",
    component: () => import("@/views/AuthView.vue"),
    meta: { title: "Connexion" },
  },
  {
    path: "/:pathMatch(.*)*",
    name: "not-found",
    component: () => import("@/views/NotFoundView.vue"),
    meta: { title: "Page introuvable" },
  },
];

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes,
  scrollBehavior: (to, from, savedPosition) => savedPosition ?? { top: 0 },
});

// Screen readers announce the document title: keep it in step with the page.
router.afterEach((to) => {
  document.title = `${to.meta.title} | ${SITE_NAME}`;
});

export default router;
