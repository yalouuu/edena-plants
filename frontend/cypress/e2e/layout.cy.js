describe("Layout and navigation", () => {
  it("applies Tailwind margins, font weights and the brand fonts", () => {
    cy.visit("/connexion");

    // Regression test: an unlayered CSS reset used to cancel these utilities.
    cy.get("main h1").should("have.css", "margin-bottom", "24px");
    cy.get('main button[type="submit"]').should("have.css", "font-weight", "600");
    cy.get("main h1").should("have.css", "font-family").and("include", "Libre Baskerville");
    cy.document()
      .then((document) => document.fonts.ready)
      .then((fonts) => {
        const loaded = [...fonts].filter((font) => font.status === "loaded").map((f) => f.family);
        expect(loaded.join()).to.include("Poppins").and.to.include("Libre Baskerville");
      });
  });

  it("sets the language and the title of each page", () => {
    cy.visit("/");
    cy.get("html").should("have.attr", "lang", "fr");
    cy.title().should("eq", "Accueil | Edena Plants");

    cy.get("header").contains("a", "Boutique").click();
    cy.location("pathname").should("eq", "/boutique");
    cy.title().should("eq", "Boutique | Edena Plants");
  });

  it("shows a helpful page for unknown addresses", () => {
    cy.visit("/adresse-inconnue");
    cy.get("main h1").should("have.text", "Page introuvable");
    cy.contains("main a", "Retour à l’accueil").click();
    cy.location("pathname").should("eq", "/");
  });

  describe("On a phone", () => {
    beforeEach(() => {
      cy.viewport(375, 812);
      cy.visit("/");
    });

    it("opens the menu, then closes it after a navigation", () => {
      cy.get("#mobile-menu").should("not.be.visible");
      cy.get('[aria-label="Ouvrir le menu"]').click();
      cy.get('[aria-label="Fermer le menu"]').should("have.attr", "aria-expanded", "true");

      cy.get("#mobile-menu").contains("a", "Contact").click();
      cy.location("pathname").should("eq", "/contact");
      cy.get("#mobile-menu").should("not.be.visible");
    });

    it("closes the menu with the Escape key", () => {
      cy.get('[aria-label="Ouvrir le menu"]').click();
      cy.get("#mobile-menu").should("be.visible");
      cy.get('[aria-label="Fermer le menu"]').type("{esc}");
      cy.get("#mobile-menu").should("not.be.visible");
    });

    it("never scrolls sideways", () => {
      cy.document().then(({ documentElement }) => {
        expect(documentElement.scrollWidth).to.be.at.most(documentElement.clientWidth);
      });
    });
  });

  it("applies colours at once for visitors who reduce animations", () => {
    const emulate = (features) =>
      Cypress.automation("remote:debugger:protocol", {
        command: "Emulation.setEmulatedMedia",
        params: { features },
      });

    cy.then(() => emulate([{ name: "prefers-reduced-motion", value: "reduce" }]));
    cy.visit("/connexion");
    cy.get("main h1").then(([title]) => {
      title.style.color = "rgb(1, 2, 3)";
      expect(title.ownerDocument.defaultView.getComputedStyle(title).color).to.equal("rgb(1, 2, 3)");
    });
    cy.then(() => emulate([]));
  });

  it("keeps the footer out of sight while a page loads", () => {
    cy.viewport("iphone-x");
    cy.intercept("GET", "/api/plants/1", { delay: 1500, fixture: "plant.json" });
    cy.visit("/plantes/1");
    cy.contains("Chargement en cours...").should("be.visible");

    // Otherwise it jumps down when the content arrives, under the finger of the visitor.
    cy.window().then((window) => {
      const footer = window.document.querySelector("footer");
      expect(footer.getBoundingClientRect().top).to.be.at.least(window.innerHeight);
    });
  });
});
