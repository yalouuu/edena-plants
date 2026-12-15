/* global cy:readonly, describe:readonly, it:readonly, beforeEach:readonly */

const URL_CONNEXION = "http://localhost:5173/connexion";

const EMAIL = "test@edena.fr";
const MOT_DE_PASSE = "Motdepasse12!";

// Récupère le formulaire actuellement affiché.
function formulaire() {
  return cy.get("main form");
}

// Les boutons d'onglet sont à l'extérieur des formulaires.
function ouvrirInscription() {
  cy.get('main button[type="button"]').contains("Inscription").click();
}

function ouvrirConnexion() {
  cy.get('main button[type="button"]').contains("Connexion").click();
}

// Chaque formulaire possède un seul bouton d'envoi.
function boutonEnvoi() {
  return formulaire().find('button[type="submit"]');
}

function remplirConnexion() {
  cy.get("#email-connexion").type(EMAIL);
  cy.get("#mdp-connexion").type(MOT_DE_PASSE);
}

function remplirEmailsInscription() {
  cy.get("#email-inscription").type(EMAIL);
  cy.get("#email-confirmation").type(EMAIL);
}

function remplirInscription() {
  remplirEmailsInscription();
  cy.get("#mdp-inscription").type(MOT_DE_PASSE);
}

describe("ConnexionView — Edena Plants", () => {
  beforeEach(() => {
    cy.visit(URL_CONNEXION);
  });

  describe("Affichage et changement d’onglet", () => {
    it("affiche la connexion par défaut", () => {
      cy.get("main h1").should("contain.text", "Bienvenue chez Edena Plants");

      cy.get("#email-connexion").should("be.visible").and("have.value", "");

      cy.get("#mdp-connexion").should("be.visible").and("have.value", "");

      cy.get("#email-inscription").should("not.exist");

      boutonEnvoi().should("contain.text", "Se connecter").and("be.disabled");
    });

    it("passe de la connexion à l’inscription puis revient", () => {
      ouvrirInscription();

      cy.get("#email-inscription").should("be.visible");
      cy.get("#email-confirmation").should("be.visible");
      cy.get("#mdp-inscription").should("be.visible");

      cy.get("#email-connexion").should("not.exist");

      boutonEnvoi().should("contain.text", "Créer mon compte").and("be.disabled");

      ouvrirConnexion();

      cy.get("#email-connexion").should("be.visible");
      cy.get("#mdp-connexion").should("be.visible");
      cy.get("#email-inscription").should("not.exist");

      boutonEnvoi().should("contain.text", "Se connecter");
    });

    it("conserve les champs après un changement d’onglet", () => {
      remplirConnexion();

      ouvrirInscription();
      remplirInscription();

      ouvrirConnexion();

      cy.get("#email-connexion").should("have.value", EMAIL);
      cy.get("#mdp-connexion").should("have.value", MOT_DE_PASSE);

      ouvrirInscription();

      cy.get("#email-inscription").should("have.value", EMAIL);
      cy.get("#email-confirmation").should("have.value", EMAIL);
      cy.get("#mdp-inscription").should("have.value", MOT_DE_PASSE);
    });

    it("efface le message de connexion au changement d’onglet", () => {
      remplirConnexion();
      boutonEnvoi().click();

      cy.contains("main p", "Connexion en cours...").should("be.visible");

      ouvrirInscription();

      cy.contains("main p", "Connexion en cours...").should("not.exist");

      ouvrirConnexion();

      cy.contains("main p", "Connexion en cours...").should("not.exist");
    });

    it("efface le message d’inscription au changement d’onglet", () => {
      ouvrirInscription();
      remplirInscription();
      boutonEnvoi().click();

      cy.contains("main p", "Inscription en cours...").should("be.visible");

      ouvrirConnexion();

      cy.contains("main p", "Inscription en cours...").should("not.exist");
    });
  });

  describe("Validation de la connexion", () => {
    it("désactive le bouton lorsque les champs sont vides", () => {
      boutonEnvoi().should("be.disabled");
    });

    it("désactive le bouton lorsque seul l’email est rempli", () => {
      cy.get("#email-connexion").type(EMAIL);

      formulaire().should("contain.text", "Adresse mail valide");

      boutonEnvoi().should("be.disabled");
    });

    it("désactive le bouton lorsque seul le mot de passe est rempli", () => {
      cy.get("#mdp-connexion").type(MOT_DE_PASSE);

      boutonEnvoi().should("be.disabled");
    });

    const emailsInvalides = ["email-invalide", "test@", "test@edena", "test@@exemple.fr"];

    emailsInvalides.forEach((email) => {
      it(`refuse l’email invalide : ${email}`, () => {
        cy.get("#email-connexion").type(email).should("have.value", email);

        cy.get("#mdp-connexion").type(MOT_DE_PASSE);

        formulaire().should("not.contain.text", "Adresse mail valide");

        boutonEnvoi().should("be.disabled");
      });
    });

    it("active le bouton avec un email valide et un mot de passe non vide", () => {
      remplirConnexion();

      formulaire().should("contain.text", "Adresse mail valide");

      boutonEnvoi().should("be.enabled");
    });

    it("revalide les champs lorsqu’ils sont modifiés", () => {
      remplirConnexion();

      boutonEnvoi().should("be.enabled");

      cy.get("#email-connexion").clear().type("invalide");

      boutonEnvoi().should("be.disabled");

      formulaire().should("not.contain.text", "Adresse mail valide");

      cy.get("#email-connexion").clear().type(EMAIL);

      boutonEnvoi().should("be.enabled");

      cy.get("#mdp-connexion").clear();

      boutonEnvoi().should("be.disabled");
    });

    it("affiche puis masque le mot de passe de connexion", () => {
      cy.get("#mdp-connexion").type(MOT_DE_PASSE).should("have.attr", "type", "password");

      formulaire().find('button[type="button"]').should("contain.text", "Afficher").click();

      cy.get("#mdp-connexion").should("have.attr", "type", "text").and("have.value", MOT_DE_PASSE);

      formulaire().find('button[type="button"]').should("contain.text", "Masquer").click();

      cy.get("#mdp-connexion")
        .should("have.attr", "type", "password")
        .and("have.value", MOT_DE_PASSE);
    });
  });

  describe("Soumission de la connexion", () => {
    it("affiche le message après un clic sur Se connecter", () => {
      remplirConnexion();

      boutonEnvoi().should("be.enabled").click();

      cy.contains("main p", "Connexion en cours...").should("be.visible");
    });

    it("permet de soumettre avec Entrée", () => {
      cy.get("#email-connexion").type(EMAIL);

      cy.get("#mdp-connexion").type(`${MOT_DE_PASSE}{enter}`);

      cy.contains("main p", "Connexion en cours...").should("be.visible");
    });

    it("ne déclenche pas le message si la validation client est invalide", () => {
      cy.get("#email-connexion").type("email-invalide");
      cy.get("#mdp-connexion").type(MOT_DE_PASSE);

      boutonEnvoi().should("be.disabled");

      // Déclenche directement l'événement pour vérifier
      // également la garde présente dans seConnecter().
      formulaire().trigger("submit");

      cy.contains("main p", "Connexion en cours...").should("not.exist");
    });
  });

  describe("Inscription — validation des emails", () => {
    beforeEach(() => {
      ouvrirInscription();
    });

    it("désactive le bouton lorsque les champs sont vides", () => {
      boutonEnvoi().should("be.disabled");

      formulaire()
        .should("not.contain.text", "Les deux adresses mail ne sont pas identiques")
        .and("not.contain.text", "Les adresses sont identiques");
    });

    it("refuse deux emails identiques mais invalides", () => {
      cy.get("#email-inscription").type("email-invalide");
      cy.get("#email-confirmation").type("email-invalide");
      cy.get("#mdp-inscription").type(MOT_DE_PASSE);

      formulaire().should("not.contain.text", "Adresse mail valide");

      boutonEnvoi().should("be.disabled");
    });

    it("refuse une confirmation vide", () => {
      cy.get("#email-inscription").type(EMAIL);
      cy.get("#mdp-inscription").type(MOT_DE_PASSE);

      boutonEnvoi().should("be.disabled");
    });

    it("refuse un email principal vide", () => {
      cy.get("#email-confirmation").type(EMAIL);
      cy.get("#mdp-inscription").type(MOT_DE_PASSE);

      boutonEnvoi().should("be.disabled");
    });

    it("signale deux emails différents", () => {
      cy.get("#email-inscription").type(EMAIL);
      cy.get("#email-confirmation").type("autre@edena.fr");
      cy.get("#mdp-inscription").type(MOT_DE_PASSE);

      formulaire().should("contain.text", "Les deux adresses mail ne sont pas identiques");

      boutonEnvoi().should("be.disabled");
    });

    it("retire l’erreur lorsque la confirmation est corrigée", () => {
      cy.get("#email-inscription").type(EMAIL);
      cy.get("#email-confirmation").type("autre@edena.fr");
      cy.get("#mdp-inscription").type(MOT_DE_PASSE);

      boutonEnvoi().should("be.disabled");

      cy.get("#email-confirmation").clear().type(EMAIL);

      formulaire()
        .should("contain.text", "Les adresses sont identiques")
        .and("not.contain.text", "Les deux adresses mail ne sont pas identiques");

      boutonEnvoi().should("be.enabled");
    });

    it("revalide la confirmation si le premier email change", () => {
      remplirInscription();

      boutonEnvoi().should("be.enabled");

      cy.get("#email-inscription").clear().type("nouveau@edena.fr");

      formulaire().should("contain.text", "Les deux adresses mail ne sont pas identiques");

      boutonEnvoi().should("be.disabled");
    });
  });

  describe("Inscription — validation du mot de passe", () => {
    beforeEach(() => {
      ouvrirInscription();
      remplirEmailsInscription();
    });

    it("affiche zéro critère validé au départ", () => {
      formulaire().find("progress").should("have.attr", "max", "4").and("have.attr", "value", "0");

      formulaire().find("li").should("have.length", 4);

      formulaire()
        .find("li")
        .each(($critere) => {
          cy.wrap($critere).should("contain.text", "✗").and("not.have.class", "font-semibold");
        });

      boutonEnvoi().should("be.disabled");
    });

    const motsDePasseInvalides = [
      {
        nom: "moins de 12 caractères",
        valeur: "Abcdefghi1!",
        critere: "12 caractères minimum",
      },
      {
        nom: "sans chiffre",
        valeur: "MotdepasseAA!",
        critere: "1 chiffre",
      },
      {
        nom: "sans caractère spécial",
        valeur: "Motdepasse12",
        critere: "1 caractère spécial",
      },
      {
        nom: "sans majuscule",
        valeur: "motdepasse12!",
        critere: "1 majuscule",
      },
    ];

    motsDePasseInvalides.forEach(({ nom, valeur, critere }) => {
      it(`refuse un mot de passe ${nom}`, () => {
        cy.get("#mdp-inscription").type(valeur);

        formulaire()
          .contains("li", critere)
          .should("contain.text", "✗")
          .and("not.have.class", "font-semibold");

        formulaire().find("progress").should("have.attr", "value", "3");

        boutonEnvoi().should("be.disabled");
      });
    });

    it("met à jour la progression critère par critère", () => {
      cy.get("#mdp-inscription").type("abcdefghijkl");

      formulaire().find("progress").should("have.attr", "value", "1");

      cy.get("#mdp-inscription").type("1");

      formulaire().find("progress").should("have.attr", "value", "2");

      cy.get("#mdp-inscription").type("!");

      formulaire().find("progress").should("have.attr", "value", "3");

      cy.get("#mdp-inscription").type("A");

      formulaire().find("progress").should("have.attr", "value", "4");

      boutonEnvoi().should("be.enabled");
    });

    it("accepte un mot de passe de 12 caractères remplissant les critères", () => {
      cy.get("#mdp-inscription").type(MOT_DE_PASSE);

      formulaire().find("progress").should("have.attr", "value", "4");

      formulaire()
        .find("li")
        .each(($critere) => {
          cy.wrap($critere).should("contain.text", "✓").and("have.class", "font-semibold");
        });

      boutonEnvoi().should("be.enabled");
    });

    it("remet la progression à zéro lorsque le mot de passe est effacé", () => {
      cy.get("#mdp-inscription").type(MOT_DE_PASSE);

      boutonEnvoi().should("be.enabled");

      cy.get("#mdp-inscription").clear();

      formulaire().find("progress").should("have.attr", "value", "0");

      boutonEnvoi().should("be.disabled");
    });

    it("affiche puis masque le mot de passe d’inscription", () => {
      cy.get("#mdp-inscription").type(MOT_DE_PASSE).should("have.attr", "type", "password");

      formulaire().find('button[type="button"]').should("contain.text", "Afficher").click();

      cy.get("#mdp-inscription")
        .should("have.attr", "type", "text")
        .and("have.value", MOT_DE_PASSE);

      formulaire().find('button[type="button"]').should("contain.text", "Masquer").click();

      cy.get("#mdp-inscription")
        .should("have.attr", "type", "password")
        .and("have.value", MOT_DE_PASSE);
    });
  });

  describe("Soumission de l’inscription", () => {
    beforeEach(() => {
      ouvrirInscription();
    });

    it("affiche le message après un clic sur Créer mon compte", () => {
      remplirInscription();

      boutonEnvoi().should("be.enabled").click();

      cy.contains("main p", "Inscription en cours...").should("be.visible");
    });

    it("permet de soumettre avec Entrée", () => {
      remplirEmailsInscription();

      cy.get("#mdp-inscription").type(`${MOT_DE_PASSE}{enter}`);

      cy.contains("main p", "Inscription en cours...").should("be.visible");
    });

    it("ne déclenche pas le message si les emails sont différents", () => {
      cy.get("#email-inscription").type(EMAIL);
      cy.get("#email-confirmation").type("autre@edena.fr");
      cy.get("#mdp-inscription").type(MOT_DE_PASSE);

      boutonEnvoi().should("be.disabled");

      // Vérifie la garde présente dans sInscrire().
      formulaire().trigger("submit");

      cy.contains("main p", "Inscription en cours...").should("not.exist");
    });

    it("ne déclenche pas le message si le mot de passe est invalide", () => {
      remplirEmailsInscription();
      cy.get("#mdp-inscription").type("court");

      boutonEnvoi().should("be.disabled");

      formulaire().trigger("submit");

      cy.contains("main p", "Inscription en cours...").should("not.exist");
    });

    it("désactive le bouton lorsque la confirmation est effacée", () => {
      remplirInscription();

      boutonEnvoi().should("be.enabled");

      cy.get("#email-confirmation").clear();

      boutonEnvoi().should("be.disabled");
    });
  });
});
