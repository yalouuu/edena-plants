import { createRouter, createWebHistory } from "vue-router";
import { useAuthStore } from "@/stores/auth";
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
    // The pattern rejects anything but a number before any request is sent.
    path: "/plantes/:id(\\d+)",
    name: "plant",
    component: () => import("@/views/PlantView.vue"),
    props: true,
    meta: { title: "Fiche plante" },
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
    path: "/commande",
    name: "checkout",
    component: () => import("@/views/CheckoutView.vue"),
    meta: { title: "Commande", requiresAuth: true },
  },
  {
    path: "/compte",
    name: "account",
    component: () => import("@/views/account/AccountView.vue"),
    // Child routes inherit this rule.
    meta: { title: "Mon compte", requiresAuth: true },
    redirect: { name: "account-orders" },
    children: [
      {
        path: "commandes",
        name: "account-orders",
        component: () => import("@/views/account/OrdersView.vue"),
        meta: { title: "Mes commandes" },
      },
      {
        path: "commandes/:reference",
        name: "account-order",
        component: () => import("@/views/account/OrderView.vue"),
        props: true,
        meta: { title: "Ma commande" },
      },
      {
        path: "messages",
        name: "account-conversations",
        component: () => import("@/views/account/ConversationsView.vue"),
        meta: { title: "Mes messages" },
      },
      {
        path: "messages/:id(\\d+)",
        name: "account-conversation",
        component: () => import("@/views/account/ConversationView.vue"),
        props: true,
        meta: { title: "Ma conversation" },
      },
      {
        path: "informations",
        name: "account-profile",
        component: () => import("@/views/account/ProfileView.vue"),
        meta: { title: "Mes informations" },
      },
      {
        path: "adresses",
        name: "account-addresses",
        component: () => import("@/views/account/AddressesView.vue"),
        meta: { title: "Mes adresses" },
      },
    ],
  },
  {
    path: "/admin",
    name: "admin",
    component: () => import("@/views/admin/AdminView.vue"),
    // Child routes inherit these rules.
    meta: { title: "Administration", requiresAuth: true, requiresAdmin: true },
    redirect: { name: "admin-plants" },
    children: [
      {
        path: "plantes",
        name: "admin-plants",
        component: () => import("@/views/admin/AdminPlantsView.vue"),
        meta: { title: "Plantes" },
      },
      {
        path: "plantes/:id(\\d+|nouvelle)",
        name: "admin-plant",
        component: () => import("@/views/admin/AdminPlantView.vue"),
        props: true,
        meta: { title: "Plante" },
      },
      {
        path: "commandes",
        name: "admin-orders",
        component: () => import("@/views/admin/AdminOrdersView.vue"),
        meta: { title: "Commandes" },
      },
      {
        path: "commandes/:reference",
        name: "admin-order",
        component: () => import("@/views/admin/AdminOrderView.vue"),
        props: true,
        meta: { title: "Commande" },
      },
      {
        path: "messages",
        name: "admin-conversations",
        component: () => import("@/views/admin/AdminConversationsView.vue"),
        meta: { title: "Messages" },
      },
      {
        path: "messages/:id(\\d+)",
        name: "admin-conversation",
        component: () => import("@/views/admin/AdminConversationView.vue"),
        props: true,
        meta: { title: "Conversation" },
      },
      {
        path: "clients",
        name: "admin-users",
        component: () => import("@/views/admin/AdminUsersView.vue"),
        meta: { title: "Clients" },
      },
      {
        path: "conseils",
        name: "admin-care-tips",
        component: () => import("@/views/admin/AdminCareTipsView.vue"),
        meta: { title: "Conseils d’entretien" },
      },
    ],
  },
  {
    path: "/cguv",
    name: "terms",
    component: () => import("@/views/legal/TermsView.vue"),
    meta: { title: "Conditions générales" },
  },
  {
    path: "/mentions-legales",
    name: "legal-notice",
    component: () => import("@/views/legal/LegalNoticeView.vue"),
    meta: { title: "Mentions légales" },
  },
  {
    path: "/cookies",
    name: "privacy",
    component: () => import("@/views/legal/PrivacyView.vue"),
    meta: { title: "Cookies et données personnelles" },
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

// Comfort only: a customer who bypasses this guard still gets nothing from the API.
router.beforeEach(async (to) => {
  const auth = useAuthStore();
  await auth.restore();

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: "auth", query: { redirect: to.fullPath } };
  }
  if (to.meta.requiresAdmin && !auth.isAdmin) {
    return { name: "account" };
  }
  if (to.name === "auth" && auth.isAuthenticated) {
    return { name: "account" };
  }
  return true;
});

// Screen readers announce the document title: keep it in step with the page.
router.afterEach((to) => {
  document.title = `${to.meta.title} | ${SITE_NAME}`;
});

export default router;
