const save = () => cy.contains("button", /^Enregistrer$/);

describe("Back office: plants", () => {
  beforeEach(() => cy.stubBackOffice());

  it("lists every plant, with filters", () => {
    cy.visitAs("admin", "/admin/plantes");
    cy.wait("@adminPlants");
    cy.get("tbody tr").should("have.length", 5);

    cy.contains("label", "Statut").find("select").select("En acclimatation (cachée)");
    cy.wait("@adminPlants").its("request.query").should("include", { status: "acclimating" });
    cy.get('input[type="search"]').type("velvet{enter}");
    cy.wait("@adminPlants")
      .its("request.query")
      .should("include", { status: "acclimating", search: "velvet" });
  });

  it("creates a plant, then offers to add photos", () => {
    cy.fixture("admin-plant.json").then((plant) => {
      cy.intercept("POST", "/api/admin/plants", { statusCode: 201, body: plant }).as("creation");
    });
    cy.visitAs("admin", "/admin/plantes/nouvelle");
    cy.get("main").should("contain.text", "Enregistrez la plante pour lui ajouter des photos.");
    cy.get("#plant-variety").select("Monstera Starlight");
    cy.get("#plant-summary").type("Jeune plant vigoureux.");
    cy.get("#plant-price").type("39,90");
    cy.get("#plant-size").type("15");
    cy.get("#plant-stock").type("8");
    save().click();

    cy.wait("@creation").its("request.body").should("deep.equal", {
      varietyId: 3,
      status: "acclimating",
      // The comma of a French keyboard is converted.
      price: "39.90",
      sizeCm: 15,
      stock: 8,
      summary: "Jeune plant vigoureux.",
    });
    cy.location("pathname").should("eq", "/admin/plantes/1");
    cy.get("main").should("contain.text", "La plante est enregistrée.");
    cy.contains("button", "Ajouter la photo").should("exist");
  });

  it("refuses an empty stock instead of saving 0", () => {
    cy.intercept("PUT", "/api/admin/plants/1", cy.spy().as("update"));
    cy.visitAs("admin", "/admin/plantes/1");
    cy.get("#plant-stock").clear();
    save().click();

    cy.get("#plant-stock-error").should("have.text", "Saisissez un nombre entier.");
    cy.get("@update").should("not.have.been.called");
  });

  it("creates a variety without leaving the form", () => {
    cy.intercept("POST", "/api/admin/varieties", (request) => {
      request.reply(201, { id: 99, ...request.body, species: { id: 9, name: "Philodendron" } });
    }).as("variety");
    cy.visitAs("admin", "/admin/plantes/nouvelle");
    cy.contains("button", "Nouvelle variété").click();
    cy.get("#variety-name").type("Pink Princess");
    cy.get("#variety-species").type("Philodendron");
    cy.get("#variety-description").type("Feuillage rose et vert.");
    cy.fixture("admin-varieties.json").then((varieties) => {
      const added = { id: 99, name: "Pink Princess", species: { id: 9, name: "Philodendron" } };
      cy.intercept("GET", "/api/admin/varieties", [...varieties, added]);
    });
    cy.contains("dialog button", "Enregistrer la variété").click();

    cy.wait("@variety").its("request.body.species").should("eq", "Philodendron");
    cy.get("dialog[open]").should("not.exist");
    cy.get("#plant-variety").find("option:selected").should("contain.text", "Pink Princess");
  });

  it("sends a photo with its description", () => {
    cy.fixture("admin-plant.json").then((plant) => {
      cy.intercept("POST", "/api/admin/plants/1/photos", {
        statusCode: 201,
        body: {
          ...plant,
          photos: [...plant.photos, { id: 99, path: "/favicon.png", altText: "Nouvelle feuille" }],
        },
      }).as("upload");
    });
    cy.visitAs("admin", "/admin/plantes/1");
    cy.get('input[type="file"]').selectFile("cypress/fixtures/leaf.webp");
    cy.get("#photo-alt").type("Nouvelle feuille");
    cy.contains("button", "Ajouter la photo").click();

    cy.wait("@upload")
      .its("request.headers.content-type")
      .should("match", /^multipart\/form-data; boundary=/);
    cy.get('img[alt="Nouvelle feuille"]').should("exist");
    cy.get("#photo-alt").should("have.value", "");
  });

  it("refuses a file that is not a photo before sending it", () => {
    cy.visitAs("admin", "/admin/plantes/1");
    cy.get('input[type="file"]').selectFile({
      contents: Cypress.Buffer.from("<?php echo 1;"),
      fileName: "photo.php",
      mimeType: "application/x-php",
    });
    cy.contains("button", "Ajouter la photo").click();

    cy.get('main [role="alert"]').should("contain.text", "Formats acceptés : JPEG, PNG et WebP.");
  });

  it("removes a photo after a confirmation", () => {
    cy.intercept("DELETE", "/api/admin/photos/*", { statusCode: 204 }).as("deletion");
    cy.visitAs("admin", "/admin/plantes/1");
    cy.get('[aria-label^="Supprimer la photo"]').should("have.length", 2).first().click();
    cy.contains("dialog[open] button", "Supprimer").click();

    cy.wait("@deletion");
    cy.get('[aria-label^="Supprimer la photo"]').should("have.length", 1);
  });

  it("explains why an ordered plant cannot be deleted", () => {
    cy.intercept("DELETE", "/api/admin/plants/1", {
      statusCode: 409,
      body: { detail: "Cette plante apparaît dans une commande. Archivez-la." },
    });
    cy.visitAs("admin", "/admin/plantes/1");
    cy.get("#plant-stock").parents("form").contains("button", "Supprimer").click();
    cy.contains("dialog[open] button", "Supprimer").click();

    cy.get("dialog[open]").should("contain.text", "Archivez-la.");
  });
});
