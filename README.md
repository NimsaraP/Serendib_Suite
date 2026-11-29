# SerendibSuite

A university Laravel application for discovering photography studios and managing packages, client bookings, invoices, and manually recorded payments. The interface adapts the SerendibSuite Figma prototype to the features supported by the existing database.

## Implemented features

- Client and photographer registration, login, role dashboards, and logout.
- Client self-profile management with current-password confirmation for email changes.
- Photographer-owned studios and packages, included items, and package availability.
- Client studio/package search, filters, details, pagination, and booking requests.
- Photographer booking decisions and completion; permitted client cancellation.
- One invoice per eligible booking, immutable booking price snapshots, and cumulative manual payment tracking.
- Read-only client invoice access, dashboard statistics, responsive Blade components, validation messages, and empty states.
- Authorization policies, server-side validation, CSRF protection, and integer-cent money calculations.

The supplied 43-page Phase 1 design submission has now been reviewed. [The requirements checklist](docs/requirements-checklist.csv) maps its written requirements, all 24 page purposes, prototype controls and database commitments to implementation evidence. It distinguishes unresolved deviations from implemented functionality; a separate marking rubric has not been supplied.

## Stack and prerequisites

Laravel 13, PHP 8.3 or newer (subject to the installed Composer lockfile), Composer 2, MariaDB/MySQL via PDO, Blade, Vite 8, Tailwind CSS 4, and PHPUnit 12. SQLite PDO is required for automated tests.

The verified development tools are PHP 8.5.12, Composer 2.8.12, Node 24.13.1, and npm 11.12.1. Use the lockfiles and check the selected PHP executable:

~~~powershell
php -v
composer -V
node --version
npm --version
composer check-platform-reqs
~~~

Enable the extensions required by Composer, plus pdo_mysql and pdo_sqlite. Common required extensions include OpenSSL, fileinfo, DOM/XML, ctype, filter, session, and tokenizer; mbstring and iconv support is also needed. Composer's platform check is the authority for the installed packages.

XAMPP can supply MariaDB. Its bundled PHP may be older than this application's requirement: verify CLI PHP separately. A maintained MariaDB release is recommended; the previously inspected MariaDB 10.4.32 installation belongs to an unsupported series.

## Protect the existing installation

The existing database is **serendib_suite**. Preserve it, the current .env, historical migrations, demo credentials, and both dependency lockfiles.

Do not run composer run setup in this working copy: that script generates an application key and runs migrations. Do not run migrate:fresh, migrate:reset, migrate:refresh, db:wipe, seeders, or migration commands against the original database.

Installing development packages such as Laravel Boost changes dependency files and is not part of the approved submission preparation.

## New installation only

These instructions are for a separate checkout and a newly approved empty database, not the protected working installation.

1. Start XAMPP's MySQL/MariaDB service. Check the actual port; the normal local value is 3306.
2. Create a new empty database named **serendib_suite_demo**, using utf8mb4 and an application-specific local database user with access only to that database.
3. Install the locked dependencies from the application root:

~~~powershell
composer install
npm ci --ignore-scripts
~~~

4. Copy .env.example to .env **only when .env does not exist**:

~~~powershell
if (-not (Test-Path -LiteralPath .env)) { Copy-Item -LiteralPath .env.example -Destination .env }
~~~

5. In this new installation's .env, set your own application key and local database settings. The following contains placeholders only:

~~~dotenv
APP_NAME=SerendibSuite
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=serendib_suite_demo
DB_USERNAME=serendib_demo
DB_PASSWORD=<your-local-password>
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
~~~

Do not configure a DB_URL override. Generate a key only for this new installation with php artisan key:generate; never rotate the existing installation's key as a setup step.

6. Initialize only the approved empty database. This PowerShell command checks the resolved connection and actual selected database before running the existing migrations in the same PHP process:

