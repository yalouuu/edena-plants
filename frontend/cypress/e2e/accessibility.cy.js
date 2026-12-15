const PAGES = [
  "/",
  "/conseils",
  "/boutique",
  "/plantes/1",
  "/precommande",
  "/contact",
  "/panier",
  "/connexion",
  "/cguv",
  "/mentions-legales",
  "/cookies",
  "/adresse-inconnue",
];

const SCREENS = [
  { name: "phone", width: 375, height: 812 },
  { name: "desktop", width: 1440, height: 900 },
];

describe("Accessibility", () => {
  beforeEach(() => cy.stubCatalogue());

  SCREENS.forEach(({ name, width, height }) => {
    PAGES.forEach((page) => {
      it(`has no violation on ${page} (${name})`, () => {
        cy.viewport(width, height);
        cy.visit(page);
        cy.get("main h1").should("be.visible");
        // The audit must read the content, not the loading message.
        cy.get("main").should("not.contain.text", "Chargement en cours");
        cy.accessibilityViolations().should("deep.equal", []);
      });
    });
  });

  it("has no violation on the registration form with errors", () => {
    cy.visit("/connexion");
    cy.contains("main button", "Inscription").click();
    cy.get("#register-email").type("test@edena.fr");
    cy.get("#register-email-confirmation").type("autre@edena.fr");
    cy.get("#register-password").type("Court1");
    cy.accessibilityViolations().should("deep.equal", []);
  });

  [
    ["customer", "/compte/commandes"],
    ["customer", "/compte/commandes/EP-0000000001"],
    ["customer", "/compte/messages"],
    ["customer", "/compte/messages/1"],
    ["customer", "/compte/informations"],
    ["customer", "/compte/adresses"],
    ["admin", "/admin/plantes"],
    ["admin", "/admin/plantes/nouvelle"],
    ["admin", "/admin/plantes/1"],
    ["admin", "/admin/commandes"],
    ["admin", "/admin/commandes/EP-0000000001"],
    ["admin", "/admin/messages"],
    ["admin", "/admin/messages/1"],
    ["admin", "/admin/clients"],
    ["admin", "/admin/conseils"],
  ].forEach(([role, page]) => {
    it(`has no violation on ${page} (${role})`, () => {
      cy.stubAccount();
      cy.stubBackOffice();
      cy.visitAs(role, page);
      cy.get("main h1").should("be.visible");
      cy.get("main").should("not.contain.text", "Chargement en cours");
      cy.accessibilityViolations().should("deep.equal", []);
    });
  });

  it("has no violation on a cart with plants", () => {
    cy.visit("/panier", {
      onBeforeLoad: ({ localStorage }) => localStorage.setItem("edena-cart", '{"1":2,"2":1}'),
    });
    cy.contains("Total estimé").should("be.visible");
    cy.accessibilityViolations().should("deep.equal", []);
  });

  it("has no violation in a confirmation dialog", () => {
    cy.visitAs("customer", "/compte/informations");
    cy.contains("button", "Supprimer mon compte").click();
    cy.get("dialog").should("be.visible");
    cy.accessibilityViolations().should("deep.equal", []);
  });

  it("detects a page broken on purpose", () => {
    // Guards the audit itself: without this test, a silent audit would look like a success.
    cy.visit("/connexion");
    cy.get("main h1").invoke("css", "color", "#999999");
    cy.get("header a").first().invoke("removeAttr", "aria-label");

    cy.accessibilityViolations().then((violations) => {
      expect(violations.join()).to.include("color-contrast").and.to.include("link-name");
    });
  });
});
