# Learn Laravel

Laravel **13.x** storefront and administration learning project, upgraded from
Laravel 6. The lockfile currently installs **13.45.0**. Runtime: PHP **8.4.1+**,
MySQL **8.4**; frontend: **Vite 8**, **Vue 3** and SCSS, built with Node **24**
(host Node 22.12+ also works).

See [upgrade.md](upgrade.md) for changed files, compatibility findings, QA evidence,
and production caveats.

## Install locally with Docker

Requires Docker Desktop (or Docker Engine with Compose v2). Host PHP and Composer
are not required. Run from the repository root.

**Fresh installation only:** the SQL import below requires an empty database.
Back up existing data before upgrading an existing installation; do not import
this development fixture over it. Preserve an existing `.env` and `APP_KEY`.

```bash
git clone https://github.com/NguyenHiep/learn-laravel.git
cd learn-laravel
cp .env.example .env
docker compose build app
docker compose run --rm --no-deps app composer install --no-interaction
docker compose run --rm --no-deps app php artisan key:generate
docker compose up -d --wait db mailpit

docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysql -u"$MYSQL_USER" "$MYSQL_DATABASE"' \
  < database/sql/learn_laravel13_dev.sql
# Vietnamese provinces and wards (34 Tỉnh/Thành phố -> 3,321 Phường/Xã, structure from 07/2025)
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysql -u"$MYSQL_USER" "$MYSQL_DATABASE"' \
  < database/sql/geography_vn_v1.sql

docker compose run --rm app php artisan migrate --force
ln -s ../storage/app/public public/storage
docker compose run --rm --no-deps app sh -c 'mkdir -p storage/framework/cache/data && chown -R www-data:www-data storage bootstrap/cache && chmod -R ug+rwX storage bootstrap/cache'
docker compose --profile tools run --rm assets sh -c 'npm ci && npm run build'
docker compose up -d --wait app web
```

`.env.example` sets `COMPOSE_PROJECT_NAME=learn-laravel13`, app port 8080, MySQL
host port 3307 and Mailpit port 8025. Change project name/ports for independent
copies. All published ports bind only to localhost.
The `assets` step builds the Vite bundle into `public/build`; Blade pages fail
with a missing Vite manifest error until it has run (see Frontend assets).
MySQL also has a dedicated Docker network for host port publishing; the backend
network remains internal.
The permissions command makes Laravel's writable directories available to
PHP-FPM, including on Linux bind mounts. Runtime cache/session locks use a named
volume shared by app and queue, avoiding host file-sharing races.

The relative `public/storage` link works both on the host and in Docker. If
images return 404 after creating an absolute link, verify that `public/storage`
is a symbolic link, remove that link (not `storage/app/public`), and recreate it:

```bash
ls -ld public/storage
test -L public/storage && rm public/storage
ln -s ../storage/app/public public/storage
```

The supplied SQL contains the current schema and migration history, so `migrate`
initially reports no pending migrations. **Do not run the old SQL patch chain or
the default `db:seed`** as part of this installation.

| Service | Address |
| --- | --- |
| Storefront | http://localhost:8080 |
| Admin login | http://localhost:8080/manage/login |
| Database-aware health check | http://localhost:8080/up |
| Captured email | http://localhost:8025 |

Subsequent starts need only `docker compose up -d --wait`. Stop with
`docker compose down`; the database volume is retained. Do not add `--volumes`
unless deliberately deleting the disposable development database.

## MySQL Workbench

Create a **Standard TCP/IP** connection with hostname `127.0.0.1`, port `3307`
(or `MYSQL_PORT` from `.env`), username `DB_USERNAME`, password `DB_PASSWORD`,
and default schema `DB_DATABASE`. The example values are `laravel`,
`local-development-only`, and `learn_laravel`.

Laravel uses `DB_HOST=db` and `DB_PORT=3306` inside Docker; leave these unchanged.
After changing `MYSQL_PORT`, run `docker compose up -d --wait db` to apply it.

