# Operating and developing Mail Forge

The public front controller dispatches routes. src/bootstrap.php manages sessions, account changes, credit transactions and optional checkout. src/list_review.php parses preview and confirmation with the same rules. Keep the user, credit type, balance, mapping and input tied to the short-lived receipt. Recheck the balance in the debit transaction. Inspect the dashboard after any interrupted submission.

## Data and external services

- src/validator.php handles Simple checks. Only test with data you have permission to process. Never use production lists as fixtures.
- Set MILLIONVERIFIER_API_KEY only if you intend to submit addresses externally. Advanced single checks run directly. Bulk work uses upload, polling and report retrieval through ops/worker.php. Monitor the provider balance separately from local grants.
- For optional sales, replace sample prices in mf_packs and the calculator, adapt policies and support details and set an HTTPS APP_URL without a trailing slash. Configure your own Stripe Checkout credentials and a signed checkout.session.completed webhook at /webhooks/stripe/. Set STRIPE_SECRET_KEY, STRIPE_WEBHOOK_SECRET and ENABLE_BILLING=yes together. Test in a sandbox before any live use. Keep old pack definitions until pending checkouts settle. Never enable a payment method you cannot fulfill.
- Registration always creates an ordinary user. Restrict registration at the reverse proxy on private deployments. Operator promotion is CLI-only. Disable error display, protect logs, rotate credentials and test restoration before upgrades.
- The original vendor notices travel with the browser utilities. Review bundled scripts manually when updating. There is no package manager for these assets.

## Releasing

Check VERSION, MF_VERSION, tests, changelog and the release archive name. Run both test scripts, inspect the staged paths and confirm that the archive contains no runtime files. After review, build from the exact tag with bash ops/package.sh in a Git checkout. Use GitHub Releases to distribute the archive and SHA256SUMS.

## Release checks for 2.2.0

Version 2.2.0 requires migration 005. Keep account checks on both the job and its export. Check suppressions again inside the debit transaction. Verify the review receipt with an excluded address and again after restoring it.
