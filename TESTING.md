# Verification

Run `bash tests/check.sh` in a clean checkout with PHP 8.3, its documented extensions and Node.js. It lints PHP and JavaScript and exercises syntax failures, library counts, pack lookup, list deduplication, changed balances, account binding and replay rejection without provider access.

Run `bash tests/integration.sh` as an unprivileged Linux user with Python 3, mariadb-install-db, mariadbd and the mariadb client. It creates a temporary socket-only database, applies five migrations and starts a loopback PHP process. It exercises registration, operator restrictions, preview, debit, replay, filtered export, grants, deletion, worker and cleanup. It supplies its own configuration. Never substitute your application database.

Manual release checks include keyboard navigation, narrow screens, mapping a sparse first worksheet, changing a list after preview, deleting a job and confirming the export disappears. Test paid integrations separately in an authorized sandbox. The suite does not establish deliverability, live checkout, browser compatibility on every device or a security certification.

The MariaDB flow covers stale approval rejection, exclusions on reimport and
historic downloads, review before restoration, counts and receipt privacy.
Check saved column selection manually by reopening a CSV with the same header.
