# Changelog

## 2.2.0 - 2026-12-30

- Compare each bulk upload with the latest retained job and save a column choice for matching layouts.
- Exclude suppressed addresses before charging credits and on historical CSV downloads. Review the recorded reason and source before restoring an address.
- Preview inclusion decisions and download a count-only JSON receipt.

Existing installations must back up MariaDB and apply `migrations/005_list_suppressions.sql` before enabling this version. Use the five migrations in order for a new installation. Single checks remain separate.

## 2.1.0 - 2026-12-27

- Released the self-hosted PHP application, four database migrations, background worker and retention cleanup.
- Included single checks, duplicate-aware bulk review, filtered report downloads, 89 tools and 42 articles.
- Replaced hosted configuration with local operator grants and opt-in billing and verification adapters.
- Removed hosted analytics, site ownership tokens, external widgets and automatic email-based administrator assignment.
- Added isolated database tests, template settings and a reproducible source archive.
