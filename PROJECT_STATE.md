# TraceFlow project state â€” 14 December 2026

Primary workspace: D:/ECUjourney/ECU/Year 3/Sem 5/Software Engineering/Project/Traceflow. The C: copy is a backup; all new work is on D: using explicit filesystem approval. All 20,972 copied files initially matched SHA-256. The submitted Phase 1 baseline remains byte-identical (28 files verified).

## Actual verified increments
- 28 PostgreSQL/PHPUnit tests / 115 assertions passed, including five real post-write command-failure rollback scenarios and non-sensitive identity audit.
- 21 live API checks passed, including lost committed-hold response, status reconciliation, verified-return limits and a separate-process hold/dispatch race.
- 12 OperationsClient contract checks passed; canonical /api/v1 routes and version/shape validation execute.
- 19 web/session/security checks, 16 real Chrome and 16 real Edge route/form/responsive checks passed after correcting Quality's anonymous-browser redirect and the scaled proxy's redirect/cookie handling.
- Workload: exactly 500 batches, 5,000 movements, 20 concurrent users, 100 reads; p95 1.5213 s on four PHP workers/OPcache after four explicit warmups. Retain failed single-worker baselines (10.9288 s / 3.9828 s). Default single-worker mode does not meet the 2 s target.
- Same-instance isolated backup restore: 1.747 s; 500 batches / 5,000 movements / 5,000 units verified.
- Flutter 3.50.3 / Dart 3.14.3 installed on D:, dependencies locked, no analyzer issues; five widget/client tests passed. Real arm64 debug APK built and successfully installed/launched on the authorized Android 16 DNY_NX9 phone. Native on-device integration passed: 1 test, zero failed/skipped, covering manager login, held/quarantine lookup, receipt, new-batch lookup and Quality case lookup. JUnit and actual build/test logs are retained.
- 28-page updated Phase 2 SRS compiled with both the desktop compiler and direct Tectonic. All pages inspected; implementation-class pages improved to landscape. Seven cover IDs verified. Final PDF SHA-256/layout QA passed; final changed evidence/limitation pages inspected.

## Live projects and demonstration
Private GitHub source published: https://github.com/ArsanyOsama/TraceFlow (initial source merge commit 0c50d2263b0671ae8de67480942c6a9b6bc9e334). Final source commit/push is recorded in docs/audit/git-final-evidence.json; the offline bundle accompanies delivery.
Private Jira: https://traceflow-ecu.atlassian.net/jira/software/projects/TF/boards/2. Epic TF-1, 17 linked tasks TF-2â€“TF-18, actual progress comments. Intended team owners are not fabricated account assignments.
A separate traceflow_demo database was seeded via real migrations/APIs. TF-1042: received100, shipped60, held normal40, returned quarantine5, on-hand45, available0. Additional near-expiry/quarantine batches and a draft case are deliberate. Original test database was preserved. See docs/testing/demo-scenario.json.

## Current delivery gate
Clean-install verification passed for both backends. A separate fresh PostgreSQL-instance restore passed in 8.415 seconds. Normal lib/main.dart arm64 debug APK rebuilt; Android signature, ZIP integrity and entrypoint verification passed. Final replacement installation is BLOCKED by insufficient internal phone storage, after the earlier native physical workflow passed. No unrelated phone data was removed. The eight-folder delivery and both requested final ZIPs are generated and checked by tools/package-final.py; FINAL_DELIVERY_AUDIT.json records actual completed archive hashes, sizes and CRC results. Do not treat filenames as unconditional submission acceptance.

## Human acceptance still required
Manual test table and actual human demonstration video; five-operator usability study; individual discussion/rehearsal; approved V5 print-master import and physical printing; actual teammate/TA private-project access. No human execution or printing is fabricated. Approved V5 preview is imported; the print PDF has not been found locally. Do not recreate the approved poster or label an incomplete package submission-ready.


## Final delivery handoff
Root outputs: TraceFlow_Final_Submission.zip and TraceFlow_Complete_Master_Package.zip; organized folder TraceFlow Final Delivery. The final archive audit is separate to avoid circular hashes. Source excludes private environments, dependency/runtime caches and signing keys. Final normal APK installation still needs phone storage; manual video/table, usability, print master/printing, discussion and private account access remain human gates.

## Academic closure revision (14 December2026)
Current report/source corrections supersede the previous ZIP contents for university submission. Original eight general UCs restored with justified include/extend; implemented ERDs/internal interactions, all four MVC views, patterns/object/communication/package models and full manual template embedded. Current human MT observations are NOT RUN. Approved poster is V6.1 The Connected Batch,60x100cm; V5 historical. Final archives will be rebuilt after genuine human results and approved final assets arrive. See docs/testing/manual/START_HERE.md, docs/testing/usability/RUN_STUDY.md and docs/poster/POSTER_FINAL_CONTENT.md.

Verified academic increment:35-page edition2.2 compiled in desktop/Tectonic; all35 pages visually inspected;22 diagram figures embedded; original28 baseline files and seven IDs reverified. Full official MAN template is in the report.24 guided steps remain NOT RUN; no manual video or five-person result has arrived. Both login pages returned200. Phone is currently disconnected (adb lists no device). New final poster approval is V6.1,60x100cm; approved print/native assets are still missing. Previous ZIPs remain superseded pending these human evidence gates.
