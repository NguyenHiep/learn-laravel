# Laravel 13 upgrade record and original assessment

## Implementation status - 2026-12-05

The owner subsequently authorized implementation, retaining existing screens and
catalog/content, anonymizing personal data, providing an administrator-only QA
account, and enabling **local-only** debugging. The historical review below is
retained for context; its "review only" scope and proposed versions describe the
earlier phase, not the current checkout.

The application now runs on **Laravel 13.45.0 / PHP 8.4.28 / MySQL 8.4**, with
Composer requiring PHP **8.4.1+**. The legacy application structure, route
namespace, customer/admin guards, and two model layers remain. This is a working
local migration, **not approval to deploy the legacy storefront to production**.

Installation, the local QA account, SQL import, test commands and log inspection
are documented in [README.md](README.md), replacing the previous `readme.md`
instructions.

### Optional HTML content encoding

The application can encode free-form content and description fields on writes
and decode them for display. The field map is in `app/Support/HtmlContent.php`;
both model layers use the shared cast, and raw review queries decode explicitly.
Admin textareas escape their values so HTML and existing entities survive edits.

Existing data is not converted automatically. `HTML_CONTENT_ENCODED` remains
`false` until `database/sql/encode_html_content_v1.sql` has been run once
against the intended MySQL database. Follow the maintenance and backup steps in
the README. The script widens mapped columns to `LONGTEXT`; its data updates
are transactional but MySQL schema changes are not. Rollback requires a
verified backup. Encoding preserves formatted HTML; it does not sanitize it.

### Changed files and reasons

| Files | Implemented change |
| --- | --- |
| `composer.json`, `composer.lock` | Resolved and locked the Laravel 13-compatible dependency graph. Removed obsolete helpers, Collective, Fideloper, the abandoned PDF wrapper and redundant standalone Prettus validation; Prettus 4 supplies that validator namespace. |
| `package.json`, `package-lock.json`, `webpack.mix.js`, `gulpfile.js` | Replaced the vulnerable legacy Gulp/Mix dependency tree; the frontend is now built by Vite (see *Vite and Vue 3 frontend migration*). |
| `public/assets/{css,js,manage,fonts}` | Removed the generated Mix bundles and copies; Vite emits fingerprinted files to the git-ignored `public/build`. Static images and plugin scripts still referenced by views remain. |
| `Dockerfile`, `compose.yaml`, `.dockerignore`, `docker/nginx/default.conf`, `docker/php/development.ini` | PHP 8.4-FPM, nginx, MySQL 8.4, Mailpit, Node 24 tools and optional queue worker; separate non-root, no-dev production PHP target. Local ports only. |
| `.env.example`, `.gitignore` | Reproducible local defaults, debug/mail/session settings, Compose project name, and exclusions for generated QA reports, test storage and private OAuth keys. The generated local `.env` remains ignored. |
| `app/Http/Kernel.php`, `app/Http/Middleware/{TrustProxies,VerifyCsrfToken}.php`, `app/Exceptions/Handler.php` | Updated framework middleware/classes, proxy headers and Throwable signatures; permission denial uses HTTP 403. |
| `app/Providers/{AppServiceProvider,AuthServiceProvider,ComposerServiceProvider}.php`, `app/Http/Controllers/BackendController.php` | Removed obsolete Passport route registration; guarded optional dev providers; moved eager settings/media queries into request-scoped lazy execution so Artisan can boot without seeded tables. |
| `app/Entities/Customer.php`, `app/Model/Products.php` | Passport user contract; observer attribute replaces recursive observer registration during model boot. |
| `app/Entities/Post.php`, `app/Model/Posts.php` | Removed nonexistent `post_author` mass-assignment field from both model layers. |
| `app/Http/Controllers/Apis/{ContactController,CustomerController}.php`, `app/Http/Controllers/Auth/RegisterController.php`, `app/Http/Controllers/Manage/{PagesController,PostsController}.php` | Replaced removed legacy helper functions and made nullable arguments explicit. |
| `app/Http/Controllers/Manage/RolesController.php`, `app/Validators/RoleValidator.php` | Validate permission IDs and convert submitted numeric strings to integers; Spatie Permission 8 otherwise treats `"1"` as a permission name. Both create and update are covered. |
| `app/Http/Controllers/Manage/OrdersController.php`, `resources/views/manage/modules/orders/export_invoice_pdf.blade.php` | Direct mPDF integration, in-memory barcode and local asset paths; no filesystem barcode assumptions or internal HTTP asset fetches. |
| `config/{app,cache,database,filesystems,mail,session}.php`, `public/index.php` | Compatible providers/aliases, modern mailer/filesystem/cache configuration, PDO constant and per-session request locking; removed forced raw PHP error display. |
| `resources/views/manage/modules/**` | Replaced 299 Collective form calls across 29 files with Spatie HTML, preserving multipart uploads, CSRF, PATCH spoofing, model values, old input and checkbox/radio state. Affected modules: admins, categories, comments, customers, medias, orders, pages, posts/categories/tags, products/comments, roles, settings and sliders. |
| `resources/views/vendor/laravel-filemanager/list-view.blade.php` | Replaced removed string helper for the supported filemanager release. |
| `resources/views/frontend/theme-phiten/{template,checkout/cart,checkout/index,customers/profile,products/detail}.blade.php` | Page-specific/default Vue mounting is mutually exclusive, avoiding duplicate root instances and lost state. |
| `resources/views/frontend/theme-phiten/checkout/_includes/{shipping,confirm}.blade.php` | Existing working next/back controls remain visible on mobile; the legacy mobile-only duplicate was hidden by the theme CSS. No redesign. |
| `public/manages/assets/js/datatable.js` | Stop action clicks bubbling into row navigation for AJAX-created rows; browser QA reproduced mobile deletion navigating to the now-deleted edit page. |
| `database/migrations/2016_06_01_00000{1,2,3,4}_*.php`, `database/migrations/2024_06_01_000001_create_oauth_device_codes_table.php` | Published the currently supported Passport schema. This fixture had no existing OAuth clients/tokens. |
| `database/migrations/2026_01_01_000001_reconcile_legacy_sql_schema.php` | Conditional forward reconciliation for settings JSON, guest order customer ID and geography/translation tables; safely refuses destructive rollback. |
| `database/seeds/{DatabaseSeeder,PermissionsTableSeeder,DevQaSeeder}.php` | Namespaced reusable permissions seeder and a destructive, local/testing-only fixture builder. Not part of normal installation. |
| `database/sql/learn_laravel13_dev.sql`, `storage/app/public/fixtures/{product,banner,logo}.svg`, `storage/app/.gitignore` | Standalone sanitized development import, synthetic geography/order/admin and placeholder media. Original SQL files remain untouched. |
| `routes/web.php`, `tests/{TestCase,ExampleTest,MigrationTest}.php`, `phpunit.xml` | Database-aware `/up` endpoint and current PHPUnit regression coverage, isolated test database and explicit testing environment. |
| `playwright.config.js`, `tests/e2e/migration.spec.js` | Desktop/mobile browser flows, screenshots, failure traces and reports; deterministic local-only third-party isolation. |
| `README.md`, `upgrade.md` | Current installation, QA credentials, evidence, change record and remaining release gates. |

