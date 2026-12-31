# Mail Forge

Mail Forge helps newsletter operators and small teams review a permission-based email list before sending. See which rows count, remove duplicate addresses, inspect the reasons behind a result and export a clean working copy. Version 2.2.0 adds import comparisons, persistent suppressions and per-row export review.

## Features

- Check a single address or preview pasted text, CSV, TXT and XLSX files before spending credits.
- Review formatting, domain and mail records, possible typos, role addresses and disposable domains. Optional Advanced checks add mailbox and catch-all signals.
- Save jobs and individual reports, export all rows or one of four status groups and delete reports.
- Explore 89 tools and 42 guides covering list preparation, email design, DNS and deliverability.
- Manage accounts, local credits, background jobs, notifications and optional payment processing.

## Installation

Use Linux, PHP 8.3 with PDO MySQL, mbstring, intl, curl, OpenSSL, DOM, SimpleXML and zip, MariaDB, and a modern browser. No front-end build or Composer install is needed. Download the release archive and verify it with `sha256sum -c SHA256SUMS` before extracting.

Create an empty utf8mb4 database called `mailforge` and a dedicated account with access to that database. From the extracted directory run these commands with a MariaDB account allowed to create and alter tables. Apply each migration once, in filename order.

```sh
for file in migrations/*.sql; do mariadb -u mailforge -p mailforge < "$file" || exit 1; done
umask 077
cp .env.example .env
php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
```

Paste the generated value into APP_KEY in .env and set DB_USER, DB_PASSWORD, DB_DSN and APP_URL. Use a separate runtime database user with only the necessary data privileges. The file accepts one KEY=value per line. Keep it outside the document root. Start a local preview with `php -S 127.0.0.1:8080 -t public public/router.php` and use http://localhost:8080 in your browser. Sessions use secure cookies. Use HTTPS if your browser restricts them on localhost.

## Quick start

1. Open Free tools and try the duplicate remover without creating an account.
2. Register on your own instance to receive ten Simple credits. Open Check emails and upload [the sample CSV](examples/contacts.csv).
3. Select Email, preview the list and check that two distinct addresses remain. Stop here for a free preview or confirm Simple to use two credits.
4. Open the report. Compare the reasons, export Full CSV, then remove the report from your dashboard. The example domains are reserved for documentation.

## Operations

For a deployed instance, serve **only public/** at the root of a dedicated HTTPS origin. Apache needs mod_rewrite and .htaccess overrides. For other servers, serve static assets directly and route all other paths to public/index.php. Disable script execution outside the front controller. Never expose the project root. Restrict access to trusted operators until you have supplied your own policies, rate controls and backup procedures.

Run `php ops/worker.php` every minute and `php ops/cleanup.php` daily under the application user. Use a non-overlapping lock for each. Set MAILFORGE_ENV_FILE to an absolute path if using a different configuration location. Keep DB and APP_KEY identical for the web and CLI processes. Check /health/ for the running version and use an actual job to verify the database and worker.

Find the intended numeric user ID in the local users table. Verify identity independently before running `php ops/operator.php promote 1` for example. Grant 100 Simple checks to account 1 with `php ops/operator.php simple 1 100`. The advanced command grants a separate balance. Every grant is additive. Read [the operator notes](DEVELOPMENT.md) before enabling integrations.

## Privacy

Account and report data stays on your server by default. DNS queries can reveal domains to your resolver. Advanced checks send addresses to MillionVerifier when configured. Optional Checkout uses Stripe. No analytics account or hosted service is included. Daily cleanup removes expired reports after the normal 30-day retention period. Audit, billing and backup retention are separate operator responsibilities.

## Limitations

- A result cannot prove ownership, consent, human readership or delivery. Respect suppression lists independently.
- Jobs accept up to 50,000 distinct entries per submission. Simple jobs over 100 entries and Advanced bulk checks need the worker. XLSX reads the first worksheet.
- Self-hosting requires a server and database. GitHub Pages cannot run PHP. No public API, managed hosting, supplier credits or service guarantee is included.
- Advanced checks and checkout are optional and disabled by default. Review external provider terms and costs before use.

## Maintenance and license

This is a community release with no scheduled feature cadence. See [support](SUPPORT.md), [contributing](CONTRIBUTING.md), [testing](TESTING.md) and the [changelog](CHANGELOG.md). Released under the [MIT License](LICENSE). Keep the third-party notices embedded in public/assets/extras.js when redistributing.

## Suppression and export review

Existing installations must back up MariaDB and apply only the new migration
`migrations/005_list_suppressions.sql` before updating the application.
In **Check emails**, open **Manage suppressed addresses**. Record the source and
reason. Rules persist in this account until explicitly restored or the account
is deleted. They suppress exact case-insensitive addresses on bulk import and
all CSV downloads, including historical jobs. Single checks are independent.

Preview compares against your latest retained import. Changes refer to duplicate
counts for matching addresses. Different addresses appear as additions or removals.
Remember a column on this device to reuse it after previewing a matching layout.
Only a layout hash and the column selection are saved locally. Check the mapping
on shared devices. A job's **Review export decisions** shows inclusion, filters,
duplicates and suppression reasons. Download an address-free JSON count receipt
for that review. Downloads always check current rules.