~~~powershell
@'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$c = $app['db']->connection();
if ($app->configurationIsCached()
    || !$app->environment('local')
    || !in_array($c->getConfig('driver'), ['mysql', 'mariadb'], true)
    || $c->getDatabaseName() !== 'serendib_suite_demo'
    || !empty($c->getConfig('url'))
    || $c->getPdo()->query('SELECT DATABASE()')->fetchColumn() !== 'serendib_suite_demo'
    || count($c->getSchemaBuilder()->getTables()) !== 0) {
    throw new RuntimeException('Initialization refused: expected an uncached local connection to the approved empty demo database.');
}
echo "Verified target: serendib_suite_demo\n";
$status = $kernel->call('migrate');
echo $kernel->output();
exit($status);
'@ | php
~~~

If the guard refuses, inspect the configuration; do not weaken it to point at an existing database. Register your own demo accounts through the application. Default seeders are unnecessary and can introduce known demo credentials.

## Frontend and startup

~~~powershell
npm run build
php artisan serve --host=127.0.0.1 --port=8000
~~~

Open http://127.0.0.1:8000. The build must create public/build/manifest.json. No Vite development server is needed when using compiled assets. For active frontend editing, run npm run dev in a separate terminal; stop it before the final compiled-asset demonstration.

Images and SVG icons are local under public/images/figma. Inter, Platypi, and Playfair Display are self-hosted in the production build. The first font build may require network access to Bunny Fonts or a populated build cache; rendered production pages do not need a font CDN.

For the existing installation, starting or using the normal application can write sessions/cache to its database. Obtain approval for a demonstration that writes to the original database; use the isolated QA database for verification.

Apache is optional when using artisan serve. If Apache is used, configure a compatible PHP runtime and set the document root to this project's **public** directory, never the repository root. Do not expose .env, vendor, storage, or Git metadata over HTTP.

## Automated tests: SQLite only

Run the complete suite using:

~~~powershell
php scripts/test-sqlite.php
~~~

The runner loads phpunit.xml, forces APP_ENV=testing and SQLite :memory:, clears the database URL override for the process, uses array sessions/cache, disables usable network-database credentials/port, and checks the actual PDO driver and empty SQLite database-file paths. It refuses cached application configuration and unexpected arguments. It then launches PHPUnit as a child process; the existing Tests\TestCase guard also checks isolation before RefreshDatabase can migrate.

The runner does not edit .env or lockfiles and never runs migrations against MariaDB. Test migrations and factories exist only inside the in-memory test database. If isolation fails, investigate the configuration instead of bypassing the guard.

Additional quality commands:

~~~powershell
npm run build
php vendor/bin/pint --test
git diff --check
~~~

Pint --test checks formatting without rewriting team code. php vendor/bin/pint may be used on explicitly approved changed PHP files when formatting is needed. Do not use the normal application database as a PHPUnit target.

## Demonstration workflows and approved rules

### Photographer

Register at /register/photographer, then log in at /login. Create a studio, create a package with included items, assign a required studio you own, and activate the package. Review bookings, accept or reject eligible pending requests, issue invoices, record cumulative payments, and complete eligible events.

### Client

Register at /register/client, then log in. Explore studios and available packages, choose a package, and submit a future event date, location, and optional requirements. View the booking's progress, cancel an eligible pending request if needed, and view invoices associated with your own bookings. Use Client Profile to update your own name/contact details; changing email requires your current password, and your password/role cannot be edited through this form.

### Booking rules

- New bookings require an event date after today.
- Clients may cancel pending upcoming bookings only before the event date.
- Assigned photographers may accept/reject pending upcoming bookings only before the event date.
- Accepted upcoming events may be completed on or after the event date.
- Cancelled, rejected, and completed records cannot reopen.
- Only the event date is stored: there is no automatic conflict or time-slot blocking.
- The photographer, studio, and booking price are derived server-side; the stored price survives package price changes.

### Invoice and payment rules

