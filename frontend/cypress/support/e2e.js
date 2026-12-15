// Loaded before every end-to-end test.

/**
 * Runs the axe accessibility audit on the current page: WCAG 2.2 A and AA, plus the AAA contrast
 * rule because AAA contrast is a goal of the project.
 *
 * Contrasts that axe cannot measure are reported too: it lists them apart, so ignoring them would
 * hide a possible problem. Yields one readable line per violation. The assertion stays in the test: Cypress ignores the
 * ones placed after an "await".
 */
Cypress.Commands.add("accessibilityViolations", () =>
  cy.readFile("node_modules/axe-core/axe.min.js", { log: false }).then((source) =>
    cy.window({ log: false }).then((window) => {
      window.eval(source);

      return window.axe
        .run(window.document, {
          runOnly: ["wcag2a", "wcag2aa", "wcag21a", "wcag21aa", "wcag22aa", "best-practice"],
          rules: { "color-contrast-enhanced": { enabled: true } },
        })
        .then(({ violations, incomplete }) =>
          [...violations, ...incomplete.filter(({ id }) => id.startsWith("color-contrast"))].map(
            ({ id, nodes }) => `${id}: ${nodes.map((node) => node.target.join(" ")).join(", ")}`,
          ),
        );
    }),
  ),
);

const ACCOUNTS = {
  customer: {
    id: 2,
    email: "julien@edena.test",
    firstName: "Julien",
    lastName: "Martin",
    roles: ["ROLE_CUSTOMER"],
  },
  admin: {
    id: 1,
    email: "admin@edena.test",
    firstName: "Admin",
    lastName: "Edena",
    roles: ["ROLE_ADMIN"],
  },
};

/**
 * Opens a page as a logged in user, without the real API.
 *
 * @param {"customer"|"admin"} role
 */
Cypress.Commands.add("visitAs", (role, path) => {
  cy.intercept("GET", "/api/me", ACCOUNTS[role]).as("me");
  cy.visit(path, {
    onBeforeLoad: (window) => window.localStorage.setItem("edena-session", "1"),
  });
});

/** Simulates the catalogue with answers recorded from the real API. */
Cypress.Commands.add("stubCatalogue", () => {
  cy.intercept("GET", "/api/plants?*", { fixture: "plants.json" }).as("plants");
  cy.intercept("GET", "/api/plants/1", { fixture: "plant.json" });
  cy.intercept("GET", "/api/species", { fixture: "species.json" });
  cy.intercept("GET", "/api/care_tips", { fixture: "care-tips.json" });
  cy.intercept("GET", "/api/varieties", { fixture: "varieties.json" });
});

/** Simulates the back office with answers recorded from the real API. */
Cypress.Commands.add("stubBackOffice", () => {
  cy.intercept("GET", "/api/admin/plants?*", { fixture: "admin-plants.json" }).as("adminPlants");
  cy.intercept("GET", /\/api\/admin\/plants\/\d+$/, { fixture: "admin-plant.json" });
  cy.intercept("GET", "/api/admin/varieties", { fixture: "admin-varieties.json" });
  cy.intercept("GET", "/api/admin/orders?*", { fixture: "admin-orders.json" }).as("adminOrders");
  cy.intercept("GET", "/api/admin/orders/EP-*", { fixture: "admin-order.json" });
  cy.intercept("GET", "/api/admin/users?*", { fixture: "admin-users.json" }).as("adminUsers");
  cy.intercept("GET", "/api/admin/conversations?*", { fixture: "admin-conversations.json" });
  cy.intercept("POST", "/api/admin/conversations/*/read", { fixture: "admin-conversation.json" });
  cy.intercept("GET", "/api/care_tips", { fixture: "care-tips.json" });
});

/** Simulates the personal data of a customer. */
Cypress.Commands.add("stubAccount", () => {
  cy.intercept("GET", "/api/me/addresses", { fixture: "addresses.json" }).as("addresses");
  cy.intercept("GET", "/api/me/orders?*", { fixture: "orders.json" }).as("orders");
  cy.intercept("GET", "/api/me/orders/EP-*", { fixture: "order.json" }).as("order");
  cy.intercept("GET", "/api/me/conversations?*", { fixture: "conversations.json" });
  cy.intercept("GET", /\/api\/me\/conversations\/\d+$/, { fixture: "conversation.json" });
});
