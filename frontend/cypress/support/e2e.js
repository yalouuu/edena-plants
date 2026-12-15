// Loaded before every end-to-end test.

/**
 * Runs the axe accessibility audit on the current page: WCAG 2.2 A and AA, plus the AAA contrast
 * rule because AAA contrast is a goal of the project.
 *
 * Yields one readable line per violation. The assertion stays in the test: Cypress ignores the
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
        .then(({ violations }) =>
          violations.map(
            ({ id, nodes }) => `${id}: ${nodes.map((node) => node.target.join(" ")).join(", ")}`,
          ),
        );
    }),
  ),
);
