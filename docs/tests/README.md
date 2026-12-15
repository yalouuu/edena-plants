# Test plan

## Strategy

| Level | Tool | What it proves |
| --- | --- | --- |
| Static analysis | PHPStan level 8, ESLint, oxlint | Wrong types, unused code, common mistakes |
| API and business rules | PHPUnit, with a real MySQL database | Each rule, each refusal, each access right |
| User journeys | Cypress, in a real browser | What a customer or an administrator can do on screen |
| Accessibility | axe-core inside Cypress, phone and desktop | WCAG 2.2 AA rules, and AAA contrast |
| Production version | `scripts/smoke-test.sh` | The Docker images start and the private parts stay closed |

Cypress answers the API requests with data recorded from the real API (`cypress/fixtures`). The
front end tests are therefore fast and stable, and the API has its own tests. The other side of
this choice: after a change of an API answer, the fixtures must be recorded again.

Each PHPUnit test runs in a transaction that is rolled back: the order of the tests does not matter.

## Run the tests

| Command | Folder | Content |
| --- | --- | --- |
| `composer test` | `backend/` | PHPUnit |
| `composer stan` and `composer lint` | `backend/` | Static analysis and coding standard |
| `npm run test:e2e` | `frontend/` | Cypress on the built website |
| `npm run lint` | `frontend/` | Static analysis |
| `scripts/smoke-test.sh <address>` | root | Deployed website |

GitHub Actions runs all of them for each pull request, with `composer audit` and `npm audit`.

## Scenarios

| # | Feature | Scenario | Expected result | Automated in |
| --- | --- | --- | --- | --- |
| 1 | Catalogue | Filter by species and variety, sort, search | Matching plants, and the filters stay in the address | `catalogue.cy.js`, `CatalogueTest` |
| 2 | Catalogue | Open a hidden plant (acclimating or archived) | 404 page | `CatalogueTest` |
| 3 | Registration | Weak password, email already used, different confirmation | Message under the field, no account | `auth-forms.cy.js`, `RegistrationTest` |
| 4 | Login | Five wrong passwords, then the right one | Refused for one minute | `AuthenticationTest` |
| 5 | Session | Invalid or expired session | The visitor still sees the shop and can log in | `AuthenticationTest`, `session.cy.js` |
| 6 | Cart | Add more units than the stock | The quantity stops at the stock | `cart.cy.js` |
| 7 | Order | Order more units than the stock, with other plants in the cart | The whole order is refused, no stock changes | `OrderTest` |
| 8 | Order | Place an order | The API computes the total from the prices of the database | `OrderTest` |
| 9 | Orders | Read the order of another customer | 404 | `OrderTest` |
| 10 | Account | Delete the account | Personal data erased, refused while an order is open | `AccountTest`, `account.cy.js` |
| 11 | Contact | More than five messages in one hour | Refused | `ContactTest` |
| 12 | Back office | Any back office address as a visitor or a customer | 401 or 403 | `AdminPlantTest`, `AdminBackOfficeTest` |
| 13 | Back office | Create a plant, then add a photo | The plant is saved and the photo form appears | `admin-plants.cy.js`, `AdminPlantTest` |
| 14 | Back office | Upload a script renamed as a photo, or an SVG | Refused | `AdminPlantTest` |
| 15 | Back office | Cancel an order twice | The plants return to the stock once | `AdminBackOfficeTest` |
| 16 | Back office | Ban a customer who is logged in | Their session ends at once | `AuthenticationTest` |
| 17 | Accessibility | Each page, phone and desktop | No violation | `accessibility.cy.js` |
| 18 | Layout | Page still loading on a phone | The footer does not jump | `layout.cy.js` |

## Checked by hand

| Check | Result on 2026-12-15 |
| --- | --- |
| Eight orders sent at the same time for the last plant, three times | One accepted and seven refused each time, final stock 0 |
| 5.6 MB phone photo sent from the back office | Accepted, straightened, saved as a 311 KB WebP |
| Backup, deletion of the plants, restoration on the production version | Everything is back |

## Not covered

- Other browsers: the automated tests run in Electron, which uses the Chromium engine. Safari and
  Firefox must be tried by hand.
- A real screen reader. axe-core finds the technical mistakes, not a confusing reading order.
- The complete journey with the front end and the API together is tried by hand, not automated.
