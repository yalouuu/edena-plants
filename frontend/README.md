# Edena Plants front end

Vue 3 single page application, built with Vite, Tailwind CSS 4 and daisyUI 5.

| Command | Purpose |
| --- | --- |
| `npm run dev` | Development server on <http://localhost:5173> |
| `npm run build` | Production build in `dist/` |
| `npm run lint` | Check the code with oxlint and ESLint |
| `npm run fix` | Fix what can be fixed automatically |
| `npm run test:e2e` | Build, then run the Cypress tests |
| `npm run cypress:open` | Open Cypress (start the development server first) |

## Structure

| Folder | Content |
| --- | --- |
| `src/views` | One component per page |
| `src/components` | Reusable components, grouped by feature |
| `src/router` | Routes and page titles |
| `src/utils` | Functions without any interface |
| `src/assets/main.css` | Brand theme: colours, fonts and shared classes |
| `cypress/e2e` | End-to-end tests |

## Conventions

- Text shown to visitors is in French. Code, comments and tests are in English.
- Custom CSS stays inside a `@layer`: unlayered rules override every Tailwind utility.
- `/api` and `/uploads` are forwarded to the Symfony API (`API_URL`, port 8001 by default).
- Each page must pass the axe audit in `cypress/e2e/accessibility.cy.js`, AAA contrast included.
