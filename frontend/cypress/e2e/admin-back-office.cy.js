describe("Back office: orders, customers, messages and care tips", () => {
  beforeEach(() => cy.stubBackOffice());

  it("moves an order to the next step", () => {
    cy.fixture("admin-order.json").then((order) => {
      cy.intercept("PUT", "/api/admin/orders/EP-0000000001/status", {
        ...order,
        status: { code: "preparing", label: "En préparation" },
      }).as("status");
    });
    cy.visitAs("admin", "/admin/commandes");
    cy.get("tbody tr").should("have.length", 2);
    cy.contains("a", "EP-0000000001").click();
    cy.contains("button", "Mettre à jour").should("be.disabled");
    cy.contains("label", "Statut").find("select").select("En préparation");
    cy.contains("button", "Mettre à jour").click();

    cy.wait("@status").its("request.body").should("deep.equal", { status: "preparing" });
    cy.get("main").should("contain.text", "Le statut est à jour.");
    cy.get('[aria-current="step"]').should("contain.text", "En préparation");
  });

  it("asks for a confirmation before a cancellation", () => {
    cy.fixture("admin-order.json").then((order) => {
      cy.intercept("PUT", "/api/admin/orders/EP-0000000001/status", {
        ...order,
        status: { code: "cancelled", label: "Annulée" },
      }).as("status");
    });
    cy.visitAs("admin", "/admin/commandes/EP-0000000001");
    cy.contains("label", "Statut").find("select").select("Annulée");
    cy.contains("button", "Mettre à jour").click();
    cy.get("@status.all").should("have.length", 0);
    cy.contains("dialog[open] button", "Annuler la commande").click();

    cy.wait("@status");
    cy.get("main").should("contain.text", "son statut ne peut plus changer");
  });

  it("filters the orders by status", () => {
    cy.visitAs("admin", "/admin/commandes");
    cy.wait("@adminOrders");
    cy.contains("label", "Statut").find("select").select("En transit");

    cy.wait("@adminOrders").its("request.query").should("include", { status: "shipped" });
  });

  it("bans a customer, but never an administrator", () => {
    cy.intercept("POST", "/api/admin/users/*/ban", { body: {} }).as("ban");
    cy.visitAs("admin", "/admin/clients");
    cy.contains("tr", "admin@edena.test").find("button").should("not.exist");
    cy.contains("tr", "banned@edena.test").should("contain.text", "Réactiver");
    cy.get('[aria-label="Bannir julien@edena.test"]').click();
    cy.get("dialog[open]").should("contain.text", "julien@edena.test sera déconnecté");
    cy.contains("dialog[open] button", "Bannir").click();

    cy.wait("@ban");
    cy.get("dialog[open]").should("not.exist");
  });

  it("answers a customer", () => {
    cy.fixture("admin-conversation.json").then((conversation) => {
      cy.intercept("POST", "/api/admin/conversations/1/messages", (request) =>
        request.reply(201, {
          ...conversation,
          messages: [
            ...conversation.messages,
            {
              id: 99,
              content: request.body.content,
              fromShop: true,
              createdAt: "2026-12-15T15:00:00+00:00",
            },
          ],
        }),
      );
    });
    cy.visitAs("admin", "/admin/messages/1");
    cy.get("#reply").type("Avec plaisir.");
    // Checked once the conversation is displayed, otherwise it would always be true.
    cy.get("main").should("not.contain.text", "répondez-lui par mail");
    cy.contains("button", "Envoyer").click();

    cy.get('[aria-label="Messages"] li')
      .last()
      .should("contain.text", "Edena Plants")
      .and("contain.text", "Avec plaisir.");
  });

  it("suggests an email for a visitor without an account", () => {
    cy.fixture("admin-conversation.json").then((conversation) => {
      cy.intercept("POST", "/api/admin/conversations/*/read", {
        ...conversation,
        hasAccount: false,
      });
    });
    cy.visitAs("admin", "/admin/messages/1");

    cy.get("main").should("contain.text", "répondez-lui par mail");
    cy.get("#reply").should("not.exist");
  });

  it("adds and removes a care tip", () => {
    cy.intercept("POST", "/api/admin/care_tips", { statusCode: 201, body: {} }).as("creation");
    cy.intercept("DELETE", "/api/admin/care_tips/*", { statusCode: 204 }).as("deletion");
    cy.visitAs("admin", "/admin/conseils");
    cy.contains("button", "Ajouter un conseil").click();
    cy.get("#tip-title").type("Engrais");
    cy.get("#tip-content").type("Une fois par mois au printemps.");
    cy.contains("dialog[open] button", "Enregistrer").click();

    cy.wait("@creation").its("request.body").should("deep.equal", {
      title: "Engrais",
      content: "Une fois par mois au printemps.",
      icon: "leaf",
      position: 7,
    });
    cy.get("dialog[open]").should("not.exist");
    cy.get('[aria-label="Supprimer Humidité"]').click();
    cy.contains("dialog[open] button", "Supprimer").click();
    cy.wait("@deletion");
  });
});
