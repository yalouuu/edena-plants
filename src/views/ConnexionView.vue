<script setup>
import { ref, computed } from "vue";

// Onglet 'connexion' ou 'inscription'

const onglet = ref("connexion");

// Changer d'onglet
function changerOnglet(nom) {
  onglet.value = nom;
  message.value = "";
}

// Champs connexion
const emailConnexion = ref("");
const mdpConnexion = ref("");
// Champs inscription
const emailInscription = ref("");
const emailConfirmation = ref("");
const mdpInscription = ref("");
// Message affiché après l'envoi
const message = ref("");
// Afficher ou masquer les MDP
const voirMdpConnexion = ref(false);
const voirMdpInscription = ref(false);
// Adresse mail valide ?
function emailValide(email) {
  const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  return regex.test(email);
}
// Connexion
const connexionOk = computed(() => {
  return emailValide(emailConnexion.value) && mdpConnexion.value !== "";
});
function seConnecter() {
  if (!connexionOk.value) return;
  message.value = "Connexion en cours...";
}
// Inscription
const emailsIdentiques = computed(() => {
  return emailInscription.value === emailConfirmation.value;
});
// Règles du MDP
const mdpAssezLong = computed(() => mdpInscription.value.length >= 12);
const mdpAUnChiffre = computed(() => /[0-9]/.test(mdpInscription.value));
const mdpAUnSpecial = computed(() => /[^A-Za-z0-9]/.test(mdpInscription.value));
const mdpAUneMajuscule = computed(() => /[A-Z]/.test(mdpInscription.value));

const nbCriteres = computed(() => {
  let total = 0;
  if (mdpAssezLong.value) total++;
  if (mdpAUnChiffre.value) total++;
  if (mdpAUnSpecial.value) total++;
  if (mdpAUneMajuscule.value) total++;
  return total;
});

const mdpValide = computed(() => {
  return mdpAssezLong.value && mdpAUnChiffre.value && mdpAUnSpecial.value && mdpAUneMajuscule.value;
});

const inscriptionOk = computed(() => {
  return (
    emailValide(emailInscription.value) &&
    emailConfirmation.value !== "" &&
    emailsIdentiques.value &&
    mdpValide.value
  );
});

function sInscrire() {
  if (!inscriptionOk.value) return;
  message.value = "Inscription en cours...";
}
</script>

