/** Opens the checkout as a customer, with one plant in the cart. */
function visitCheckout() {
  cy.intercept("GET", "/api/me", {
    id: 2,
    email: "julien@edena.test",
    firstName: "Julien",
    lastName: "Martin",
    roles: ["ROLE_CUSTOMER"],
  });
  cy.visit("/commande", {
    onBeforeLoad: ({ localStorage }) => {
      localStorage.setItem("edena-session", "1");
      localStorage.setItem("edena-cart", '{"1":2}');
    },
  });
}

const cart = () => cy.window().its("localStorage").invoke("getItem", "edena-cart");

describe("Orders", () => {
  beforeEach(() => {
    cy.stubCatalogue();
    cy.stubAccount();
    cy.fixture("plant.json").then((plant) => {
      cy.intercept("GET", "/api/plants?*", { body: { member: [plant], totalItems: 1 } }).as(
        "cartPlants",
      );
    });
  });

  it("asks visitors to log in, then comes back to the order", () => {
    cy.visit("/panier", {
      onBeforeLoad: ({ localStorage }) => localStorage.setItem("edena-cart", '{"1":1}'),
    });
    cy.contains("a", "Valider ma commande").click();

    cy.location("pathname").should("eq", "/connexion");
    cy.location("search").should("include", "redirect=/commande");
  });

  it("places an order without sending any price", () => {
    cy.intercept("POST", "/api/me/orders", { statusCode: 201, fixture: "order.json" }).as("place");
    visitCheckout();
    cy.contains("label", "Bruxelles").find("input").check();
    cy.contains("button", "Commander").click();

    cy.wait("@place")
      .its("request.body")
      .should("deep.equal", { addressId: 7, items: [{ plantId: 1, quantity: 2 }] });
    cy.location("pathname").should("eq", "/compte/commandes/EP-0000000001");
    cy.get("main").should("contain.text", "Merci, votre commande est enregistrée");
    cart().should("eq", "{}");
  });

  it("sends a single order after a double click", () => {
    cy.intercept("POST", "/api/me/orders", {
      statusCode: 201,
      fixture: "order.json",
      delay: 300,
    }).as("place");
    visitCheckout();
    cy.contains("button", "Commander").dblclick();

    cy.location("pathname").should("include", "/compte/commandes/");
    cy.get("@place.all").should("have.length", 1);
  });

  it("keeps the cart and shows the new stock when a plant was just sold", () => {
    cy.intercept("POST", "/api/me/orders", {
      statusCode: 409,
      body: { detail: "La plante « Monstera Starlight » n’est plus disponible." },
    });
    visitCheckout();
    cy.contains("button", "Commander").should("be.enabled");
    cy.fixture("plant.json").then((plant) => {
      cy.intercept("GET", "/api/plants?*", {
        body: { member: [{ ...plant, stock: 1 }], totalItems: 1 },
      });
    });
    cy.contains("button", "Commander").click();

    cy.get('main [role="alert"]').should("contain.text", "n’est plus disponible");
    cy.get("main").should("contain.text", "votre panier a été mis à jour");
    cart().should("eq", '{"1":1}');
  });

  it("asks for an address when the customer has none", () => {
    cy.intercept("GET", "/api/me/addresses", []);
    visitCheckout();

    cy.get("main h2").should("contain.text", "Nouvelle adresse de livraison");
    cy.contains("button", "Commander").should("be.disabled");
  });

  it("lists the orders and opens one of them", () => {
    cy.visitAs("customer", "/compte");
    cy.location("pathname").should("eq", "/compte/commandes");
    cy.contains("a", "Commande EP-0000000001").click();

    cy.get("main").should("contain.text", "2 x Monstera Starlight").and("contain.text", "Lyon");
    cy.get('[aria-current="step"]').should("contain.text", "Validée");
  });

  it("shows a cancelled order", () => {
    cy.fixture("order.json").then((order) => {
      cy.intercept("GET", "/api/me/orders/EP-*", {
        ...order,
        status: { code: "cancelled", label: "Annulée" },
      });
    });
    cy.visitAs("customer", "/compte/commandes/EP-0000000001");

    cy.get("main").should("contain.text", "Commande annulée");
  });

  it("invites new customers to the shop", () => {
    cy.intercept("GET", "/api/me/orders?*", { body: { member: [], totalItems: 0 } });
    cy.visitAs("customer", "/compte/commandes");

    cy.get("main").should("contain.text", "Vous n’avez pas encore passé de commande.");
  });

  it("has no accessibility violation on the checkout", () => {
    visitCheckout();
    cy.contains("button", "Commander").should("be.enabled");
    cy.accessibilityViolations().should("deep.equal", []);
  });
});
