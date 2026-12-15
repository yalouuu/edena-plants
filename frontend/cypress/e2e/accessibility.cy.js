const PAGES = [
  "/",
  "/conseils",
  "/boutique",
  "/precommande",
  "/contact",
  "/panier",
  "/connexion",
  "/adresse-inconnue",
];

const SCREENS = [
  { name: "phone", width: 375, height: 812 },
  { name: "desktop", width: 1440, height: 900 },
];

describe("Accessibility", () => {
  SCREENS.forEach(({ name, width, height }) => {
    PAGES.forEach((page) => {
      it(`has no violation on ${page} (${name})`, () => {
        cy.viewport(width, height);
        cy.visit(page);
        cy.get("main h1").should("be.visible");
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
    ["customer", "/compte"],
    ["admin", "/admin"],
  ].forEach(([role, page]) => {
    it(`has no violation on ${page} (${role})`, () => {
      cy.visitAs(role, page);
      cy.get("main h1").should("be.visible");
      cy.accessibilityViolations().should("deep.equal", []);
    });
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