- Accepted bookings with upcoming or completed events may receive one invoice. Pending, cancelled, or rejected bookings cannot receive new invoices.
- The total comes from the booking's stored price, not the current package price.
- The due date remains the event date, including when an invoice is issued after a completed event. Such an invoice may already be due when issued. A future max(event date, issue date) proposal is not implemented.
- Positive total with zero paid is Unpaid; a positive amount below total is Partially Paid; a fully paid or zero-total invoice is Paid.
- Only the owning photographer may record payment. Amounts are cumulative, nonnegative, cannot exceed the total, and cannot decrease. Equal amounts are safe retries.
- Clients have read-only invoice access. No gateway, payment history, refunds, or downward corrections are implemented.
- Invoice creation and payment updates use transactions and row locks; invoice booking and number uniqueness are also enforced by the schema.

Application date semantics remain **UTC** as configured in config/app.php. No Asia/Colombo timezone change has been approved. Plan demonstration dates using the current application date; confirm timezone semantics separately before changing them.

## Disposable MariaDB QA plan: approval required

Database: **serendib_suite_qa**. The group leader approved the recorded QA setup and tests on 2026-11-29. Future runs must preserve the same isolation; creating, repopulating, reusing, or dropping another target needs explicit agreed scope.

1. Verify the actual loopback MariaDB endpoint and check whether the proposed database already exists. For a new setup, stop if it exists. An explicitly approved retest may reuse the isolated QA instance with fresh tagged synthetic records; never overwrite or empty it.
2. After approval, create a new database and a separate local QA user restricted to serendib_suite_qa. Keep generated credentials outside Git and outside this checkout.
3. Use temporary process-only connection settings, a separate QA application key/cookie namespace, and isolated sessions/cache. Preserve .env and all original account credentials.
4. Before every write phase, assert the resolved driver/host/database, empty URL override, SELECT DATABASE() = serendib_suite_qa, and the restricted account's grants. Refuse any reference to serendib_suite.
5. Run the existing migrations only after these checks. Do not copy original records or run the default seeder.
6. Populate synthetic users through registration and test login, studio/package creation, exploration, booking, acceptance, invoice creation, partial/full payment, completion, and client invoice visibility.
7. Test unrelated clients/photographers and opposite roles for denied access. Check invalid financial updates and forbidden transitions.
8. Use two independent PHP workers and separate authenticated sessions for genuinely overlapping duplicate-invoice and payment requests. Expect one invoice per booking, unchanged invoice totals, nondecreasing cumulative payments, and derived statuses. SQLite stale-model tests alone do not prove MariaDB concurrency.
9. To complete a newly accepted future booking without changing its event date, advance a clock only inside a temporary QA-only test router, after verifying the QA database. Preserve the application's UTC timezone and all business rules; never install this router into the application.
10. Stop the QA workers afterward. Record results and retain the QA database/user for review. Dropping either requires separate approval.

Do not repoint PHPUnit or weaken its SQLite-only guard for this exercise. No migrations, bookings, invoices, payments, or credential changes may target the original database.

## Recorded submission verification (2026-11-29)

- Complete PHPUnit suite: **362 passed, 2,029 assertions**, verified SQLite :memory:.
- Production Vite build, Pint check on changed PHP/Blade/tooling files, and git diff --check passed.
- Chrome checked 68 SQLite-rendered pages at 1440, 768, and 390 pixels: **204 checks passed**, including local assets and console errors.
- Real keyboard input passed **32 checks** across login and both dashboards at desktop/mobile widths: skip links, password buttons, account/logout reachability, mobile navigation, Escape, and focus restoration.
- With explicit approval, a separate MariaDB 10.4.32 instance was initialized under a private temporary data directory at 127.0.0.1:13307. The proposed database did not exist there; eight migrations ran only in serendib_suite_qa using a user restricted to that database.
- **17 live workflow stages and 31 assertions passed.** Duplicate invoice requests returned 302/422 and left one invoice for their booking. Competing cumulative payments returned 422/302 and preserved the higher amount, LKR 700.00, with Partially Paid status. Two simultaneous database lock waits were observed for each test.
- Booking completion used a QA-router-only clock on the event date, 2026-12-06, with UTC semantics unchanged. No application financial or booking rules were changed.
- The QA workers and MariaDB server were stopped. Their synthetic database/user remain in a private directory outside Git for review; no drop operation was executed. The original service, data directory, database, credentials, and .env were not changed.
- [Sanitized MariaDB evidence](docs/mariadb-qa-results.json) contains no passwords, cookies, application keys, or original database records.

