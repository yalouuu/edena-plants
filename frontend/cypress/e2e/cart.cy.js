/** Opens the cart page with plants already added. */
function visitCart(quantities) {
  cy.visit("/panier", {
    onBeforeLoad: ({ localStorage }) =>
      localStorage.setItem("edena-cart", JSON.stringify(quantities)),
  });
}

const summary = () => cy.contains("dl", "Total estimé");
const lines = () => cy.get('[aria-label="Plantes du panier"] > li');

describe("Cart", () => {
  beforeEach(() => cy.stubCatalogue());

  it("adds a plant from its page and keeps it after a reload", () => {
    cy.visit("/plantes/1");
    cy.get('[aria-label="Ajouter un exemplaire, Monstera Starlight 15 cm"]').click();
    cy.contains("button", "Ajouter au panier").click();
    cy.get("main").should("contain.text", "Ajouté au panier.");
    cy.get('header [aria-label="Panier, 2 articles"]').should("contain.text", "2");

    cy.reload();
    cy.get('header [aria-label="Panier, 2 articles"]').should("exist");
  });

  it("never goes over the stock on the plant page", () => {
    cy.fixture("plant.json").then((plant) => {
      cy.intercept("GET", "/api/plants/1", { ...plant, stock: 2 });
    });
    cy.visit("/plantes/1");
    cy.get('[aria-label="Ajouter un exemplaire, Monstera Starlight 15 cm"]').click().should("be.disabled");
    cy.contains("button", "Ajouter au panier").click();

    cy.get("main").should("contain.text", "Tout le stock disponible est déjà dans votre panier.");
  });

  it("only stores numbers and quantities in the browser", () => {
    cy.visit("/plantes/1");
    cy.contains("button", "Ajouter au panier").click();

    cy.window()
      .its("localStorage")
      .invoke("getItem", "edena-cart")
      .should("eq", '{"1":1}');
  });

  context("with one plant", () => {
    beforeEach(() => {
      cy.fixture("plant.json").then((plant) => {
        cy.intercept("GET", "/api/plants?*", { body: { member: [plant], totalItems: 1 } });
      });
      visitCart({ 1: 1 });
    });

    it("computes the total with the delivery", () => {
      summary()
        .should("contain.text", "39,99")
        .and("contain.text", "5,15")
        .and("contain.text", "45,14");
    });

    it("offers the delivery from 100 euros", () => {
      cy.get('[aria-label="Ajouter un exemplaire, Monstera Starlight 15 cm"]').click().click();

      summary().should("contain.text", "119,97").and("contain.text", "Offerte");
    });

    it("empties the cart", () => {
      cy.get('[aria-label="Supprimer du panier, Monstera Starlight 15 cm"]').click();

      cy.get("main").should("contain.text", "Votre panier est vide.");
      cy.get('header [aria-label="Panier"]').should("exist");
    });
  });

  it("adapts the cart when the stock has changed", () => {
    cy.fixture("plant.json").then((plant) => {
      cy.intercept("GET", "/api/plants?*", {
        body: { member: [{ ...plant, stock: 3 }], totalItems: 1 },
      });
    });
    // Plant 1 only has 3 units left, and plant 99 is no longer sold.
    visitCart({ 1: 8, 99: 1 });

    cy.get("main").should("contain.text", "votre panier a été mis à jour");
    lines().should("have.length", 1).find("output").should("have.text", "3");
  });

  ["not json", '{"1":-5}', '{"1":"2"}', '{"<script>":1}', "null"].forEach((value) => {
    it(`ignores a corrupted cart (${value})`, () => {
      cy.visit("/panier", {
        onBeforeLoad: ({ localStorage }) => localStorage.setItem("edena-cart", value),
      });

      cy.get("main").should("contain.text", "Votre panier est vide.");
    });
  });
});
