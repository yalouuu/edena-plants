<script setup>
import { RouterLink } from "vue-router";
import LegalPage from "@/components/legal/LegalPage.vue";
</script>

<template>
  <LegalPage title="Mentions légales">
    <h2>Nature du site</h2>
    <p>
      Edena Plants est un projet réalisé dans le cadre de la formation Concepteur Développeur
      d’Applications. Aucune vente réelle n’est conclue sur ce site.
    </p>

    <h2>Éditeur</h2>
    <p>
      Edena Plants<br />
      Mail : <a href="mailto:contact@edenaplants.fr">contact@edenaplants.fr</a><br />
      Téléphone : <a href="tel:+33601020304">06 01 02 03 04</a>
    </p>
    <p>
      Le nom de l’entreprise, son adresse, son numéro SIRET et le nom du responsable de la
      publication seront ajoutés avant toute ouverture commerciale.
    </p>

    <h2>Hébergeur</h2>
    <p>Le nom, l’adresse et le téléphone de l’hébergeur seront ajoutés à la mise en ligne.</p>

    <h2>Propriété intellectuelle</h2>
    <p>
      Le logo, les textes et les photos du site appartiennent à Edena Plants. Toute reprise demande
      un accord écrit.
    </p>

    <h2>Données personnelles</h2>
    <p>
      Leur utilisation est expliquée sur la page
      <RouterLink :to="{ name: 'privacy' }">Cookies et données personnelles</RouterLink>.
    </p>
  </LegalPage>
</template>