These archived checks support the earlier controlled local demonstration. They do not certify the current compliance batch, group/lecturer acceptance of scope deviations, or public deployment readiness.

## Final Phase 1 compliance batch

The complete 43-page reference, WebsiteGroupProjectPhase1_Group07 (1).pdf, was reviewed. The checklist distinguishes explicit written requirements, embedded prototype controls, ER/dictionary inconsistencies, later user-approved rules, and decisions still proposed for group/lecturer acceptance.

### Implemented functional closure

- Clients can view and edit their own full name, email, phone, and address at /client/profile. Profile navigation is present in the header, dashboard, and account menu. Save persists validated fields; Cancel reloads the saved profile.
- Email changes require the client's current password. An unchanged email does not require password confirmation. Another user's email, malformed inputs, and forged IDs/role/password/verification fields are rejected. Login continues under the new email with the same password; passwords are never echoed into the form.
- Invoice screens show the billed client and appropriate contacts, studio/public contacts, photographer name, references, package, issue/due dates, total, paid amount, balance, and derived status. Party/contact/catalogue details are explicitly current data, not new historical snapshots. Financial fields and eligibility remain unchanged.
- Photographer booking lists search booking reference, client name and package; invoice lists search invoice/booking reference, client name and package. Client lists search their own references/packages. Existing filters and pagination are retained. Assigned photographers can view only relevant booking-client contacts.
- New package saves require a valid owned studio. Existing studio-less packages are excluded from the client catalogue and new bookings, and cannot be activated until explicitly assigned to an owned studio. Deactivation still works. Historical owner package pages and client/photographer booking/invoice records remain readable, including null-studio fallbacks. No existing database records are bulk assigned or rewritten.
- The schema remains nullable for historical compatibility. Application enforcement, rather than a historical migration rewrite, implements the newly approved policy. This historical-null distinction from the original absolute studio assumption must be accepted/documented by the group/lecturer.

### Proposed scope reconciliation — acceptance still required

These are proposed final design decisions, **not claims that omitted requirements were implemented or that a lecturer accepted them**:

| Submitted design discrepancy | Proposed final treatment |
| --- | --- |
| Categories in figures and ER p40, omitted in dictionary p41 | No categories; retain supported studio/location/price/duration searches. Seek explicit acceptance. |
| Package Delete action in figures | Keep activation/deactivation and historical references; no deletion. |
| Editable invoice dates/totals and unrestricted Edit controls | Keep booking-derived ownership/snapshot total, immutable issued invoice data, and cumulative payments only. |
| Event time/type, tax and postal-code fields in ER/figures | Keep date-only booking, no tax calculation, existing location/contact fields; no new columns. |
| In-progress event state, public-browse ambiguity and minor branding/type differences | Preserve approved transitions/access and existing Figma-inspired UI; document discrepancies. |
| Image uploads, password recovery, email verification, chat, progress timelines | Do not add. Upload/recovery/verification are not explicit written features; chat/timeline are expressly excluded. |

No gateway, refunds, payment-history ledger, timezone change or financial-rule change is included. The profile uses full_name as specified by the page41 dictionary; it does not invent separate persisted first/last-name columns from the conflicting ER.

### Verification and database boundary

