describe("Catalogue", () => {
  beforeEach(() => cy.stubCatalogue());

  it("lists the available plants with their price", () => {
    cy.visit("/boutique");

    cy.wait("@plants").its("request.query").should("include", { status: "available" });
    cy.get("article").should("have.length", 3);
    cy.get("article")
      .first()
      .should("contain.text", "Monstera Starlight")
      .and("contain.text", "39,99");
  });

  it("gives every photo the same height, whatever its format", () => {
    cy.visit("/boutique");

    cy.get("article img").should("have.length", 3);
    cy.get("article img").then(($images) => {
      const ratios = [...$images].map((image) => image.clientWidth / image.clientHeight);
      ratios.forEach((ratio) => expect(ratio).to.be.closeTo(1.6, 0.02));
    });
  });

  it("only lists pre-orders on the pre-order page", () => {
    cy.visit("/precommande");

    cy.wait("@plants").its("request.query").should("include", { status: "pre_order" });
    cy.get("main h1").should("have.text", "Les plantes en précommande");
  });

  it("keeps the filters in the address", () => {
    cy.visit("/boutique");
    cy.wait("@plants");
    cy.contains("label", "Espèce").find("option").should("have.length", 3);

    cy.contains("label", "Espèce").find("select").select("Monstera");
    cy.wait("@plants").its("request.query").should("include", { species: "1" });
    cy.contains("label", "Tri").find("select").select("Prix croissant");
    cy.wait("@plants")
      .its("request.url")
      .then(decodeURIComponent)
      .should("include", "order[price]=asc");

    cy.location("search").should("include", "species=1").and("include", "sort=cheapest");
    cy.go("back");
    cy.location("search").should("not.include", "sort=");
  });

  it("only offers the varieties of the chosen species", () => {
    cy.visit("/boutique?species=2");

    cy.contains("label", "Variété")
      .find("option")
      .should("have.length", 2)
      .last()
      .should("contain.text", "Alocasia");
  });

  it("searches by name", () => {
    cy.visit("/boutique");
    cy.wait("@plants");
    cy.get("#plant-search").type("  white {enter}");

    cy.wait("@plants").its("request.query").should("include", { search: "white" });
  });

  it("explains an empty result", () => {
    cy.intercept("GET", "/api/plants?*", { body: { member: [], totalItems: 0 } });
    cy.visit("/boutique?search=cactus");

    cy.get("main").should("contain.text", "Aucune plante ne correspond à votre recherche.");
  });

  it("splits long lists into pages", () => {
    cy.fixture("plants.json").then((page) => {
      cy.intercept("GET", "/api/plants?*", { ...page, totalItems: 30 }).as("page");
    });
    cy.visit("/boutique");
    cy.get('[aria-label="Pagination"]').should("contain.text", "Page 1 sur 3");
    cy.contains("button", "Précédent").should("be.disabled");
    cy.contains("button", "Suivant").click();

    cy.location("search").should("include", "page=2");
    cy.get('[aria-label="Pagination"]').should("contain.text", "Page 2 sur 3");
  });

  it("offers to retry after a failure", () => {
    cy.intercept({ method: "GET", url: "/api/plants?*", times: 1 }, { statusCode: 503 });
    cy.visit("/boutique");
    cy.get('main [role="alert"]').should("contain.text", "Une erreur est survenue");

    cy.contains("button", "Réessayer").click();
    cy.get("article").should("have.length", 3);
  });
});

describe("Plant page", () => {
  it("opens from the shop and shows the details", () => {
    cy.stubCatalogue();
    cy.visit("/boutique");
    cy.get("article a").first().click();

    cy.location("pathname").should("eq", "/plantes/1");
    cy.get("main h1").should("have.text", "Monstera Starlight");
    cy.title().should("eq", "Monstera Starlight | Edena Plants");
    cy.get("main").should("contain.text", "15 cm").and("contain.text", "En stock");
  });

  it("switches between the photos", () => {
    cy.intercept("GET", "/api/plants/1", { fixture: "plant.json" });
    cy.visit("/plantes/1");
    cy.get('[aria-label="Afficher la photo 2 sur 2"]').click();

    cy.get('[aria-label="Afficher la photo 2 sur 2"]').should("have.attr", "aria-pressed", "true");
    cy.get("main img").first().should("have.attr", "src").and("include", "starlight-large");
  });

  it("warns about the last plants", () => {
    cy.fixture("plant.json").then((plant) => {
      cy.intercept("GET", "/api/plants/1", { ...plant, stock: 2 });
    });
    cy.visit("/plantes/1");

    cy.get("main").should("contain.text", "Plus que 2 en stock");
  });

  it("never runs HTML found in a description", () => {
    cy.fixture("plant.json").then((plant) => {
      plant.variety.description = '<img src="x" onerror="window.hacked = true">';
      cy.intercept("GET", "/api/plants/1", plant);
    });
    cy.visit("/plantes/1");

    cy.get("main").should("contain.text", "<img src=");
    cy.window().its("hacked").should("be.undefined");
  });

  ["/plantes/999", "/plantes/abc"].forEach((path) => {
    it(`shows the not found page for ${path}`, () => {
      cy.intercept("GET", "/api/plants/999", { statusCode: 404, body: {} });
      cy.visit(path);

      cy.get("main").should("contain.text", "introuvable");
    });
  });
});
