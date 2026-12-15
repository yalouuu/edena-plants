<script setup>
/**
 * This page describes what the code really stores. Update it with auth.js, cart.js
 * and the cookie settings of the API (lexik_jwt_authentication.yaml).
 */
import LegalPage from "@/components/legal/LegalPage.vue";
</script>

<template>
  <LegalPage title="Cookies et données personnelles">
    <h2>Ce que le site enregistre dans votre navigateur</h2>
    <p>
      Le site n’utilise ni publicité ni mesure d’audience. Il n’enregistre que ce qui est
      indispensable à son fonctionnement, c’est pourquoi aucun bandeau ne vous demande votre accord.
    </p>
    <ul>
      <li>
        <strong>BEARER</strong> (cookie) : garde votre session ouverte pendant une heure. Il est
        illisible par les scripts de la page.
      </li>
      <li>
        <strong>edena-session</strong> (stockage local) : indique qu’une session a été ouverte sur
        cet appareil, jusqu’à la déconnexion.
      </li>
      <li>
        <strong>edena-cart</strong> (stockage local) : retient les plantes de votre panier et leurs
        quantités.
      </li>
    </ul>

    <h2>Les données que vous nous confiez</h2>
    <ul>
      <li>Compte : nom, prénom, adresse mail et mot de passe. Le mot de passe est haché : personne ne peut le relire, pas même nous.</li>
      <li>Commandes : nom, adresse de livraison et plantes achetées.</li>
      <li>Messages : nom, adresse mail et contenu de vos échanges avec la boutique.</li>
    </ul>
    <p>
      Elles servent uniquement à préparer vos commandes et à vous répondre. Elles ne sont ni vendues
      ni transmises à des fins publicitaires.
    </p>

    <h2>Durée de conservation</h2>
    <p>
      Vos données sont gardées tant que votre compte existe. Quand vous le supprimez, vos adresses et
      vos messages sont effacés. Vos commandes sont conservées sans votre nom ni votre rue.
    </p>

    <h2>Vos droits</h2>
    <p>
      Vous pouvez consulter, corriger et supprimer vos données depuis votre compte, ou nous écrire à
      <a href="mailto:contact@edenaplants.fr">contact@edenaplants.fr</a>. Vous pouvez aussi adresser
      une réclamation à la
      <a href="https://www.cnil.fr/fr/plaintes" target="_blank" rel="noopener noreferrer"
        >CNIL (nouvel onglet)</a
      >.
    </p>
  </LegalPage>
</template>
