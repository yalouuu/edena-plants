<script setup>
import { RouterLink } from "vue-router";
import LegalPage from "@/components/legal/LegalPage.vue";
import { COUNTRIES } from "@/utils/countries";
import { formatPrice } from "@/utils/format";
import { FREE_SHIPPING_FROM, SHIPPING_COST } from "@/utils/shipping";

const countries = new Intl.ListFormat("fr").format(Object.values(COUNTRIES));
</script>

<template>
  <LegalPage title="Conditions générales de vente et d’utilisation">
    <h2>1. Objet</h2>
    <p>
      Ces conditions s’appliquent à toute commande passée sur le site Edena Plants, qui propose des
      plantes rares issues de culture in vitro.
    </p>

    <h2>2. Produits</h2>
    <p>
      Les photos montrent la variété vendue. Une plante est un être vivant : la taille, la forme et
      les panachures varient d’un plant à l’autre. Le stock affiché est vérifié à la commande.
    </p>

    <h2>3. Prix et paiement</h2>
    <p>
      Les prix sont indiqués en euros, toutes taxes comprises. Le paiement en ligne n’est pas encore
      ouvert : une commande est enregistrée avec le statut « En attente » et aucune somme n’est
      prélevée.
    </p>

    <h2>4. Livraison</h2>
    <p>
      Nous livrons dans les pays suivants : {{ countries }}. La livraison coûte
      {{ formatPrice(SHIPPING_COST) }} et elle est offerte à partir de
      {{ formatPrice(FREE_SHIPPING_FROM) }} d’achat.
    </p>

    <h2>5. Précommande</h2>
    <p>
      Une plante en précommande est encore en acclimatation. Elle est envoyée dès qu’elle est assez
      solide pour voyager.
    </p>

    <h2>6. Droit de rétractation</h2>
    <p>
      Vous disposez de quatorze jours après la réception pour changer d’avis, sans donner de motif.
      Écrivez-nous depuis la <RouterLink :to="{ name: 'contact' }">page Contact</RouterLink> avec la
      référence de votre commande.
    </p>

    <h2>7. Garanties</h2>
    <p>
      Vous bénéficiez de la garantie légale de conformité et de la garantie contre les vices cachés.
      Si une plante arrive abîmée, envoyez-nous une photo dès la réception.
    </p>

    <h2>8. Compte client</h2>
    <p>
      Vous êtes responsable de la confidentialité de votre mot de passe. Un compte utilisé de façon
      frauduleuse peut être suspendu. Vous pouvez supprimer votre compte à tout moment, sauf si une
      commande est en cours.
    </p>

    <h2>9. Litiges</h2>
    <p>
      Contactez-nous d’abord pour chercher une solution. Vous pouvez ensuite saisir gratuitement un
      médiateur de la consommation. Le droit français s’applique.
    </p>
  </LegalPage>
</template>
