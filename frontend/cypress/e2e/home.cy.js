describe("Home page", () => {
  it("presents the shop and leads to the plants", () => {
    cy.stubCatalogue();
    cy.visit("/");

    cy.get("main h1").should("have.text", "Votre collection commence ici");
    cy.get("main").should("contain.text", "Yaëlle").and("contain.text", "Pépère");
    cy.wait("@plants").its("request.query").should("include", { itemsPerPage: "3" });
    cy.get('[aria-labelledby="favourites-title"] li').should("have.length", 3);

    cy.contains("main a", "Voir les disponibilités").click();
    cy.location("pathname").should("eq", "/boutique");
  });

  it("stays readable when the plants cannot be loaded", () => {
    cy.intercept("GET", "/api/plants?*", { statusCode: 503 });
    cy.visit("/");

    cy.get("main").should("contain.text", "Qui sommes-nous ?").and("contain.text", "Réessayer");
  });
});

describe("Care tips", () => {
  it("lists the tips of the API as numbered steps", () => {
    cy.stubCatalogue();
    cy.visit("/conseils");

    cy.get("main ol > li").should("have.length", 6);
    cy.get("main ol > li")
      .first()
      .should("contain.text", "01")
      .and("contain.text", "Déballez immédiatement");
  });

  it("shows a default icon for an unknown one", () => {
    cy.intercept("GET", "/api/care_tips", [{ id: 1, title: "Test", content: "Texte", icon: "?" }]);
    cy.visit("/conseils");

    cy.get("main ol svg").should("have.length", 1);
  });
});
