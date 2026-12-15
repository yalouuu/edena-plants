const PASSWORD = "Edena-Plants-2026!";

const violation = (propertyPath, message) => ({
  statusCode: 422,
  body: { violations: [{ propertyPath, message }] },
});

describe("Customer account", () => {
  beforeEach(() => cy.stubAccount());

  describe("Profile", () => {
    beforeEach(() => cy.visitAs("customer", "/compte/informations"));

    it("updates the name everywhere", () => {
      cy.intercept("PATCH", "/api/me", (request) =>
        request.reply({ ...request.body, email: "julien@edena.test", roles: ["ROLE_CUSTOMER"] }),
      ).as("update");
      cy.get("#profile-first-name").clear().type("Jules");
      cy.contains("button", "Enregistrer").click();

      cy.wait("@update")
        .its("request.body")
        .should("deep.equal", { firstName: "Jules", lastName: "Martin" });
      cy.get("main").should("contain.text", "Vos informations sont à jour.");
      cy.get("aside").should("contain.text", "Bonjour Jules");
    });

    it("changes the password and empties the fields", () => {
      cy.intercept("POST", "/api/me/password", { statusCode: 204 }).as("password");
      cy.get("#current-password").type(PASSWORD);
      cy.get("#new-password").type("faible");
      cy.contains("button", "Modifier le mot de passe").should("be.disabled");
      cy.get("#new-password").clear().type("Nouveau-Secret-1");
      cy.contains("button", "Modifier le mot de passe").click();

      cy.wait("@password");
      cy.get("main").should("contain.text", "Votre mot de passe a été modifié.");
      cy.get("#current-password").should("have.value", "");
      cy.get("#new-password").should("have.value", "");
    });

    it("links a wrong current password to its field", () => {
      cy.intercept(
        "POST",
        "/api/me/password",
        violation("currentPassword", "Le mot de passe actuel est incorrect."),
      );
      cy.get("#current-password").type("wrong");
      cy.get("#new-password").type("Nouveau-Secret-1");
      cy.contains("button", "Modifier le mot de passe").click();

      cy.get("#current-password-error").should(
        "have.text",
        "Le mot de passe actuel est incorrect.",
      );
      cy.get("#current-password").should("have.attr", "aria-invalid", "true");
    });

    it("deletes the account after a confirmation", () => {
      cy.intercept("POST", "/api/me/deletion", { statusCode: 204 }).as("deletion");
      cy.intercept("POST", "/api/logout", { statusCode: 204 }).as("logout");
      cy.contains("button", "Supprimer mon compte").click();
      cy.contains("dialog button", "Supprimer définitivement").should("be.disabled");
      cy.get("#deletion-password").type(`${PASSWORD}{enter}`);

      cy.wait("@deletion").its("request.body").should("deep.equal", { password: PASSWORD });
      cy.wait("@logout");
      cy.location("pathname").should("eq", "/");
      cy.get('header [aria-label="Se connecter"]').should("exist");
    });

    it("keeps the account when the dialog is closed", () => {
      cy.contains("button", "Supprimer mon compte").click();
      cy.contains("dialog button", "Annuler").click();

      cy.get("dialog").should("not.be.visible");
      cy.get("main h1").should("have.text", "Mes informations");
    });

    it("explains why an account cannot be deleted yet", () => {
      cy.intercept("POST", "/api/me/deletion", {
        statusCode: 409,
        body: { detail: "Une commande est en cours." },
      });
      cy.contains("button", "Supprimer mon compte").click();
      cy.get("#deletion-password").type(`${PASSWORD}{enter}`);

      cy.get("dialog").should("be.visible").and("contain.text", "Une commande est en cours.");
    });
  });

  describe("Addresses", () => {
    beforeEach(() => cy.visitAs("customer", "/compte/adresses"));

    it("adds an address", () => {
      cy.intercept("POST", "/api/me/addresses", { statusCode: 201, body: {} }).as("creation");
      cy.contains("button", "Ajouter une adresse").click();
      cy.contains("label", "Adresse").next().type("5 rue du Port");
      cy.contains("label", "Code postal").next().type("29200");
      cy.contains("label", "Ville").next().type("Brest");
      cy.contains("button", "Enregistrer l’adresse").click();

      cy.wait("@creation").its("request.body").should("deep.equal", {
        street: "5 rue du Port",
        postalCode: "29200",
        city: "Brest",
        country: "FR",
      });
      cy.contains("button", "Enregistrer l’adresse").should("not.exist");
    });

    it("edits an address without touching the list until it is saved", () => {
      cy.intercept("PUT", "/api/me/addresses/1", { body: {} }).as("update");
      cy.get('[aria-label="Modifier l’adresse 12 rue des Lilas"]').click();
      cy.contains("label", "Ville").next().should("have.value", "Rennes").clear().type("Vannes");
      cy.contains("li", "12 rue des Lilas").should("contain.text", "Rennes");
      cy.contains("button", "Enregistrer l’adresse").click();

      cy.wait("@update").its("request.body.city").should("eq", "Vannes");
    });

    it("shows the errors of the API next to the fields", () => {
      cy.intercept(
        "POST",
        "/api/me/addresses",
        violation("postalCode", "Le code postal doit contenir 4 ou 5 chiffres."),
      );
      cy.contains("button", "Ajouter une adresse").click();
      cy.contains("button", "Enregistrer l’adresse").click();

      cy.contains("label", "Code postal")
        .parent()
        .should("contain.text", "Le code postal doit contenir 4 ou 5 chiffres.");
    });

    it("removes an address after a confirmation", () => {
      cy.intercept("DELETE", "/api/me/addresses/7", { statusCode: 204 }).as("deletion");
      cy.get('[aria-label="Supprimer l’adresse Rue Haute 8"]').click();
      cy.get("dialog").should("contain.text", "Rue Haute 8");
      cy.contains("dialog button", "Supprimer").click();

      cy.wait("@deletion");
      cy.get("dialog").should("not.be.visible");
    });
  });
});
