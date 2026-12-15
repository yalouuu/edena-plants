describe("Legal pages", () => {
  [
    ["CGUV", "/cguv", "Conditions générales de vente et d’utilisation"],
    ["Mentions légales", "/mentions-legales", "Mentions légales"],
    ["Cookies", "/cookies", "Cookies et données personnelles"],
  ].forEach(([link, path, title]) => {
    it(`opens "${title}" from the footer`, () => {
      cy.stubCatalogue();
      cy.visit("/");
      cy.contains("footer a", link).click();

      cy.location("pathname").should("eq", path);
      cy.get("main h1").should("have.text", title);
    });
  });

  it("lists everything the site stores in the browser", () => {
    cy.stubCatalogue();
    cy.visitAs("customer", "/plantes/1");
    cy.contains("button", "Ajouter au panier").click();
    cy.get('[role="status"]').should("be.visible");
    cy.visit("/cookies");
    cy.get("main h1").should("be.visible");

    cy.window().then(({ localStorage }) => {
      const keys = Object.keys(localStorage);
      expect(keys).to.include.members(["edena-cart", "edena-session"]);
      keys.forEach((key) => cy.get("main").should("contain.text", key));
    });
  });
});