Current batch verification: **400 PHPUnit tests passed with 2,386 assertions**, after verified SQLite :memory: isolation. Vite build, Pint and git diff --check passed. All **48 routes** have valid actions, with authentication and role protection on both portals. Chrome checked **76 rendered pages at 1440, 768 and 390 pixels (228 checks)** with no missing assets, page overflow, broken destinations or console errors. Real keyboard input passed **71 checks** (32 shared-navigation checks plus 39 profile/search checks), including Cancel and validation-focus behavior. These browser results are retained evidence from the preceding SQLite compliance batch; they were not rerun during the targeted MariaDB retest. The earlier MariaDB result file remains archived evidence.

The [targeted MariaDB retest plan](docs/mariadb-compliance-retest-plan.csv) was executed with explicit approval against the existing isolated **serendib_suite_qa** instance at **127.0.0.1:13307**. **25 live stages and 102 named assertions passed**, covering profile save/cancel, email/password validation, malformed/protected inputs, real CSRF, studio ownership, historical compatibility, invoice parties, scoped search/pagination and the complete booking/invoice workflow. See [sanitized current evidence](docs/mariadb-compliance-retest-results.json).

Two simultaneous database waits were observed in each of three HTTP races. Duplicate invoices returned 302/422 with one invoice; competing payments returned 422/302 and retained LKR 700.00; competing profile email updates returned 422/302 with one owner of the email. All 14 pre-existing QA business records retained their SHA-256 hashes. No connection or operation targeted the original database. QA workers and MariaDB were stopped; their database/user were retained. No migrations or seeders ran during this retest.

Final sequential verification passed: **400 tests / 2,386 assertions**, Vite build, Pint check of 92 changed PHP/Blade files, and git diff --check. An initial overlapping build/test run briefly removed a font asset during rendering; the complete suite passed after the build finished. Run builds and rendering tests sequentially. Route review confirmed 48 total routes, including 45 non-vendor routes. Scope deviations remain pending acceptance.

## Known limitations and submission status

- The Phase 1 submission is reviewed, but design/schema deviations remain proposed for group/lecturer acceptance. Exact prototype/database parity and lecturer sign-off are not claimed.
- Profile editing is implemented. Image uploads, categories, deletion, password recovery, email verification, event-time/type, tax and postal-code features remain intentionally excluded as documented above.
- Prototype photography is illustrative; it is not a photographer-uploaded portfolio.
- There is no scheduling conflict resolution, online payment collection, refund handling, or payment history.
- Invoice due dates can precede issue dates under the approved rule.
- Browser snapshots verify rendering/navigation/assets, not a live MariaDB end-to-end session.
- Cross-browser, physical-device, and full screen-reader accessibility checks require additional manual verification.
- Live concurrency and changed functionality passed the approved targeted MariaDB retest. Controlled two-request races do not replace production load testing.

## Public deployment requirements

Local demonstration readiness does not imply public deployment readiness:

- Use a maintained database release and a dedicated least-privilege application database user.
- Obtain approval to remove or rotate known seeded/default credentials; never publish real secrets.
- Set a separate production environment with APP_DEBUG=false, an appropriate application URL, HTTPS, and secure session cookies. Preserve the application key across deployments.
- Confirm business timezone semantics explicitly; do not silently change booking or financial deadlines.
- Review registration rate limiting and operational logging, backups/restores, storage permissions, and server access controls.
- Serve only public/, exclude development tools from production, and build assets during release preparation.
- Use composer install from the lockfile rather than composer update; do not run the project's blanket setup script against existing data.
- Test genuine database concurrency and complete a production-specific security/accessibility review before internet exposure.

## Git submission preparation

Review all source, tests, documentation, and the 37 Figma assets. The refreshed [explicit staging list](docs/submission-staging-list.txt) and [complete file classification](docs/submission-file-classification.csv) include sanitized evidence. Exclude the unrelated console-output artifact, .env, database exports, credentials, vendor, node_modules, public/build, logs, and temporary browser/QA artifacts.

Use an explicit reviewed file list instead of git add . or git add -A. A staging recommendation does not authorize staging, committing, merging, or pushing. Preserve the integration/complete-system branch and team history.
