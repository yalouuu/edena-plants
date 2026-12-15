# Front end audit

Made on 2026-12-15 with Lighthouse 13.8.0 on the production version (`compose.prod.yaml`), on a
computer. Each page was measured three times and the table shows the median run. The mobile figures
simulate a mid-range phone on a slow 4G network.

## Results

| Page | Device | Performance | Accessibility | Best practices | SEO | LCP | CLS |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Home | Mobile | 99 | 100 | 100 | 100 | 2.18 s | 0.004 |
| Shop | Mobile | 98 | 100 | 100 | 100 | 2.46 s | 0.000 |
| Plant | Mobile | 100 | 100 | 100 | 100 | 1.68 s | 0.000 |
| Care tips | Mobile | 99 | 100 | 100 | 100 | 2.08 s | 0.034 |
| Contact | Mobile | 100 | 100 | 100 | 100 | 1.88 s | 0.000 |
| Login | Mobile | 99 | 100 | 100 | 100 | 2.27 s | 0.000 |
| Home | Desktop | 100 | 100 | 100 | 100 | 0.48 s | 0.000 |
| Shop | Desktop | 100 | 100 | 100 | 100 | 0.44 s | 0.000 |
| Plant | Desktop | 100 | 100 | 100 | 100 | 0.41 s | 0.000 |
| Care tips | Desktop | 100 | 100 | 100 | 100 | 0.52 s | 0.019 |
| Contact | Desktop | 100 | 100 | 100 | 100 | 0.57 s | 0.000 |
| Login | Desktop | 100 | 100 | 100 | 100 | 0.46 s | 0.000 |

LCP is the time before the main content is displayed (goal: less than 2.5 s). CLS measures how much
the page moves while it loads (goal: less than 0.1).

## Problems found and fixed

| Problem | Before | Correction | After |
| --- | --- | --- | --- |
| The footer appeared first, then jumped down when the content arrived | CLS up to 0.687, score 76 | The content area is as high as the screen from the start | CLS 0.000 |
| The frame of the care tips changed its width after loading | CLS 0.206 on desktop | Same frame during the loading | CLS 0.019 |
| Sample photos much larger than their place on screen | Shop: 494 KB, LCP up to 3.75 s | Photos limited to 1200 pixels, samples compressed again | Shop: 245 KB, LCP 2.46 s |
| No `robots.txt`: the server answered with the home page | SEO 92 | File added, personal pages excluded | SEO 100 |

## Accessibility

- axe-core checks every page on phone and desktop in the CI: WCAG 2.0, 2.1 and 2.2 levels A and AA,
  plus the AAA contrast (7:1). No violation.
- The automated tools only find part of the problems. These points were also designed on purpose:
  link to skip the navigation, visible focus, errors linked to their field and announced, text for
  each photo required by the back office, confirmation windows usable with the keyboard, and no
  animation when the visitor asks for reduced motion.

## Limits

- The shop on a phone is close to the LCP goal (2.46 s). Serving a smaller photo to phones
  (`srcset`) is the next improvement.
- The figures come from a local server. They must be measured again on the public address.
- The pages are built in the browser. Search engines that do not run JavaScript only see the title
  and the description.
