const EMAIL = "test@edena.fr";
const PASSWORD = "Motdepasse12!";

const form = () => cy.get("main form");
const submitButton = () => form().find('button[type="submit"]');
const openTab = (name) => cy.contains("main button[aria-pressed]", name).click();

function fillLogin() {
  cy.get("#login-email").type(EMAIL);
  cy.get("#login-password").type(PASSWORD);
}

function fillRegisterEmails(confirmation = EMAIL) {
  cy.get("#register-email").type(EMAIL);
  cy.get("#register-email-confirmation").type(confirmation);
}

function fillNames() {
  cy.get("#register-first-name").type("Alex");
  cy.get("#register-last-name").type("Petit");
}

describe("Login and registration forms", () => {
  beforeEach(() => {
    // Counts the requests, to prove that an invalid form never reaches the API.
    cy.intercept("POST", "/api/login", {
      statusCode: 401,
      body: { code: 401, message: "Identifiants invalides." },
    }).as("login");
    cy.intercept("POST", "/api/register", {
      statusCode: 422,
      body: {
        violations: [
          { propertyPath: "email", message: "Cette adresse mail est déjà utilisée." },
        ],
      },
    }).as("register");
    cy.visit("/connexion");
  });

  describe("Tabs", () => {
    it("shows the login form first", () => {
      cy.get("main h1").should("have.text", "Bienvenue chez Edena Plants");
      cy.get("#login-email").should("be.visible").and("have.value", "");
      cy.get("#login-password").should("be.visible").and("have.value", "");
      cy.get("#register-email").should("not.exist");
      submitButton().should("contain.text", "Se connecter").and("be.disabled");
    });

    it("switches to the registration form and back", () => {
      openTab("Inscription");
      cy.get("#register-email").should("be.visible");
      cy.get("#login-email").should("not.exist");
      submitButton().should("contain.text", "Créer mon compte").and("be.disabled");

      openTab("Connexion");
      cy.get("#login-email").should("be.visible");
      cy.get("#register-email").should("not.exist");
    });

    it("highlights the active tab only", () => {
      cy.get('main button[aria-pressed="true"]').should("have.text", "Connexion");
      openTab("Inscription");
      cy.get('main button[aria-pressed="true"]').should("have.text", "Inscription");
    });

    it("keeps the values of both forms when switching tabs", () => {
      fillLogin();
      openTab("Inscription");
      fillRegisterEmails();

      openTab("Connexion");
      cy.get("#login-email").should("have.value", EMAIL);
      cy.get("#login-password").should("have.value", PASSWORD);

      openTab("Inscription");
      cy.get("#register-email").should("have.value", EMAIL);
      cy.get("#register-email-confirmation").should("have.value", EMAIL);
    });

    it("clears the error when switching tabs", () => {
      fillLogin();
      submitButton().click();
      cy.get('main [role="alert"]').should("contain.text", "Identifiants invalides.");

      openTab("Inscription");
      cy.get('main [role="alert"]').should("not.exist");
    });
  });

  describe("Login", () => {
    it("needs both fields", () => {
      cy.get("#login-email").type(EMAIL);
      form().should("contain.text", "Adresse mail valide");
      submitButton().should("be.disabled");

      cy.get("#login-email").clear();
      cy.get("#login-password").type(PASSWORD);
      submitButton().should("be.disabled");
    });

    ["email-invalide", "test@", "test@edena", "test@@exemple.fr", "test@.fr"].forEach((email) => {
      it(`refuses the invalid email "${email}"`, () => {
        cy.get("#login-email").type(email);
        cy.get("#login-password").type(PASSWORD);

        form().should("not.contain.text", "Adresse mail valide");
        submitButton().should("be.disabled");
      });
    });

    it("validates again after each change", () => {
      fillLogin();
      submitButton().should("be.enabled");

      cy.get("#login-email").clear().type("invalide");
      submitButton().should("be.disabled");

      cy.get("#login-email").clear().type(EMAIL);
      submitButton().should("be.enabled");

      cy.get("#login-password").clear();
      submitButton().should("be.disabled");
    });

    it("submits with the Enter key", () => {
      cy.get("#login-email").type(EMAIL);
      cy.get("#login-password").type(`${PASSWORD}{enter}`);

      cy.wait("@login")
        .its("request.body")
        .should("deep.equal", { email: EMAIL, password: PASSWORD });
    });

    it("ignores a forced submission of an invalid form", () => {
      cy.get("#login-email").type("email-invalide");
      cy.get("#login-password").type(PASSWORD);

      // Bypasses the disabled button to check the guard of the submit handler.
      form().trigger("submit");

      cy.get("@login.all").should("have.length", 0);
    });
  });

  describe("Registration emails", () => {
    beforeEach(() => {
      openTab("Inscription");
      fillNames();
    });

    it("refuses two identical but invalid emails", () => {
      cy.get("#register-email").type("email-invalide");
      cy.get("#register-email-confirmation").type("email-invalide");
      cy.get("#register-password").type(PASSWORD);

      submitButton().should("be.disabled");
    });

    it("needs the confirmation", () => {
      cy.get("#register-email").type(EMAIL);
      cy.get("#register-password").type(PASSWORD);

      submitButton().should("be.disabled");
    });

    it("reports different emails until they match", () => {
      fillRegisterEmails("autre@edena.fr");
      cy.get("#register-password").type(PASSWORD);
      form().should("contain.text", "Les deux adresses mail ne sont pas identiques");
      cy.get("#register-email-confirmation").should("have.attr", "aria-invalid", "true");
      submitButton().should("be.disabled");

      cy.get("#register-email-confirmation").clear().type(EMAIL);
      form().should("contain.text", "Les adresses sont identiques");
      submitButton().should("be.enabled");
    });

    it("checks the confirmation again when the first email changes", () => {
      fillRegisterEmails();
      cy.get("#register-password").type(PASSWORD);
      submitButton().should("be.enabled");

      cy.get("#register-email").clear().type("nouveau@edena.fr");
      submitButton().should("be.disabled");
    });
  });

  describe("Registration password", () => {
    beforeEach(() => {
      openTab("Inscription");
      fillNames();
      fillRegisterEmails();
    });

    it("starts with no rule met", () => {
      form().find("progress").should("have.attr", "max", "4").and("have.value", 0);
      form().find("li").should("have.length", 4);
      form()
        .find("li")
        .each((rule) => cy.wrap(rule).should("contain.text", "(manquant)"));
      submitButton().should("be.disabled");
    });

    [
      { missing: "12 caractères minimum", value: "Abcdefghi1!" },
      { missing: "1 chiffre", value: "MotdepasseAA!" },
      { missing: "1 caractère spécial", value: "Motdepasse12" },
      { missing: "1 majuscule", value: "motdepasse12!" },
    ].forEach(({ missing, value }) => {
      it(`refuses a password without "${missing}"`, () => {
        cy.get("#register-password").type(value);

        form().contains("li", missing).should("contain.text", "(manquant)");
        form().find("progress").should("have.value", 3);
        submitButton().should("be.disabled");
      });
    });

    it("updates the progress rule by rule", () => {
      ["abcdefghijkl", "1", "!", "A"].forEach((text, index) => {
        cy.get("#register-password").type(text);
        form()
          .find("progress")
          .should("have.value", index + 1);
      });
      submitButton().should("be.enabled");

      cy.get("#register-password").clear();
      form().find("progress").should("have.value", 0);
      submitButton().should("be.disabled");
    });

    it("shows the errors sent by the API next to the fields", () => {
      cy.get("#register-password").type(PASSWORD);
      submitButton().should("be.enabled").click();

      cy.wait("@register").its("request.body").should("deep.equal", {
        firstName: "Alex",
        lastName: "Petit",
        email: EMAIL,
        password: PASSWORD,
      });
      form().should("contain.text", "Cette adresse mail est déjà utilisée.");
    });

    it("needs the first and last names", () => {
      cy.get("#register-password").type(PASSWORD);
      submitButton().should("be.enabled");

      cy.get("#register-last-name").clear();
      submitButton().should("be.disabled");
    });

    it("ignores a forced submission with a weak password", () => {
      cy.get("#register-password").type("court");
      form().trigger("submit");

      cy.get("@register.all").should("have.length", 0);
    });
  });

  ["login", "register"].forEach((name) => {
    it(`shows and hides the ${name} password`, () => {
      if (name === "register") openTab("Inscription");

      cy.get(`#${name}-password`).type(PASSWORD).should("have.attr", "type", "password");
      form().contains("button", "Afficher").click();
      cy.get(`#${name}-password`).should("have.attr", "type", "text").and("have.value", PASSWORD);
      form().contains("button", "Masquer").click();
      cy.get(`#${name}-password`).should("have.attr", "type", "password");
    });
  });
});