## DevQA account and data

| Field | Local fixture value |
| --- | --- |
| Email | `devqa.admin@example.test` |
| Password | `DevQA-Laravel13!` |
| Role | Full administrator (`Supper Admin`, legacy role name retained) |

**These are public development-only credentials. Never deploy this account or
dataset to production.** No customer QA account is created; guest checkout is
available. Old user accounts are anonymized and disabled.

`database/sql/learn_laravel13_dev.sql` preserves 59 catalog products and 13 posts,
with sanitized contact data, demo geography, one synthetic invoice order, and
local placeholder media. `database/sql/geography_vn_v1.sql` then replaces the demo
geography with the official post-07/2025 Vietnamese divisions (34 provinces and
3,321 wards/communes, source: provinces.open-api.vn). It is idempotent, rewrites only
the `locations`, `provinces` and their translation tables, and clears customer
`city_id`/`district_id` values that no longer match. Checkout and the customer
profile show the two levels as **Tỉnh/Thành phố** and **Phường/Xã**. Original uploads were not supplied; placeholder images
are intentional. SMTP secrets, customer records, and historical transactions
are not carried into the fixture.

`Database\Seeders\DevQaSeeder` is a **destructive fixture-building utility**, gated
to local/testing. Do not run it against valuable data. Regular installation uses
the exported SQL instead.

## Optional HTML content encoding

The app can store free-form content and descriptions as HTML entities while
displaying their original formatting. Existing data is not changed automatically:
`HTML_CONTENT_ENCODED` defaults to `false` until the SQL migration has completed.
Technical fields, names, email addresses, slugs and passwords are not converted.

To enable it on an existing MySQL 8.4 database, first take and verify a backup,
then stop all application writes, including queue workers. During a maintenance
window, confirm the configured database is the intended target. The database
user needs privileges to create and drop a routine and to alter and update the
affected tables:

```bash
docker compose exec app php artisan down
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysql -u"$MYSQL_USER" "$MYSQL_DATABASE"' \
  < database/sql/encode_html_content_v1.sql
```

Only after the SQL succeeds, set `HTML_CONTENT_ENCODED=true` in `.env`, then run:

```bash
docker compose exec app php artisan optimize:clear
docker compose exec app php artisan up
```

Keep the application in maintenance mode if the SQL fails; investigate or restore
the backup before proceeding. The script refuses a second run. It widens affected
content columns to `LONGTEXT`; MySQL schema changes are not transactional even
though content updates are. Restore a backup to undo the conversion. Do not enable
the flag on an unconverted database or leave it disabled after converting data.
Encoding is not HTML sanitization: formatted HTML is still rendered as HTML and
requires trusted input or a separate sanitization policy.

## Local debugging and logs

Local Docker uses `APP_ENV=local` and `APP_DEBUG=true`; the debug toolbar is
available only with development dependencies. Email is routed to Mailpit, not a
real SMTP provider.

```bash
docker compose exec app php artisan optimize:clear
docker compose logs --tail=100 app web db
docker compose exec app tail -n 100 storage/logs/laravel.log
```

After changing `.env`, clear cached configuration and recreate affected services:
`docker compose up -d --force-recreate app web`. Preserve old logs when diagnosing;
compare timestamps to the latest reproduction rather than treating every
historical error as a current failure.

The default queue connection is synchronous. To use database queues, set
`QUEUE_CONNECTION=database`, clear cached configuration, and start
`docker compose --profile workers up -d queue`. Its 60-second worker timeout is
below the 90-second retry interval.

## Automated devQA

PHP tests use a **separate** `learn_laravel_test` database with transactional test
isolation. Prepare it once, while empty (the grant below assumes the default
`DB_USERNAME=laravel`):