The pre-existing six generated asset edits and `composer.2222lock` were preserved.
The asset build was run against an isolated copy, not over those edits. No commit,
push or branch switch was performed. On case-insensitive filesystems, record the
README case-only rename when preparing a future commit.

### Vite and Vue 3 frontend migration

Following the [Laravel Vite guide](https://laravel.com/docs/vite), the
Mix/concatenation build was replaced with Vite 8 and `laravel-vite-plugin`. The
storefront moved from Vue 2 to Vue 3.

| Files | Change |
| --- | --- |
| `vite.config.mjs` | Three Laravel entries (storefront, admin, admin login), `@theme`/`@manage` aliases, Vue esm-bundler build, Docker dev-server/HMR env and Lightning CSS error recovery for legacy IE CSS hacks. `.mjs` keeps the package CommonJS for Playwright. |
| `scripts/vite-classic-scripts.mjs`, `resources/js/shared/{run-classic-script,jquery-global}.js` | `import 'x.js?classic'` runs a legacy plugin as a classic global script in the original bundle order. A leading `'use strict'` is stripped because it was inert inside the old concatenated bundle. |
| `resources/js/{storefront,admin,admin-login}.js`, `resources/js/admin/*`, `resources/js/storefront/*` | ES-module entries; the Vue 3 app/mixin (`StorefrontApp.mount`), `formatPrice` (replaces the Vue 2 filter), the vee-validate compatible validation layer, toastr setup and tinymce config. |
| `resources/sass/{storefront,admin,admin-login}.scss` | CSS entries matching the former bundles; Vite rebases and fingerprints `url()` assets. |
| `resources/views/frontend/theme-phiten/**` | `@vite` in the layout; page Vue blocks became `<script type="module">StorefrontApp.mount({...})`, with `data` as a function and `| formatPrice` replaced by `formatPrice()`. Local plugin scripts are `defer`, and inline scripts that depend on them are `type="module"`, so document order is preserved. The flash alert uses `@json`. |
| `resources/views/manage/**` | `@vite` in the admin header and login page; plugin scripts `defer`; inline dependent scripts are `type="module"`; tinymce is initialized from the module config. Flash and validation messages are escaped with `e()`. |
| `resources/views/manage/modules/orders/export_invoice_pdf.blade.php` | mPDF links the Metronic CSS files directly; the removed bundle is no longer used. |
| `public/manages/assets/layouts/layout/css/{custom.min,themes/darkblue}.css` | Fixed image URLs that only resolved through the removed `/assets/manage/img` copy (sidebar toggler, ajax loader). |
| `Dockerfile`, `compose.yaml`, `.gitignore`, `.dockerignore` | The `assets-build` stage builds `public/build` into the production image; the Compose `assets` service runs the dev server on `127.0.0.1:5173` (exec'd so `public/hot` is cleaned up); `public/build` and `public/hot` are ignored. |
| `tests/e2e/migration.spec.js` | The admin test also fails on page errors or same-origin 404s and asserts the admin jQuery version. |
| `resources/assets/**`, `scripts/build-assets.cjs` | Removed the unused Mix sources and the interim concatenation builder. |

Decisions and limits:

- **jQuery:** the storefront keeps npm jQuery 3, as the old storefront bundle
  did. The admin keeps Metronic's jQuery **1.11.3**, as the old admin bundle did.
  Loading jQuery 3 there broke Metronic (`e.indexOf is not a function`,
  `getClientRects`).
- **Pre-existing reference:** the `owl.video.play.png` reference in the Owl
  carousel CSS was already broken and is left for runtime resolution.
- **Run the build first:** `public/build` must exist (`npm run build`) before
  pages render; otherwise Laravel raises a missing Vite manifest error.
- **npm warnings:** the `allowScripts` warnings for `@parcel/watcher` and
  `fsevents` are informational. Both are optional, prebuilt dependencies.
- **Validation:** the Playwright suite passed 12/12 (desktop and mobile). A
  manual sweep of the storefront and of all admin list/create/edit pages, plus
  media and the filemanager, found no page errors and no local 404s. Vue
  validation, cart, checkout and price formatting were checked interactively.

### Vietnamese geography for checkout

The checkout province select only offered a synthetic "Demo City", so a real
Tỉnh could not be chosen. This was a data gap, not a framework regression. The
legacy patch SQL creates empty geography tables.

| File | Change |
| --- | --- |
| `database/sql/geography_vn_v1.sql` | New idempotent import containing 34 provinces (`locations`) and 3,321 wards/communes (`provinces`) with `vi`/`en` translations. It uses the 07/2025 two-level structure from `https://provinces.open-api.vn/api/v2/?depth=2`. Row `id` and `code` are the official codes, and `provinces.location_id` is the province code. Ward slugs append the code because 8 commune pairs differ only by tone marks. The import clears customer city/ward values that no longer match. |
| `app/Repositories/{Location,Province}RepositoryEloquent.php` | Provinces are ordered by official code and wards by name. |
| `resources/views/frontend/theme-phiten/checkout/_includes/{_shipping-buyer,_shipping-receiver,confirm}.blade.php`, `customers/profile.blade.php` | Labels changed from Bang/Tỉnh and Quận/huyện to Tỉnh/Thành phố and Phường/Xã. |
| `database/seeds/DevQaSeeder.php` | Demo geography is inserted only when `locations` is empty, so it no longer overwrites Hà Nội (code 1). |
| `tests/e2e/migration.spec.js` | Checkout asserts 34 provinces, loads the wards for Hà Nội and checks the confirmation names. The route stub now allows the Vite dev-server origin from `public/hot`. Product tests wait for Vue to mount, so the suite also passes while `npm run dev` is running. |

Known limitation (pre-existing): orders store only the free-text address, and the
selected province/ward is not persisted on `deliveries`.

### SQL import and compatibility

`database/sql/learn_laravel13_dev.sql` contains current schema **and migration
history**, not just data. Import into an **empty** database, then run migrations.
There are no `DROP TABLE` statements. Do not layer this fixture over an existing
installation or replay the malformed legacy SQL patch chain.

The fixture retains **59 products, 4 original categories and 13 posts**. Fourteen
user rows are retained in anonymized form, with only the development administrator
active; there are **zero customers**, 65 permissions and one synthetic invoice
order. Personal contacts, prior transactions, SMTP secrets and stale tokens are
removed. Demo city/district records and local images make checkout and rendering
testable without original uploads. Import `geography_vn_v1.sql` afterwards to
replace the demo geography with real Vietnamese provinces and wards.

All **42 Eloquent models** across `app/Entities` and `app/Model` were compared
against the imported schema: every declared fillable field has a database
column. This checks the model/schema contract, not every possible SQL query or
production data shape. Legacy imports with populated Passport tables need a
separate migration rehearsal; do not infer safety from this empty-OAuth fixture.

### Verified defects addressed

- Laravel 13 boot recursion from registering the product observer inside model
  boot; moved to the framework observer attribute.
- Eager database reads during Composer/Artisan startup; made request-scoped.
- Removed helpers, middleware/provider names and package APIs; updated their
  direct call sites.
- Collective replacement differences in input types, model/old input,
  radio/checkbox selection and method spoofing; verified rendered forms and CRUD.
- Spatie Permission treating posted string IDs as names; validated and normalized
  IDs before synchronization.
- PDF barcode/file path incompatibilities; generate bytes in memory and render a
  real inline PDF using local assets.
- Cart data lost during concurrent PHP-FPM requests; reproduced conflicting
  session writes and enabled framework session locking. Use a shared lock store
  for multiple hosts, not the local file default. A later run exposed an
  intermittent lock-directory creation failure on the Docker bind mount.
  App/queue cache now lives in a shared named volume; tests inherit their isolated
  array cache for locking. Browser QA also rejects background HTTP 5xx responses.
- Duplicate Vue roots, hidden mobile checkout controls and admin action clicks
  bubbling into row navigation. The latter two were existing UX problems exposed
  by the expanded browser flows, not necessarily caused by Laravel 13.

### Validation record

The retained test commands and results are reproducible from README instructions.

- Composer manifest/lock validation, platform requirements and dependency audit
  pass; the Composer audit reports no vulnerability advisories.
- Artisan route enumeration and Blade compilation pass; compiled views pass PHP
  syntax checks.
- PHPUnit: **12 tests, 87 assertions**, covering guards/permissions, admin and
  storefront screens, DataTables, form state, upload/thumbnail generation, role
  assignment, checkout persistence and actual PDF output.
- Playwright: **10/10 passed**, five complete scenarios each at desktop
  1440x1000 and mobile 390x844, including visible mobile checkout controls and
  background HTTP 5xx checks. Home screenshots were inspected at both sizes.
- Concurrent session-lock probe: **100/100 cart reads returned HTTP 200**, using
  ten fresh sessions and ten parallel reads per session. The closing PHP/browser
  run and concurrency probe produced **zero new application log lines**.
- Standalone SQL imported successfully into a new disposable database; migrations
  reported `Nothing to migrate`, and counts were 59 products, 13 posts, zero
  customers and one order. The verification database was removed afterward.
- Clean `npm ci` plus `npm run build` (Vite) pass under Node 24 in the Compose
  `assets` container and on host Node 26. The Vite dev server and HMR work on
  the host and in Compose, and `public/hot` is removed on stop.
- The non-root production image builds and boots without development dependencies:
  Laravel 13.45.0, environment `production`, `debug=false`, Debugbar absent.
- The database health endpoint responds `{"status":"ok"}`. Mailpit captures actual
  local checkout confirmation messages.

### Remaining release gates and limitations

The npm dependency graph passes `npm audit` with **zero reported
vulnerabilities**. The storefront now runs Vue 3 and npm jQuery 3 under Vite.
This does not certify separately vendored libraries. The legacy Bootstrap 3,
Metronic theme and jQuery plugins, including the admin's jQuery 1.11.3, remain
release gates for a browser-library inventory.

External reCAPTCHA, analytics, fonts, social login, live payment/shipping services
and populated Passport client/token flows are not certified. No customer QA
account was requested. Missing source media uses development placeholders.
Legacy payment instructions embedded in PHP source were not part of SQL
anonymization and must not be used for real payments.

Compose intentionally enables local debug and captures mail. Production must
disable debug, exclude the QA dataset/account, rotate secrets, provide durable
storage/TLS/workers, rehearse the forward database migration and verify a backup
restore. The reconciliation migration cannot safely reverse legacy data/schema
changes.

---

## Archived pre-implementation assessment

Reviewed on **2026-12-05**.

**Decision: proceed with a staged upgrade, not a direct version-number change.**
The application can run on its legacy dependencies, and a replacement Laravel 13
dependency graph resolves. However, the database bootstrap, tests, third-party
integrations, and incomplete QA fixtures need work before release.

## 1. Agreed scope and change record

The owner confirmed:

- This pass produces a review and `upgrade.md` only; no framework upgrade or
  repository Docker implementation yet.
- SQL verification may use an isolated local Docker database.
- Preserve current screens, URLs, behavior, and UX; defer UI redesign.

**Repository file added by this pass: `upgrade.md`.** Application code,
manifests, migrations, SQL files, and existing compiled assets were not changed.
No branch switch, commit, or push was performed.

The checkout already had a deleted `composer.lock`, untracked
`composer.2222lock` and `package-lock.json`, and six modified compiled CSS/JS
files. These changes were preserved. Do not overwrite them during implementation
without first agreeing which dependency and asset state is authoritative.

Temporary Dockerfiles, Compose configuration, dependency probes, copied source,
logs, and screenshots were kept in this review session's artifact directory,
not added to the repository. Temporary QA containers and their disposable
database were removed after the review.

## 2. Current architecture and target

| Area | Evidence / current state | Proposed target |
| --- | --- | --- |
| Framework | `composer.json:12` requires `^6.2`; the alternate lock and restored runtime report **6.20.26**. The branch name mentioning 8.x is not the installed version. | `laravel/framework:^13.0`, with an exact committed lock after implementation approval. |
| PHP | Manifest requires `^7.2`; baseline reproduced on PHP **7.4.33**. Local host PHP **8.5.10** does not satisfy that manifest. | Latest maintained PHP **8.4.x**, minimum **8.4.1** for the candidate graph below. Laravel 13 itself requires only PHP 8.3+. |
| Application | Blade storefront and administration, repositories, transformers, custom DataTables, queued mail, uploads, invoices, CAPTCHA, and Passport. Both `app/Entities/` and `app/Model/` remain in use. | Retain architecture initially; avoid a simultaneous model/repository rewrite. |
| Authentication | Customer `web` guard, admin `user` guard, Passport `api` guard; separate password brokers in `config/auth.php`. | Preserve guards, permissions, session behavior, and existing login modals. |
| Frontend | Mix 4 concatenates checked-in theme assets. Bootstrap 3, jQuery, Vue 2, and custom scripts drive current screens. | Keep visual and DOM contracts; modernize build tooling separately from UI libraries. |
| Database | MySQL 5.7.26 dump header, 32 application migration files, four SQL files. | MySQL **8.4 LTS** candidate; import/migration smoke checks succeeded on **8.4.13** with the explicit patch recovery below. Confirm production engine before rollout. |
| DevOps | No project Dockerfile or Compose configuration found. | Dockerfile plus Compose for reproducible PHP, database, assets, mail capture, queue, and browser QA. |
| Tests | Two legacy test files; namespace/autoload mismatch and obsolete browser-test API. | PHPUnit 12 feature/unit tests plus Playwright regression tests. |

Laravel 13 was released on March 17, 2026; its documented supported PHP range
is 8.3-8.5. Do not interpret the official 12-to-13 upgrade guide's short estimate
as an estimate for this Laravel 6 application.

## 3. `package.json` compatibility

Npm packages do not normally constrain the PHP Laravel version directly.
Compatibility here means Node/build-tool compatibility and preservation of
browser behavior, CSRF headers, AJAX payloads, and asset URLs.

Both existing commands **`npm run development` and `npm run production`
completed successfully** using the installed dependencies on Node **26.13.1**,
inside a copied workspace. This was not a clean `npm ci` reproduction and does
not certify all browser integrations.

### Complete direct dependency inventory

Versions below are from the checkout's untracked `package-lock.json`.

| Package | Declared / resolved | Laravel 13 planning decision |
| --- | --- | --- |
| `axios` | `^0.15.3` / 0.15.3 | No PHP coupling. Plan a tested Axios 1.x migration; preserve CSRF, error handling, and response shapes. Updating npm alone will not update the vendored Axios bundle. |
| `bootstrap-sass` | `^3.3.7` / 3.4.3 | Preserve Bootstrap 3 styling initially. Do not introduce Bootstrap 5 markup/CSS changes during the backend upgrade. Verify whether the unused Sass entry point still needs it. |
| `cross-env` | `^3.2.3` / 3.2.4 | Build-only. Update with the Node/toolchain checkpoint or remove when scripts no longer need it. Current latest 10.1.0 requires Node >=20. |
| `gulp` | `^3.9.1` / 3.9.1 | Not invoked by npm scripts. `gulpfile.js` requires undeclared `laravel-elixir` and `laravel-elixir-vue`; remove the obsolete path after confirming it is unused. |
| `jquery` | `^3.1.1` / 3.8.0 | No PHP coupling. Inventory legacy plugin requirements before changing browser jQuery; do not jump to current 4.x as part of this upgrade. |
| `laravel-mix` | `^4.0.15` / 4.1.4 | Current concatenation build works in this environment. Laravel 13 does not force Vite. A Mix 6 bridge is a smaller optional build change; Vite is a later dedicated checkpoint. |
| `lodash` | `^4.17.4` / 4.18.1 | Retain compatible 4.x behavior and verify the separately vendored file. Remove only after usage analysis. |
| `resolve-url-loader` | `^2.3.1` / 2.3.2 | Webpack-specific. Upgrade alongside Webpack/Mix, or remove with a Vite migration; test font/image URLs. |
| `sass` | `^1.15.2` / 1.108.2 | No Laravel coupling. Current latest requires Node >=20.19.0. Active Mix config concatenates CSS rather than compiling the commented-out Sass entry point. |
| `sass-loader` | `^7.1.0` / 7.3.1 | Keep aligned with the chosen Webpack version. Latest 17.1.1 requires Node >=22.11.0 and Webpack 5; it is not a drop-in for the current build. |
| `standard` | `^12.0.1` / 12.0.1 | Lint-only, not wired into npm scripts. Update independently and scope linting to first-party source, not minified vendor assets. |
| `vue` | `^2.5.17` / 2.7.16 | Vue 2 is EOL. Preserve current Vue 2 behavior during the framework checkpoint; record a separate maintenance/migration decision, not an implicit Vue 3 rewrite. |
| `vue-template-compiler` | `^2.6.8` / 2.7.16 | Currently matches npm Vue exactly. Keep the exact pair if compiling Vue 2 components; Vue 3 uses a different compiler. |
| `vue-resource` | `^1.3.5` / 1.5.3 | Legacy Vue 2 client, referenced in `resources/assets/js/bootstrap.js`. Confirm active use before removing; its CSRF interceptor cannot be silently lost. |

### The browser assets differ from npm

`webpack.mix.js` combines files from `public/theme-phiten/` and
`public/manages/`, not the commented-out `resources/assets/js/app.js` entry.
Observed file headers:

| Runtime asset | Version |
| --- | --- |
| Storefront `vue.js` | 2.6.11 |
| Storefront `axios.min.js` | 0.19.2 |
| Storefront `jquery.js` | 1.12.4 |
| Admin `jquery.min.js` | 1.11.3 |
| Storefront `bootstrap.min.js` | 3.3.7 |

Consequently, changing `package.json` alone will not modernize these screens.
Inventory DataTables, Select2, date pickers, editors, uploaders, CAPTCHA scripts,
and theme plugins as part of the browser dependency work.

Two active CSS inputs have `.cs` instead of `.css`:
`webpack.mix.js:56` and `webpack.mix.js:58`. The corresponding `.css` files exist,
but both builds still reported success. Add asset-input existence checks rather
than treating a successful concatenation build as proof that all CSS is present.

Recommended build baseline: pin a maintained **Node 24 LTS** image and npm
version, then prove clean installs and both builds. That Node target was not
tested in this pass. If Vite is selected later, metadata currently reports
`laravel-vite-plugin` 3.2.1 paired with Vite `^8.0.0`; preserve all copy tasks,
global script order, fonts, CSS URLs, and Blade includes during that conversion.

## 4. Composer dependencies: actual framework blockers

Registry metadata was checked for every direct PHP dependency. These are
candidate constraints, not permission to apply them all at once.

| Current requirement | Laravel 13 candidate / action | Important adaptation |
| --- | --- | --- |
| `laravel/framework:^6.2` | `^13.0` | Apply every intermediate major's upgrade guide. |
| `laravelcollective/html:^6.0` | Remove; use equivalent Blade/HTML | Abandoned; latest 6.4.1 only declares Illuminate through 10. Preserve the 29 templates using `Form::`, including model values, old input, CSRF, and method spoofing. |
| `watson/active:^4.0.0` | `^7.3` | 7.3.0 declares Laravel 13 support; verify active navigation classes. |
| `intervention/image:^2.4` | `^4.4` | Not API-compatible with v2. Replace old provider/facade registrations and adapt any direct image integration; validate upload/crop/resize with filemanager and CAPTCHA. |
| `guzzlehttp/guzzle:^6.3` | `^7.17` | Preserve shipping-client requests, exceptions, timeouts, and JSON handling. Do not pick latest 8.x just because it exists. |
| `doctrine/dbal:^2.5` | Remove root requirement when native schema operations suffice | Retain an appropriate version only while an intermediate framework or real call site requires it; transitive use may remain. |
| `unisharp/laravel-filemanager:^2.0.1` | `^2.15` | 2.15.1 declares Laravel 13 support and Image >=3.11.3 <5. Review custom routes, published views/config, storage authorization, and image behavior. |
| `fideloper/proxy:^4.0` | Remove | Use framework proxy middleware; replace `HEADER_X_FORWARDED_ALL` and explicitly configure trusted proxy headers. |
| `laravel/tinker:^2.0` | `^3.2` | Compatible candidate; mainly development tooling. |
| `niklasravnsborg/laravel-pdf:^4.0` | Remove abandoned wrapper; candidate `mpdf/mpdf:^8.3` | Keep the mPDF rendering engine through a small application integration. Preserve invoice template, fonts, barcode, download headers, and layout. This is not a drop-in facade replacement. |
| `milon/barcode:^6.0` | `^13.6` | Verify C128 generation and writable barcode paths used by invoices. |
| `yajra/laravel-datatables-oracle:^9.9` | `^13.3` | Match Laravel 13; preserve JSON shape, search, ordering, escaping, and permissions. |
| `yajra/laravel-datatables-buttons:^4.9` | `^13.3` | Upgrade together with DataTables HTML/export dependencies; test actual export files. |
| `prettus/l5-repository:^2.6` | `^4.0` | Metadata includes Laravel 13; verify repository signatures, criteria, bindings, and transformer output. |
| `league/fractal:^0.18.0` | `^0.20` | Preserve transformer response fields. |
| `yajra/laravel-datatables-fractal:^1.5` | `^13.0` | Match the other Yajra packages. |
| `prettus/laravel-validation:^1.2` | `^1.8` | Verify existing validation exception handling and field errors. |
| `spatie/laravel-permission:^3.11` | `^8.5` | Review package migration/config changes and middleware namespace changes; preserve admin `user` guard and stored polymorphic model names. |
| `laravel/helpers:^1.2` | Remove after replacing call sites | `array_get`/`array_except` -> `Arr`; `str_limit` -> `Str::limit`, including published filemanager views. Avoid PHP 8.5/polyfill helper-name collisions. |
| `mews/captcha:^3.1` | `^3.5` | Latest 3.5.1 declares Laravel 13/Image 3-or-4 support. Test refresh and validation with GD enabled. |
| `laravel/passport:^9.3` | `^13.12` | Review package upgrade guides, route registration, migrations, client IDs, keys, token grants, and current token validity. Do not replace with Sanctum without a separate decision. |
| `darkaonline/l5-swagger:6.*` | `^12.0` | 12.0.1 declares Laravel 13 support; regenerate and compare the API document, including legacy annotation handling. |
| `fzaninotto/faker:~1.4` | `fakerphp/faker:^1.24` | Replace abandoned package; migrate factories and preserve deterministic fixtures. |
| `mockery/mockery:0.9.*` | `^1.6` | Update test integrations. |
| `phpunit/phpunit:^7.0` | `^12.5` | Modernize test namespaces, assertions, lifecycle methods, and XML schema. |
| `symfony/css-selector:3.1.*` | `^7.4`, or remove if unnecessary | Do not retain the Symfony 3 pin. |
| `symfony/dom-crawler:3.1.*` | `^7.4`, or remove if unnecessary | Same; verify any direct crawler tests. |
| `barryvdh/laravel-ide-helper:^2.4` | `^3.8` | Dev-only; remove unconditional production registration from `config/app.php`. |
| `filp/whoops:^2.0` | `^2.19`, or remove if unused | Never expose debug screens in production. |
| `barryvdh/laravel-debugbar:^3.2` | `^4.4` | Dev-only; verify facade/config changes and production exclusion. |

Add **`laravel/ui:^4.6`** as a compatibility bridge for the existing
`Auth::routes()` and authentication traits. Do not run UI scaffolding over the
custom views. A later authentication refactor is a separate project.

### Dependency solver evidence and limits

A temporary manifest used the candidate requirements above, excluding
Collective, Fideloper, the abandoned PDF wrapper, legacy helpers, and the root
DBAL requirement. It added mPDF and Laravel UI.

`composer update --dry-run --no-install --no-scripts --no-plugins` succeeded
with a simulated PHP **8.4.1** platform:

- 156 packages resolved, including Laravel **13.45.0** and Symfony **8.2.0**
  HTTP/routing/mail components.
- The final JSON audit returned `"advisories": []` and `"abandoned": []`.
- An earlier PHP 8.4.0 probe selected older Symfony components and reported
  16 advisories across six packages. Do not pin the final environment to 8.4.0.

This proves a satisfiable candidate graph, **not application compatibility**.
No Laravel 13 packages were installed into the checkout, no target application
was executed, and proposed replacement APIs are not implemented. Re-resolve and
audit immediately before implementation/release; registry results change.

## 5. SQL verification and data migration plan

### Results from the supplied SQL

All execution used a new named Docker volume and a private database service,
never an existing development or production database.

| Input / check | Observed result |
| --- | --- |
| `database/sql/init/init_cms.sql` | Imported successfully into MySQL 8.4.13: 21 tables, 22 recorded migrations, 59 products, 4 categories, 13 posts, 14 users, and 0 orders. |
| `database/sql/db_patch_001.sql` | Added `website_info.params` successfully. Reapplying is not idempotent. |
| `database/sql/db_patch_002.sql` | **Failed at line 78**, `ERROR 1064 (42000)`: `--Add` lacks the whitespace required for a MySQL `--` comment. Four geographic tables had already been created; the import was partially applied. |
| State after that failure | 25 tables; `orders.customer_id` absent; settings JSON update not executed. A failed SQL import did not roll back its earlier DDL. |
| Controlled recovery in disposable DB only | Executed the remaining original statements from line 79 onward, without replaying earlier `DROP TABLE` statements. This added `orders.customer_id` and populated settings flags. Repository SQL was not edited. |
| `database/sql/db_patch_003.sql` | Comment only; no schema change. Do not assume it creates a customer subscription field. |
| `php artisan migrate` after import | Applied 10 outstanding application migrations and 5 Passport migrations successfully. Final fixture: 43 tables, 37 migration records. |
| Model/schema comparison after recovery | Both `app/Entities/Post.php` and `app/Model/Posts.php` list `post_author`, which is absent from `posts`. This is a static mismatch, not proof that a current write path uses it. |
| Empty-database `php artisan migrate` | **Failed before migrations**: `ComposerServiceProvider::boot()` queries the missing `website_info` table. The README's clean-install sequence is not currently reliable. |

`db_patch_002.sql` also drops geographic tables and updates existing settings;
it is not an upgrade script safe to rerun against populated installations.
The geographic tables have no supplied location/province seed rows.
The dump contains data and account hashes; keep raw imports local and scrub
copies before sharing artifacts or using CI.

### Required reconciliation

1. Make view data loading lazy in `app/Providers/ComposerServiceProvider.php`
   so Artisan, dependency discovery, and migrations do not require application
   tables. Do not hide actual web-request database failures with broad catches.
2. Correct the SQL comment and convert patch intent to reviewed, ordered,
   non-destructive Laravel migrations. Do not edit already-applied migration
   history to force a match or run the raw destructive patch during deployment.
3. Support two explicit paths: an empty database and an imported legacy
   database. Inspect table/column/index state before adopting existing schema;
   missing columns and incompatible existing columns need different handling.
4. Reconcile `website_info.params`, geographic tables, `orders.customer_id`,
   and the `post_author` mismatch. Decide whether the latter is obsolete
   metadata or a required persisted field before adding a column.
5. Review integer widths: customer IDs are bigint, whereas the SQL patch makes
   `orders.customer_id` unsigned int and uses `0` for guest checkout.
   Preserve guest orders and clean orphan values before adding foreign keys.
6. Preserve password-reset behavior: the dump has `username`; the 2020
   migration replaces it with indexed `email`. Preserve permission guard names
   and polymorphic model strings across both model namespaces.
7. Review all tables' collations, indexes, nullable/default values, soft deletes,
   money precision, JSON, and strict SQL behavior. Treat conversion from legacy
   `utf8` to `utf8mb4` as a separate measured data change.
8. Add sanitized, deterministic media, geographic, customer, order, and
   permission fixtures. Existing seeders truncate tables; never use them as
   production upgrade migrations.
9. Compare pre/post table counts, row counts, IDs, order totals, relationships,
   and sampled content hashes. Exercise both migration paths twice; the second
   upgrade run must be a no-op.

No complete checkout/order/invoice data migration can be certified from this
dump alone: it contains no orders and does not contain the referenced uploaded
media or geographic fixture rows.

## 6. Application changes to plan explicitly

| Area / files | Required review and preservation contract |
| --- | --- |
| `bootstrap/app.php`, `bootstrap/autoload.php`, `artisan`, `public/index.php` | Keep the existing application structure initially. Remove obsolete bootstrap assumptions as required; do not rewrite to a fresh Laravel skeleton just to upgrade. Remove forced production error display from `public/index.php`. |
| `app/Exceptions/Handler.php` | Adapt `Exception` overrides to the framework's `Throwable` contracts at the appropriate step; preserve response formats and report failures correctly. |
| `app/Http/Kernel.php`, `app/Http/Middleware/TrustProxies.php` | Replace obsolete maintenance/proxy middleware and old Spatie middleware namespaces; preserve ordering and guard-specific authorization. |
| `app/Http/Middleware/VerifyCsrfToken.php` | Laravel 13 introduces `PreventRequestForgery`; deprecated aliases remain. Adapt deliberately and test session-token AJAX plus origin verification, not blanket CSRF exclusions. |
| `routes/web.php`, `routes/api.php`, `app/Providers/RouteServiceProvider.php` | Preserve string-controller namespace behavior or convert all routes consistently to class references. Snapshot route names, methods, parameters, and generated URLs. Test route caching. |
| `app/Providers/AuthServiceProvider.php`, `config/auth.php`, `app/Entities/Customer.php` | Replace obsolete Passport registration as required; preserve customer/admin/API separation and package-specific contracts. Existing `GET /login` and `GET /register` intentionally return 404; actual customer forms are modal/POST flows. |
| `config/app.php`, package configuration, `resources/views/vendor/` | Reconcile explicit and auto-discovered providers, including duplicate Image registration. Diff customized vendor views/config against new packages; never overwrite them blindly. |
| `app/Entities/`, `app/Model/`, `app/Repositories/`, `app/Transformers/` | Update signatures, date casts, factories, Carbon behavior, repository/Fractal APIs, and serialized values. Do not consolidate both model layers during the compatibility upgrade. |
| `app/DataTables/`, admin controllers and views | Preserve `draw`, `recordsTotal`, `recordsFiltered`, `data`, action markup, pagination, filters, sorting, and exports. |
| `app/Http/Controllers/Checkout/`, `app/Helpers/Cart.php` | Preserve session cart, quantity/price calculations, guest/customer orders, transaction rollback, and success redirects. Verify exact totals and database records, not just HTTP 200. |
| `app/Jobs/SendEmail.php`, `app/Mail/`, `app/Notifications/`, `config/mail.php` | Migrate SwiftMailer-era configuration to supported mailers, use a local mail sink, and verify queued delivery after successful transactions. |
| `packages/NMH/wsdelivery/`, including its `config/ws_delivery.php` | Test Guzzle changes with local fakes for all carriers; no live shipment creation during QA. |
| Admin invoice controller, `config/pdf.php`, invoice Blade | Replace PDF integration without changing document layout, Vietnamese glyphs, C128 barcode, totals, or download behavior. |
| `config/filesystems.php`, upload helpers, filemanager routes/config | Test Flysystem changes, public storage symlink, visibility, upload authorization, crop/resize, and failures. |
| `config/session.php`, `config/cache.php`, `config/database.php` | Explicitly preserve session cookie/cache/Redis prefixes and the intended session driver. Laravel 13 JSON-session defaults can invalidate old sessions; do not introduce that change silently. Review cache object allow-lists. |
| `app/Http/Controllers/Manage/{Pages,Posts}Controller.php` | Host PHP 8.5 lint reported implicitly nullable `$id` parameter deprecations; make nullable types explicit during the PHP compatibility checkpoint. |

The PHP syntax scan is not a type or runtime compatibility certification.

## 7. Staged implementation and exit gates

Do not deploy unsupported intermediate Laravel/PHP combinations. Use them only
as isolated upgrade checkpoints. Each stage needs a consistent lockfile and
the regression checks relevant to its changes.

| Stage | Work | Exit gate |
| --- | --- | --- |
| 0. Reproducible baseline | Agree lockfile provenance; Dockerize baseline; repair test bootstrap; reconcile SQL; obtain complete sanitized fixtures; capture current contracts/screens. Track pre-existing bugs separately. | Empty and imported DB paths boot; repeatable installs/builds; meaningful tests and reproducible browser scenarios. |
| 1. Laravel 6 -> 7 | Follow 7.x guide; update PHP/package constraints, exception signatures, auth compatibility, and serialization changes. | Same URLs, guards, JSON contracts, and baseline scenarios. |
| 2. Laravel 7 -> 8 | Follow 8.x guide; transition factories/seeders and update compatible package versions. Preserve route namespace behavior. | Factory/seed determinism, routing, permissions, job dispatch, and feature tests pass. |
| 3. Laravel 8 -> 9 | Move to compatible PHP 8 runtime (9 requires >=8.0.2); migrate proxy middleware, Symfony Mailer, Flysystem 3, and relevant dependencies. | Upload/download, email, external-client fakes, and error paths pass. |
| 4. Laravel 9 -> 10 | PHP >=8.1; update package families, logging/signatures, tests; retire abandoned integrations. | Forms, DataTables, invoices, CAPTCHA, and API tests pass. |
| 5. Laravel 10 -> 11 | PHP >=8.2; follow schema/auth/package migration guides. Keep existing application structure. Review native schema modifications and DBAL removal. | Fresh/imported schema comparison, guards, and production cache commands pass. |
| 6. Laravel 11 -> 12 | Resolve compatible packages; review Carbon 3/date/number serialization and updated defaults. | Date-sensitive orders, serialized API output, and scheduled/queued behavior pass. |
| 7. Laravel 12 -> 13 | Use patched PHP 8.4.x candidate; adopt final package graph; review CSRF origin checks, helper collisions, session/cache behavior, and pagination overrides. | Full acceptance matrix, clean dependency audit, and deployment/rollback rehearsal. |
| 8. Release readiness | Rebuild immutable images from locks; restore rehearsal backup; run devQA against the deployable image, not only the development server. | Owner accepts functional/visual results and outstanding-risk decisions. |

Keep frontend build changes in a distinct checkpoint. Vue 3, Bootstrap 5, a new
admin theme, a SPA rewrite, or adopting Laravel's new AI features are not
required for this upgrade.

## 8. Planned file-change register

These are **future implementation changes**, not files changed by this review.
Update this register with actual paths and reasons as each stage is approved.

| Files / group | Planned action |
| --- | --- |
| `composer.json`, `composer.lock` | Reconcile baseline lock, then stage constraints, PSR-4 factory/seeder autoloading, scripts, and stable dependency policy. |
| `package.json`, `package-lock.json`, `scripts/build-assets.cjs`, `webpack.mix.js`, `gulpfile.js` | Replace vulnerable legacy build dependencies with a Node built-in asset pipeline; use locked maintained Axios, jQuery and Lodash browser bundles. Vue migration remains separate. |
| Bootstrap, middleware, providers, auth, exceptions, configuration listed above | Apply framework/package API changes while retaining contracts. |
| Affected controllers/repositories/models/transformers and Blade views listed above | Adapt helpers, forms, data types, and integrations only where required. |
| `database/sql/db_patch_002.sql` | Correct comment for historical/local use; document that replay is destructive. Deployment uses reviewed forward migrations instead. |
| New `database/migrations/*` | Reconcile patch-only schema safely and support both fresh and legacy installs. |
| `database/factories/ModelFactory.php`, `database/seeds/*` | Transition to `database/factories/*` class factories and `database/seeders/*`; create deterministic non-production fixtures. |
| `tests/TestCase.php`, `tests/ExampleTest.php`, `phpunit.xml` | Repair namespace/autoloading; replace obsolete `visit()->see()` test with real feature assertions; modernize XML. |
| New focused `tests/Feature/*`, `tests/Unit/*` | Cover guards, validation, cart totals, checkout atomicity, permissions, uploads, invoices, and schema paths. |
| New `playwright.config.ts`, `tests/e2e/*.spec.ts` | Add repeatable browser scenarios, desktop/mobile projects, screenshots, traces, and console/network checks. |
| New `Dockerfile`, `.dockerignore`, `compose.yaml`, `docker/nginx/default.conf` | Implement the target dev/test stack below. |
| `.env.example`, `.gitignore`, `readme.md` | Document local services, bootstrap/import order, secret handling, fixture requirements, and test commands; ignore local test artifacts. |
| New CI workflow under `.github/workflows/` | Build locks/images, verify schema paths, run tests and Playwright, and retain sanitized failure artifacts. |
| `public/assets/*` | Regenerate only from the approved build state; do not overwrite existing local changes while implementing unrelated backend steps. |

## 9. Dockerfile and Docker Compose design

The temporary baseline used PHP 7.4.33 and MySQL 8.4.13. The legacy PHP image
needed archived Debian package repositories; it is **QA-only**, not the target
development or production image.

### Target Dockerfile

- Multi-stage builds: pinned Composer 2, Node 24 asset builder, PHP 8.4.x
  development/test stage, and a minimal PHP-FPM production stage.
- Install the actual required extensions: PDO MySQL, GD with JPEG/FreeType,
  mbstring, XML/DOM, ZIP, EXIF, bcmath, and OPcache; validate required built-in
  extensions with `composer check-platform-reqs`. Add Redis only if selected.
- Install from lockfiles, never `composer update` or mutable global tooling at
  container startup. Use dev dependencies only in development/test stages.
- Make Composer discovery and application boot safe without a database before
  running them at build time. Never copy `.env`, SQL dumps, keys, tests'
  authentication state, or host `vendor`/`node_modules` into production images.
- Run application processes with an appropriate non-root user. Limit writable
  paths to `storage/` and `bootstrap/cache/`; avoid blanket `chmod 777`.
- Preserve uploads in an explicitly managed persistent volume, separate from
  generated build assets and application image layers.

### Compose service contract

| Service | Responsibility / isolation |
| --- | --- |
| `web` | Nginx, document root `/var/www/html/public`, front-controller routing, FastCGI to `app`; publish only `127.0.0.1:<port>` for local development. |
| `app` | PHP-FPM dev/test image; source bind mount for development; named dependency volume if needed to avoid host/container dependency mismatches. |
| `db` | MySQL 8.4 with health check, project-specific volume, dedicated application user; no public database port by default. |
| `mailpit` | Local mail capture; no production SMTP credentials. Bind its UI to loopback. |
| `queue` | Same application image, explicit worker command and queue connection; start after DB/bootstrap readiness. |
| `scheduler` | Optional development profile using the same image; ensure only one active scheduler for the environment. |
| `assets` | Node 24 build/watch profile; separate dependency volume and loopback HMR port if introduced. |
| `playwright` | QA profile with browser image matching the pinned Playwright package; connect to `http://web`, wait for real application readiness. |

Use a private backend network for the database and a frontend network for the
published web service. A database health check alone does not prove migrations,
fixtures, or Laravel are ready. Configure real application readiness and report
failures explicitly. Never run imports, `migrate:fresh`, or seeding
automatically on every container start.

Planned runbook, **after these files and scripts exist**:

```sh
docker compose config --quiet
docker compose build app assets
docker compose up -d --wait db mailpit
docker compose run --rm app composer install --no-interaction --prefer-dist
# Initialize a local APP_KEY and use the selected fresh/imported DB procedure.
docker compose run --rm app php artisan migrate --force
ln -s ../storage/app/public public/storage
docker compose run --rm assets npm ci
docker compose run --rm assets npm run production
docker compose up -d --wait app web
docker compose run --rm app php artisan test
docker compose --profile qa run --rm playwright npx playwright test
```

Do not run these against the current checkout expecting the proposed services
or test scripts to exist. For imported data, execute the controlled import
procedure before forward migrations. Fresh installs must first have the provider
bootstrap fix. Production uses immutable images, external secret injection,
`APP_DEBUG=false`, backup-aware one-shot migrations, worker restart, and cache
warming; it must not reuse dev bind mounts or fixture imports.

## 10. DevQA actually performed

### Reproduction conditions

- Copied checkout outside the repository; restored `composer.2222lock` as
  `composer.lock` **in the copy only**; installed its 151 locked packages with
  Composer scripts initially deferred.
- Completed package discovery after the database import. Runtime:
  Laravel 6.20.26, PHP 7.4.33, MySQL 8.4.13.
- Correct public document root and complete copied Blade vendor overrides;
  public storage symlink created.
- Browser checks below used the **reconciled disposable fixture**, not a claim
  that the original SQL chain works unmodified. The remaining patch statements,
  pending migrations, and `PermissionsTableSeeder` were run only there.
- Used isolated Playwright browser contexts for interaction checks. External
  browser requests were blocked, including Google Fonts/reCAPTCHA; these
  integrations were not validated. Mail used the log driver; no real shipments
  or payments were initiated.

| Check | Result |
| --- | --- |
| Composer manifest validation | Passed on the original manifest. |
| Restored PHP platform requirements and package discovery | Passed in the legacy container. |
| Development and production asset builds | Passed against the copied workspace and existing installed npm dependencies. |
| Legacy PHPUnit execution | **Failed** before tests: `Class 'TestCase' not found`. Composer also reports both test classes violate the configured `Tests\\` PSR-4 namespace. |
| Empty-database initialization | **Failed** on eager `website_info` query, as described above. |
| Home, product list, news list, contact, product detail | HTTP 200 on the corrected baseline harness. |
| Search with the actual form parameter, `/tim-kiem?q=ao` | HTTP 200. |
| Search without `q` | **HTTP 500**: `Call to a member function total() on array` in the search view. Record as a pre-existing behavior defect, not a Laravel 13 regression. |
| Product add-to-cart through the UI | HTTP 200, JSON status `info`, quantity 1; cart page contained the selected product. |
| Checkout page | HTTP 200, but province/district selects each had only one placeholder option. Order completion is not verified. |
| Invalid admin login | Stayed on login and displayed the credential-validation message. |
| Valid seeded admin login | Redirected to `/manage`, HTTP 200. |
| Admin products, orders, roles pages | HTTP 200; page loading alone does not certify CRUD operations. |
| Products DataTables AJAX | HTTP 200; keys `draw`, `recordsTotal`, `recordsFiltered`, `data`; 10 requested rows returned from 59 total. |
| Home at 1440px and 390px widths | No document-level horizontal overflow; captured and inspected desktop/mobile screenshots. |
| Images / visual completeness | **60 broken image elements** in the inspected home DOM at both sizes; referenced uploaded media is absent from the checkout. Full visual approval is blocked. |
| Uncaught page JavaScript errors in isolated interaction run | None observed; missing images and intentionally blocked external resources still prevent a clean network/visual result. |

Screenshots are retained as session artifacts
`baseline-home-desktop.png` and `baseline-home-mobile.png`. They are diagnostic
captures with missing media, not approved golden screenshots.

**Not yet verified:** full customer registration/login/reset flows, successful
order placement/cancellation, all CRUD and role-denial paths, file uploads,
invoice/export correctness, real CAPTCHA integrations, shipping integrations,
queue retries, email delivery, Firefox/WebKit, keyboard accessibility, and
Laravel 13 runtime behavior.

### Required regression matrix for implementation

| Suite | Required assertions |
| --- | --- |
| Storefront | Home/category/product/post/page navigation; valid, empty, and invalid search; filtering/sorting/pagination; modal and mobile menu behavior; broken/missing-resource checks. |
| Cart and checkout | Add/update/remove/clear; refresh persistence; guest and customer checkout; exact quantities, prices and totals; shipping options; validation and stock edge cases; order/line/delivery records and rollback on failure. |
| Customer/auth | Modal registration/login/logout; profile update, password reset, history, ownership boundaries, reviews; preserve intentional disabled standalone pages. |
| Administration | Login/lockout/logout, permission-granted/denied cases; category/product/post/customer/role/settings CRUD; DataTables search/sort/page/export. |
| Integrations | Filemanager upload/crop/resize/delete, CAPTCHA refresh/validation, invoice PDF and barcode, fake carrier responses/errors, Mailpit messages, queue retry and transaction behavior. |
| UX | Baseline and target with identical sanitized data, media, fonts, browser version and viewport; desktop/mobile screenshots plus keyboard navigation, focus, validation messages, and loading states. |
| Database | Empty build, legacy import/upgrade, repeat upgrade, data preservation, schema constraints, and a backup restore rehearsal on the target engine. |

Implement Playwright with stable role/label locators or narrowly added test IDs,
isolated users and browser contexts, seeded data, retained failure traces, and
explicit response assertions. Pin browser/package versions. Do not approve
visual snapshots by blindly updating them.

Release gates: all critical flows pass, zero untriaged application errors,
no unexpected missing first-party resources, no unexplained data differences,
and owner-approved visual parity. Exclude intentionally mocked third-party
requests explicitly rather than hiding arbitrary failures.

## 11. Deployment, rollback, and remaining decisions

Before implementation, obtain the production PHP/database versions, deployment
topology, a sanitized schema/data sample, referenced media, and realistic
geographic/order/customer fixtures. Confirm OAuth clients/grants and which
shipping/mail/CAPTCHA integrations are actually used.

For release:

1. Back up the database and uploads and prove restoration. Preserve the
   production `APP_KEY`, OAuth keys, and intended cookie/cache identities;
   the disposable QA key is never a deployment key.
2. Rehearse migrations on a restored copy. Prefer additive changes that permit
   application rollback; defer destructive schema cleanup to a later release.
3. Drain/pause workers as appropriate, deploy the image, run controlled
   migrations once, warm configuration/routes/views, then restart workers.
4. Smoke-test authentication, product/cart/order paths, admin lists, uploads,
   invoices, and mail. Observe application errors and failed jobs.
5. If rollback is required, restore the previous image only when the schema is
   backward-compatible; otherwise follow the rehearsed database/upload restore
   procedure and explicitly account for writes since the backup. Do not use
   blanket `migrate:rollback` as a substitute for a data recovery plan.

Approval is still needed before framework implementation, visible UI/library
modernization, production data transformations, or any intentional user-session
invalidation. This assessment does not authorize those changes.

## 12. Sources

- [Laravel 13 release notes and PHP support](https://laravel.com/docs/13.x/releases)
- [Laravel 7 upgrade guide](https://laravel.com/docs/7.x/upgrade)
- [Laravel 8 upgrade guide](https://laravel.com/docs/8.x/upgrade)
- [Laravel 9 upgrade guide](https://laravel.com/docs/9.x/upgrade)
- [Laravel 10 upgrade guide](https://laravel.com/docs/10.x/upgrade)
- [Laravel 11 upgrade guide](https://laravel.com/docs/11.x/upgrade)
- [Laravel 12 upgrade guide](https://laravel.com/docs/12.x/upgrade)
- [Laravel 13 upgrade guide](https://laravel.com/docs/13.x/upgrade)
- [Vue 2 end-of-life notice](https://v2.vuejs.org/eol/)
- [Packagist Composer metadata API](https://repo.packagist.org/p2/laravel/framework.json)
  (queried per package, plus an actual Composer dry-run resolution)
- [Npm registry](https://registry.npmjs.org/)
  (queried per package for versions, Node engines, and peer requirements)
- Project evidence: `composer.json`, alternate lock, `package.json`, npm lock,
  `webpack.mix.js`, routes/providers/controllers, both model layers, customized
  Blade views, migrations/seeders/SQL, and the Docker/Playwright checks above.
