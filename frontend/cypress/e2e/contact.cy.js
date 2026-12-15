describe("Contact", () => {
  beforeEach(() => cy.stubAccount());

  it("sends the message of a visitor", () => {
    cy.intercept("POST", "/api/contact", { statusCode: 204 }).as("contact");
    cy.visit("/contact");
    cy.get("#contact-name").type("Alex Petit");
    cy.get("#contact-email").type("alex@edena.test");
    cy.get("#contact-subject").type("Livraison en Belgique");
    cy.get("#contact-message").type("Bonjour, livrez-vous à Bruxelles ?");
    cy.contains("main button", "Envoyer").click();

    cy.wait("@contact").its("request.body").should("deep.equal", {
      name: "Alex Petit",
      email: "alex@edena.test",
      subject: "Livraison en Belgique",
      message: "Bonjour, livrez-vous à Bruxelles ?",
      website: "",
    });
    cy.get("main").should("contain.text", "répondrons à l’adresse alex@edena.test");
  });

  it("keeps the text when the API refuses the form", () => {
    cy.intercept("POST", "/api/contact", {
      statusCode: 422,
      body: { violations: [{ propertyPath: "subject", message: "Le sujet est obligatoire." }] },
    });
    cy.visit("/contact");
    cy.get("#contact-message").type("Un message déjà écrit");
    cy.contains("main button", "Envoyer").click();

    cy.get("#contact-subject-error").should("have.text", "Le sujet est obligatoire.");
    cy.get("#contact-message").should("have.value", "Un message déjà écrit");
  });

  it("explains the limit against spam", () => {
    cy.intercept("POST", "/api/contact", {
      statusCode: 429,
      body: { detail: "Trop de tentatives. Réessayez plus tard." },
    });
    cy.visit("/contact");
    cy.contains("main button", "Envoyer").click();

    cy.get('main [role="alert"]').should("contain.text", "Trop de tentatives.");
  });

  it("hides the trap for robots", () => {
    cy.visit("/contact");

    cy.get("#contact-website").should("not.be.visible").and("have.attr", "tabindex", "-1");
  });

  it("does not ask a customer who they are", () => {
    cy.visitAs("customer", "/contact");

    cy.get("main").should("contain.text", "Julien Martin (julien@edena.test)");
    cy.get("#contact-name").should("not.exist");
  });

  it("lets a customer answer in a conversation", () => {
    cy.fixture("conversation.json").then((conversation) => {
      cy.intercept("POST", "/api/me/conversations/*/messages", (request) =>
        request.reply(201, {
          ...conversation,
          messages: [
            ...conversation.messages,
            {
              id: 999,
              content: request.body.content,
              fromShop: false,
              createdAt: "2026-12-15T15:00:00+00:00",
            },
          ],
        }),
      );
    });
    cy.visitAs("customer", "/compte/messages");
    cy.contains("a", "Question sur l’arrosage").click();
    cy.get('[aria-label="Messages"] li').should("have.length", 2);
    cy.get('aside [aria-current="page"]').should("contain.text", "Mes messages");

    cy.contains("button", "Envoyer").should("be.disabled");
    cy.get("#reply").type("Merci beaucoup !");
    cy.contains("button", "Envoyer").click();

    cy.get('[aria-label="Messages"] li').should("have.length", 3).last().should("contain.text", "Merci");
    cy.get("#reply").should("have.value", "");
  });
});
