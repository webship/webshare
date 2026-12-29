# Testing

Webshare ships a webship-js BDD suite (Playwright + Cucumber) that runs
against the Drupal Standard profile:

| Flavour          | Profile                      | Theme    | Feature folder                       | Config                     |
| ---------------- | ---------------------------- | -------- | ------------------------------------ | -------------------------- |
| Drupal Standard  | `standard` (Olivero theme)   | Olivero  | `tests/features/drupal/`             | `cucumber.js`              |

**53 scenarios / 310 steps** at the time of writing, all passing.

## Running the Suite Locally

There is a sibling DDEV test site under
`/var/www/html/test/`. Inside that site:

```bash
# Drupal Standard
LAUNCH_URL="http://drupal11webshare.ddev.site:<port>" \
  npx cucumber-js --config cucumber.js
```

The configs are committed in the module repo (`cucumber.js`,
`cucumber.shared.js`) and route artefacts into subfolders:

```
tests/reports/drupal/
tests/screenshots/drupal/
tests/videos/drupal/
```

## Suite Layout

```
tests/
├── features/
│   └── drupal/        # 11 .feature files - Standard / Olivero
├── selectors/
│   ├── webshare.json              # Shared component selectors
│   ├── drupal-olivero.json        # Above/Below block selectors
│   ├── cms-drupal-core-claro.json # Sibling-shared Claro admin
│   └── cms-drupal-cms-gin.json    # Sibling-shared Gin admin
├── step-definitions/
│   └── webshare.steps.js          # Custom steps - pure browser only
├── reports/, screenshots/, videos/  # Run output dirs
└── README.md
```

## Custom Step Definitions

`tests/step-definitions/webshare.steps.js` provides webshare-specific
steps. All steps drive the browser through Playwright - no Drush,
no shell, no PHP scripts. Site provisioning that can't be done via
the UI (Drupal install, Canvas fixtures, page_region seeding) is
handled by the CI `before_script`, not by Cucumber steps.

| Step                                                                              | Purpose                                                  |
| --------------------------------------------------------------------------------- | -------------------------------------------------------- |
| `Given I am a logged in user with the "<role>" user`                              | Logs in via the `users` registry in `cucumber.shared.js` |
| `Given I add testing users`                                                       | Provisions one user per Standard role via /admin/people/create |
| `Given the Webshare Share blocks are placed in the content regions`               | Places `webshare_above` + `webshare_below` blocks (Olivero) |
| `Given I enable all Webshare platforms`                                           | Toggles every platform on via the settings form          |
| `Given I enable only the default Webshare platforms`                              | Resets to `linkedin`, `facebook_share`, `x`              |
| `Given I enable the Webshare platform "<id>"`                                    | Enables one named platform on top of the defaults        |
| `Then the "<name>" element should be visible / hidden / …`                        | Named-selector visibility check                          |
| `Then the "<name>" element should have a count of N`                              | Named-selector count check                               |
| `Then the "<name>" element should have class "<cls>"`                             | Named-selector class check                               |
| `Then the "<name>" element should contain text "<txt>"`                           | Named-selector text-contains check                       |
| `When I click [on] [the] "<name>" element`                                        | Click with JS-click fallback for Gin's sticky bar        |
| `Then I should see a "<label>" field`                                             | Form-field visibility by label                           |
| `Then I should see the button "<text>"`                                           | Button visibility by accessible name                     |

The `the "<name>" element …` steps look up `<name>` in
`world.__selectorsCss` (the registry hydrated from
`tests/selectors/*.json`) and **throw with a list of registered
names** when the name is unknown. This makes typos surface as
actionable errors rather than silent CSS-as-string mismatches.

## Named Selectors

281 named selectors are registered across the 5 JSON files. The naming
convention:

- `share <part>` - component piece (no theme prefix). E.g.
  `share rail`, `share item linkedin`, `share native button`.
- `above|below share <part>` - Olivero/Standard block-scoped variant.
- `header|footer share <part>` - Mercury/Canvas region-scoped variant.
- `webshare admin <part>` - admin form selectors.

Every assertion in every `.feature` file uses these names - no raw CSS
appears in scenario lines.

## CI

`.gitlab-ci.yml` defines one browser-test job:

| Job                      | Core | Modules              | Features                 |
| ------------------------ | ---- | -------------------- | ------------------------ |
| `webship-js-drupal-core` | 12   | `webshare`, `canvas` | `tests/features/drupal/` |

It builds on the composer job's Drupal 12 and PHP 8.6, installs the Standard
profile with `tests/scripts/dr-install.php` (Drupal 12 has no Drush), installs
Node and Playwright Chromium, then runs the cucumber-js suite. It enables
Drupal Canvas and seeds the Canvas page, content_template and blog node the
`@canvas` scenarios need, and builds its front page from the recipe in
`tests/fixtures/front_page`, because Drupal 12's Standard profile points the
front page at `/admin/welcome` and installs no content types. Olivero comes
from its contrib release, since it left core in Drupal 12. Drupal 11.5 is
built on every pipeline as the previous-minor lane of the CI templates.

Plus three validate-stage jobs (cspell / eslint / stylelint) that also
run locally through `npx gitlab-ci-local --file .gitlab-ci-local.yml`.

## Adding a Scenario

1. Edit or create the relevant `.feature` file under
   `tests/features/drupal/`.
2. Use only **named selectors** in `Then the "<name>" element …`
   assertions. If the selector you need doesn't exist, add it to the
   appropriate JSON file under `tests/selectors/` first.
3. Run the suite locally and confirm green.
4. Open a merge request.

For new step phrasings (rare - most things can be expressed with the
existing vocabulary), add them to `webshare.steps.js`. Follow the
"pure browser, no Drush/bash/PHP" rule: any site state your step
needs that can't be set via the UI should be handled by the CI
before_script or a developer-side setup command, not by the step.
