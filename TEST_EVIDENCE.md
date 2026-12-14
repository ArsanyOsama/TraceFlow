# TraceFlow actual verification evidence
Counts below are executed checks, not requirement-coverage percentages.
- PostgreSQL PHPUnit: 28 tests / 115 assertions, zero failed/errors (phpunit.xml).
- Live API/failure scenario: 21 PASS (api-failure-results.json); includes lost committed-hold reply and two-process hold/dispatch ordering.
- OperationsClient contract examples: 12 PASS (contract-results.json), including malformed/version/identity/connection cases.
- Web/session/security: 19 PASS (web-results.json); anonymous HTML redirects, JSON denials and 15 authenticated pages.
- Chrome: 16 PASS (browser-results.json). Edge: 16 PASS (edge-results.json). Representative routes, real catalog form, desktop and 390-pixel viewport; not every UI path is covered.
- Flutter: no analyzer issues and five widget/client tests passed; actual native Android 16 phone integration: one test, zero failed/skipped. Covers manager login, TF-1042 held/quarantine lookup, named receipt posting, new-batch lookup and Quality case lookup. Camera/QR recognition was not exercised.
- Workload: exact 500 batches / 5,000 movements / 20 concurrent users / 100 reads; p95 1.5213 seconds with four PHP workers/OPcache after four warmups. Preserve 10.9288/3.9828-second failed single-worker baselines.
- Restore: separate empty PostgreSQL cluster, ownership roles, seeded backup and count/quantity checks in 8.415 seconds including initialization (clean-instance-restore-results.json). Earlier same-instance database restore: 1.747 seconds.
- Fresh installation: both Composer installs from lockfiles in clean source folders, new random keys, empty database migrations, receipt/replay and cross-subsystem hold passed (reproducibility-results.json).
- Report: 28 pages, compiled in desktop and direct Tectonic; all pages inspected, seven cover IDs verified, 28 preserved Phase 1 files byte-verified. Landscape implementation-class views reviewed.
Initial test-harness failures and non-fatal native logcat retrieval limitations are preserved. The delivered normal APK is rebuilt from lib/main.dart; its hash/signature checks are recorded separately.

## Human acceptance still missing
manual-cases.csv remains a prepared manual table until humans execute it. Automated tests/screenshots do not replace the rubric's manual video or five-operator usability study. Physical poster printing and individual discussion are team actions. No interviews, ceremonies, participation, grade, printed artifact or human usability result is fabricated.