```bash
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot' <<'SQL'
CREATE DATABASE learn_laravel_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON learn_laravel_test.* TO 'laravel'@'%';
SQL
docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysql -u"$MYSQL_USER" learn_laravel_test' \
  < database/sql/learn_laravel13_dev.sql
docker compose exec app vendor/bin/phpunit
```

Playwright requires host Node 24+, the running local Docker app and its QA fixture:

```bash
npm ci
npx playwright install chromium
npm run test:e2e
npx playwright show-report
```

On Linux, install browser OS dependencies with
`npx playwright install --with-deps chromium`. The suite exercises desktop/mobile
storefront pages, admin authentication, forms, DataTables, image upload/category
CRUD, guest checkout, CSRF rejection and PDF invoices. It creates synthetic
orders and uploaded files in the **development** database/storage. External
fonts, analytics and reCAPTCHA are isolated during tests; live integrations are
not certified.

## Frontend assets (Vite)

CSS, SCSS, jQuery and Vue are bundled by [Vite](https://laravel.com/docs/vite)
through `laravel-vite-plugin`. Blade layouts load them with `@vite(...)`:

| Entry | Used by |
| --- | --- |
| `resources/sass/storefront.scss`, `resources/js/storefront.js` | Storefront layout (`frontend/theme-phiten/template.blade.php`) |
| `resources/sass/admin.scss`, `resources/js/admin.js` | Admin layout (`manage/blocks/header.blade.php`) |
| `resources/sass/admin-login.scss`, `resources/js/admin-login.js` | Admin login page |

Legacy theme plugins are imported with the `?classic` suffix, so they still run as
classic browser scripts in their original order. The storefront uses npm jQuery 3;
the admin keeps the jQuery 1.11 bundled with the Metronic theme, which its plugins
require. The storefront Vue 3 app is mounted by `StorefrontApp.mount(...)`. Pages
that need their own data pass it to that call in a `<script type="module">` block.

A production build writes `public/build` (git-ignored). Laravel serves the built
files whenever `public/hot` is absent:

```bash
# Host (Node 22.12+)
npm ci
npm run build

# or inside Docker (Node 24)
docker compose --profile tools run --rm assets sh -c 'npm ci && npm run build'
```

Run the dev server with hot module replacement on `http://localhost:5173`. Keep
using the app at http://localhost:8080:

```bash
npm run dev
# or
docker compose --profile tools up assets
```

The dev server creates `public/hot`; it removes it on a clean exit. If pages try
to load assets from :5173 while no server is running, delete `public/hot`. Run
`npm run build` before Playwright or production-like checks. `npm audit` reports
zero vulnerabilities. During install, npm may warn that install scripts for
`@parcel/watcher` and `fsevents` are not covered by `allowScripts`. Both are
optional dependencies that ship prebuilt binaries, and the build does not need
those scripts.

## Production boundaries

The Compose stack is **local development infrastructure**, not a production
deployment specification. `docker build --target production -t learn-laravel:13 .`
builds a non-root PHP-FPM image without development dependencies, with
`APP_ENV=production` and `APP_DEBUG=false`. Its `assets-build` stage runs
`npm ci && npm run build` and copies `public/build` into the image.

Production still requires reviewed secrets, TLS/nginx, persistent writable
storage, the public storage link, backups, worker supervision and deployment
migrations. Never ship `.env`, devQA SQL/accounts or OAuth private keys.
Set `APP_DEBUG=false` and rotate credentials independently of this fixture.
For multiple app instances, configure a shared session/lock store; the local
file-based session lock prevents concurrent cart requests overwriting state but
does not coordinate separate hosts.

The forward schema-reconciliation migration is intentionally not reversible:
restore a tested backup instead of assuming `migrate:rollback` can undo it.
Existing populated Passport installations need a separate client/token schema
and credential migration rehearsal. Live payments, shipping, OAuth clients and
third-party services have not been end-to-end certified. Legacy bank-transfer
instructions remain in application source; do not use them to make payments.

## Author

Nguyễn Minh Hiệp
Website: http://minhhiep.info/

## License

Open source
