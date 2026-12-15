# Back end audit

Made on 2026-12-15 on the production version, with three test accounts (two customers and one
administrator). The list follows the OWASP API Security Top 10 of 2023.

## Security

| Risk | What was tried | Result | Protection |
| --- | --- | --- | --- |
| API1 Access to the objects of others | Read and delete the order, address and conversation of another customer | 404 | The owner is part of the SQL query (`OwnedByUserExtension`) |
| API2 Authentication | Token without signature, token signed with old keys, sixth login attempt | 401 | Signed JWT in an `HttpOnly`, `Secure`, `SameSite=Strict` cookie, hashed passwords, login throttling |
| API3 Access to forbidden fields | Send `roles` and `email` while editing a profile | Ignored | Each address only accepts the fields of its input class |
| API4 Resource consumption | 100,000 plants per page, 12 MB photo | 50 plants, 413 | Page limit, size limits, limits for each visitor |
| API5 Access to forbidden functions | Back office addresses as a visitor and as a customer | 401 and 403 | The role is checked on `/api/admin` and on each resource |
| API6 Abuse of a business process | Buy the last plant eight times at once, send many messages | One order, then 429 | Row lock, stock constraint in MySQL, order and contact limits |
| API7 Requests made by the server | None | Not applicable | The API never opens an address given by a user |
| API8 Wrong configuration | Private files, profiler, error details, other websites (CORS) | Nothing exposed | Production image without development tools, security headers, no CORS rule |
| API9 Forgotten addresses | List of all the routes | None unused | One version, documentation generated from the code and hidden in production |
| API10 Third party data | None | Not applicable | No external API yet. To check again with the payment |

Also tried: SQL injection in the search and in the sort (no effect, the queries use parameters),
scripts and SVG files sent as photos (refused: the content is read, then the picture is drawn
again), forged `X-Forwarded-For` header to avoid the limits (ignored).

## Problem found and fixed

A session cookie that was not valid any more blocked the whole website, even the shop and the login
form. An invalid session now gives the same access as no session
([issue 35](https://github.com/yalouuu/edena-plants/issues/35)).

## Performance

100 requests one after the other for each address, on a computer:

| Address | Median | 95% under |
| --- | --- | --- |
| `GET /api/plants` | 7 ms | 8 ms |
| `GET /api/plants/{id}` | 6 ms | 6 ms |
| `GET /api/care_tips` | 5 ms | 6 ms |
| `GET /api/me` | 5 ms | 6 ms |
| `GET /api/admin/orders` | 8 ms | 10 ms |

With 20 visitors at the same time: 477 requests per second, no error. The sample catalogue is small,
so these figures only show that the code has no obvious slowness.

## Code quality

126 PHPUnit tests, PHPStan level 8 without error, and the Symfony coding standard checked by the CI.
`composer audit` and `npm audit` report no known vulnerability.

## Known limits

| Limit | Consequence | Planned answer |
| --- | --- | --- |
| A copied token works until its end (one hour), even after a logout or a new password | Short risk after a theft | Version number in the token, checked against the account |
| The email address is not verified, and a forgotten password cannot be reset | The shop must help the customer by hand | Needs an email service |
| The registration form says when an address is already used | Someone can find out who has an account, 10 tries per hour | Same answer for all, with an email |
| No second factor for the administrator | The password is the only protection | TOTP code for the back office |

## Security watch

- `composer audit` and `npm audit` run for each pull request, so a new vulnerability stops the CI.
- Sources to follow: the security blog of Symfony, the GitHub advisories, the alerts of CERT-FR and the
  publications of OWASP.
