# Executed test evidence — 14 December 2026
| Check | Executed result | Artifact |
|---|---|---|
| Two-app HTTP + deliberately lost committed-hold reply | 21 checks PASS | docs/testing/api-failure-results.json |
| PostgreSQL PHPUnit after formatting | 18 tests / 59 assertions; zero failures/errors | docs/testing/phpunit.xml |
| Chrome representative routes, catalog form and viewports | 16 recorded checks PASS | docs/testing/browser-results.json + screenshots |
| Session/CSRF login and server-rendered pages | 15 page checks PASS | docs/testing/web-results.json |
| Hold/dispatch race | Two actual PHP processes and PostgreSQL connections; observed serialized outcome | docs/testing/concurrency-results.json |
| SRS | Built-in compiler and direct Tectonic success; exported24-page PDF; all page layouts reviewed in rendered contact sheets | docs/srs/TraceFlow-Phase2-Checkpoint.pdf |
| UML | 17 PlantUML sources rendered as SVG without syntax errors; selected views inspected | docs/uml/ |

Commands: `python tools/run-local.py --failure`, `--unit`, `--browser`, `--web`. Runtime: PHP8.4.28, Laravel12.77.0, PostgreSQL17.6, PHPUnit11.5.58; Chrome version is recorded in browser-results.json. Laravel Pint1.32.3 formatted60 PHP sources before the final regression. Both Composer manifests/locks were validated; Quality's content hash was refreshed without changing dependency versions.

The API result count is **21**, correcting an earlier progress estimate of20. The normal16-check file is an earlier run, not another independent set to add to21. Browser/page checks overlap; counts are not unique requirement coverage. No statement/branch coverage percentage is claimed.

Verified examples: receipt replay and changed-payload conflict; invalid quantity and role/service denials; FEFO; Cairo expiry-day policy; whole-request hold invalidation; transfer conservation and linked compensation; cancellation; immutable database history and readonly snapshots; rollback; twenty-command replay; lost acknowledgment/BLOCKING/status reconciliation; historical shipment tracing; duplicate/excess return rejection; quarantine; closure without release; last-admin/temporary-password rules; reference-protected catalog changes.

Manual test CSV is **NOT RUN**. No actual manual video, five-operator usability study, Android execution, 500-batch performance measurement, timed backup restore, final clean installation, real Jira board activity or project GitHub publication has been verified. Read REQUIREMENTS_TRACEABILITY.md for partial acceptance gaps. Passing these automated checks does not declare the project submission-ready.