<template>
  <main
    class=" flex justify-center items-start px-5 py-16 bg-[#E6E0CF] font-['Poppins'] text-[#0F0F0F]"
  >
    <div class="w-full max-w-md bg-[#F5F5F5] rounded-lg p-8 shadow-md">
      <h1 class="font-['Libre_Baskerville'] text-2xl text-center text-[#1A3A1F] mb-6">
        Bienvenue chez Edena Plants
      </h1>

      <!-- Les deux onglets -->


      <div class="flex mb-6 border-b-2 border-[#E6E0CF]">
        <button type="button" class="flex-1 py-2 -mb-0.5 cursor-pointer"
          :class="
            onglet === 'connexion'
              ? 'font-semibold text-[#1A3A1F] border-b-4 border-[#1A3A1F]'
              : 'text-[#0F0F0F]/50'
          "
          @click="changerOnglet('connexion')"
        >
          Connexion
        </button>
        <button
          type="button"
          class="flex-1 py-2 -mb-0.5 cursor-pointer"
          :class="
            onglet === 'inscription'
              ? 'font-semibold text-[#1A3A1F] border-b-4 border-[#1A3A1F]'
              : 'text-[#0F0F0F]/50'
          "
          @click="changerOnglet('inscription')"
        >
          Inscription
        </button>
      </div>



      <!-- Formulaire connexion -->
      <form v-if="onglet === 'connexion'" class="flex flex-col gap-5" @submit.prevent="seConnecter">
        <div class="flex flex-col gap-2">
          <label for="email-connexion" class="text-sm text-[#1A3A1F]">Email</label>
          <input
            id="email-connexion"
            type="email"
            v-model="emailConnexion"
            placeholder="exemple@mail.fr"
            class="h-[50px] px-3 bg-white border rounded-lg focus:outline-none focus:ring-2 focus:ring-[#1A3A1F]"
            :class="emailValide(emailConnexion) ? 'border-[#27EAAB]' : 'border-[#1a3a1f]'"
          />
          <p v-if="emailValide(emailConnexion)" class="text-sm text-[#1A3A1F]">
            Adresse mail valide
          </p>
        </div>

        <div class="flex flex-col gap-2">
          <label for="mdp-connexion" class="text-sm text-[#1A3A1F]">Mot de passe</label>
          <div class="relative">
            <input
              id="mdp-connexion"
              :type="voirMdpConnexion ? 'text' : 'password'"
              v-model="mdpConnexion"
              placeholder="Votre mot de passe"
              class="w-full h-[50px] pl-3 pr-24 bg-white border border-[#1a3a1f] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#1A3A1F]"
            />
            <button
              type="button"
              class="absolute right-2 top-1/2 -translate-y-1/2 h-9 px-3 rounded-lg text-sm font-semibold bg-[#27EAAB] text-[#1A3A1F] hover:brightness-95 cursor-pointer"
              @click="voirMdpConnexion = !voirMdpConnexion"
            >
              {{ voirMdpConnexion ? "Masquer" : "Afficher" }}
            </button>
          </div>
        </div>

        <button
          type="submit"
          class="self-center h-[50px] px-8 rounded-lg font-semibold bg-[#27EAAB] text-[#1A3A1F] hover:brightness-95 cursor-pointer disabled:bg-[#E6E0CF] disabled:text-[#0F0F0F]/40 disabled:cursor-not-allowed"
          :disabled="!connexionOk"
        >
          Se connecter
        </button>
      </form>

      <!-- Formulaire inscription -->
      <form v-else class="flex flex-col gap-5" @submit.prevent="sInscrire">
        <div class="flex flex-col gap-2">
          <label for="email-inscription" class="text-sm text-[#1A3A1F]">Email</label>
          <input
            id="email-inscription"
            type="email"
            v-model="emailInscription"
            placeholder="exemple@mail.fr"
            class="h-[50px] px-3 bg-white border rounded-lg focus:outline-none focus:ring-2 focus:ring-[#1A3A1F]"
            :class="emailValide(emailInscription) ? 'border-[#27EAAB]' : 'border-[#1a3a1f]'"
          />
          <p v-if="emailValide(emailInscription)" class="text-sm text-[#1A3A1F]">
            Adresse mail valide
          </p>
        </div>

        <div class="flex flex-col gap-2">
          <label for="email-confirmation" class="text-sm text-[#1A3A1F]">Confirmer l'email</label>
          <input
            id="email-confirmation"
            type="email"
            v-model="emailConfirmation"
            placeholder="Retapez votre email"
            class="h-[50px] px-3 bg-white border rounded-lg focus:outline-none focus:ring-2 focus:ring-[#1A3A1F]"
            :class="
              emailConfirmation === ''
                ? 'border-[#1a3a1f]'
                : emailsIdentiques
                  ? 'border-[#27EAAB]'
                  : 'border-red-600'
            "
          />
          <p v-if="emailConfirmation !== '' && !emailsIdentiques" class="text-sm text-red-600">
            Les deux adresses mail ne sont pas identiques
          </p>
          <p v-if="emailConfirmation !== '' && emailsIdentiques" class="text-sm text-[#1A3A1F]">
            Les adresses sont identiques
          </p>
        </div>

        <div class="flex flex-col gap-2">
          <label for="mdp-inscription" class="text-sm text-[#1A3A1F]">Mot de passe</label>
          <div class="relative">
            <input
              id="mdp-inscription"
              :type="voirMdpInscription ? 'text' : 'password'"
              v-model="mdpInscription"
              placeholder="12 caractères minimum"
              class="w-full h-[50px] pl-3 pr-24 bg-white border border-[#1a3a1f] rounded-lg focus:outline-none focus:ring-2 focus:ring-[#1A3A1F]"
            />
            <button
              type="button"
              class="absolute right-2 top-1/2 -translate-y-1/2 h-9 px-3 rounded-lg text-sm font-semibold bg-[#27EAAB] text-[#1A3A1F] hover:brightness-95 cursor-pointer"
              @click="voirMdpInscription = !voirMdpInscription"
            >
              {{ voirMdpInscription ? "Masquer" : "Afficher" }}
            </button>
          </div>

          <!--Barre de progression-->
          <progress class="progress progress-success w-full" :value="nbCriteres" max="4"></progress>

          <ul class="text-sm">
            <li :class="mdpAssezLong ? 'text-[#1A3A1F] font-semibold' : 'text-[#0F0F0F]/50'">
              {{ mdpAssezLong ? "✓" : "✗" }} 12 caractères minimum
            </li>
            <li :class="mdpAUnChiffre ? 'text-[#1A3A1F] font-semibold' : 'text-[#0F0F0F]/50'">
              {{ mdpAUnChiffre ? "✓" : "✗" }} 1 chiffre
            </li>
            <li :class="mdpAUnSpecial ? 'text-[#1A3A1F] font-semibold' : 'text-[#0F0F0F]/50'">
              {{ mdpAUnSpecial ? "✓" : "✗" }} 1 caractère spécial (! @ # $ ...)
            </li>
            <li :class="mdpAUneMajuscule ? 'text-[#1A3A1F] font-semibold' : 'text-[#0F0F0F]/50'">
              {{ mdpAUneMajuscule ? "✓" : "✗" }} 1 majuscule
            </li>
          </ul>
        </div>

        <button
          type="submit"
          class="self-center h-[50px] px-8 rounded-lg font-semibold bg-[#27EAAB] text-[#1A3A1F] hover:brightness-95 cursor-pointer disabled:bg-[#E6E0CF] disabled:text-[#0F0F0F]/40 disabled:cursor-not-allowed"
          :disabled="!inscriptionOk"
        >
          Créer mon compte
        </button>
      </form>

      <p v-if="message" class="mt-4 text-center text-[#1A3A1F]">{{ message }}</p>
    </div>
  </main>
</template>

<style>
.footer-logo {
  justify-self: center;
}</style>



