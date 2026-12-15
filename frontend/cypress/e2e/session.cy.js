const CUSTOMER = {
  id: 2,
  email: "julien@edena.test",
  firstName: "Julien",
  lastName: "Martin",
  roles: ["ROLE_CUSTOMER"],
};

function logIn() {
  cy.get("#login-email").type(CUSTOMER.email);
  cy.get("#login-password").type("Edena-Plants-2026!{enter}");
}

describe("Session", () => {
  beforeEach(() => cy.stubAccount());

  describe("Logging in", () => {
    beforeEach(() => {
      cy.intercept("POST", "/api/login", { statusCode: 204 }).as("login");
      cy.intercept("GET", "/api/me", CUSTOMER).as("me");
    });

    it("opens the account page", () => {
      cy.visit("/connexion");
      logIn();

      cy.location("pathname").should("include", "/compte");
      cy.get("main").should("contain.text", "Bonjour Julien");
      cy.get('header [aria-label="Mon compte"]').should("have.attr", "href", "/compte");
    });

    it("returns to the page requested before the login", () => {
      cy.visit("/connexion?redirect=/panier");
      logIn();

      cy.location("pathname").should("eq", "/panier");
    });

    ["https://example.com", "//example.com", "/\\example.com"].forEach((target) => {
      it(`never redirects to another website (${target})`, () => {
        cy.visit(`/connexion?redirect=${encodeURIComponent(target)}`);
        logIn();

        cy.location("pathname").should("include", "/compte");
        cy.location("hostname").should("eq", "localhost");
      });
    });

    it("stores no token where JavaScript can read it", () => {
      cy.visit("/connexion");
      logIn();
      cy.location("pathname").should("include", "/compte");

      cy.window().then(({ localStorage, sessionStorage }) => {
        expect({ ...localStorage }).to.deep.equal({ "edena-session": "1" });
        expect(JSON.stringify({ ...sessionStorage })).not.to.match(/token|bearer|eyJ/i);
      });
    });
  });

  it("asks visitors to log in before opening the account", () => {
    cy.visit("/compte");

    cy.location("pathname").should("eq", "/connexion");
    cy.location("search").should("include", "redirect=/compte");
  });

  it("keeps customers out of the back office", () => {
    cy.visitAs("customer", "/admin");

    cy.location("pathname").should("include", "/compte");
    cy.get("header").should("not.contain.text", "Admin");
  });

  it("opens the back office for administrators", () => {
    cy.stubBackOffice();
    cy.visitAs("admin", "/admin");

    cy.location("pathname").should("eq", "/admin/plantes");
    cy.get("main h1").should("have.text", "Plantes");
    cy.get("header").should("contain.text", "Admin");
  });

  it("logs out", () => {
    cy.intercept("POST", "/api/logout", { statusCode: 204 }).as("logout");
    cy.visitAs("customer", "/compte");
    cy.contains("button", "Se déconnecter").click();

    cy.wait("@logout");
    cy.location("pathname").should("eq", "/");
    cy.get('header [aria-label="Se connecter"]').should("exist");
    cy.window().its("localStorage").invoke("getItem", "edena-session").should("be.null");
  });

  it("treats an expired session as a visitor", () => {
    cy.intercept("GET", "/api/me", { statusCode: 401, body: { message: "Expired JWT Token" } });
    cy.visit("/compte", {
      onBeforeLoad: (window) => window.localStorage.setItem("edena-session", "1"),
    });

    cy.location("pathname").should("eq", "/connexion");
  });

  it("keeps the session when the check is interrupted", () => {
    // For example a page closed or reloaded too early, or a phone that loses its network.
    cy.intercept("GET", "/api/me", { forceNetworkError: true });
    cy.visit("/compte", {
      onBeforeLoad: (window) => window.localStorage.setItem("edena-session", "1"),
    });
    cy.location("pathname").should("eq", "/connexion");

    cy.intercept("GET", "/api/me", CUSTOMER);
    cy.visit("/compte");

    cy.get("main").should("contain.text", "Bonjour Julien");
  });

  it("explains that the server cannot be reached", () => {
    cy.intercept("POST", "/api/login", { forceNetworkError: true });
    cy.visit("/connexion");
    logIn();

    cy.get('main [role="alert"]').should("contain.text", "Le serveur est injoignable");
  });

  it("hides the technical details of server errors", () => {
    cy.intercept("POST", "/api/login", {
      statusCode: 500,
      body: { detail: "SQLSTATE[HY000] Connection refused" },
    });
    cy.visit("/connexion");
    logIn();

    cy.get('main [role="alert"]')
      .should("contain.text", "Une erreur est survenue")
      .and("not.contain.text", "SQLSTATE");
  });
});
