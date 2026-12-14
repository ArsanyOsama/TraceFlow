# Actual defects and fixes
| ID | Observed failure | Fix / verification |
|---|---|---|
| ENV01 | C: filled while extracting the downloaded PostgreSQL package | Removed only this session's unused extraction/archive files; kept minimal server binaries. Monitor free space. |
| ENV02 | PHP permission probes report workspace cache/test files not writable/readable | Process-temp framework caches and test copies only in detected Codex sandbox; no vendor patch. Actual app/tests now execute. |
| D01 | Catalog validation interpreted schema-qualified names as missing connection ops | Explicit pgsql schema-qualified validation and domain catalog checks; API/catalog suites pass. |
| D02 | Browser mobile table squeezed UUIDs/statuses into narrow character columns | Scrollable table width and no-wrap status labels; Chrome390px capture/check passes. |
| D03 | Reconciliation retry by a different authorized officer could conflict with original actor hash | Query authoritative case hold status before applying; lost-acknowledgment regression passes. |
| D04 | Previously successful return replay rejected after later case closure | Persisted intent/replay checked before current-state restriction for new returns; API T20 passes. |
| T01 | Account-creation test expected200 but Laravel returns201 | Corrected test to assert Created, preserving conventional response behavior. |
| DOC01 | Earlier implementation summary undercounted API checks as20 | Count directly from current raw result:21. Earlier16-check run is not added again. |
| DOC02 | Earlier SRS proposed physical field names differed from executable schema | Working dictionary synchronized and explicit mapping/open-gap log added; baseline preserved. |

Open issues are in PROJECT_STATE.md and REQUIREMENTS_TRACEABILITY.md, not presented as resolved defects.
