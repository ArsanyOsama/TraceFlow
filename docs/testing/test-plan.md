# Test plan and evidence limits
Verification checks implementation against specification; validation asks representative users whether the product solves their need. Automated API/PHPUnit/Chrome runs are verification evidence, not customer validation. Actual operators have not performed the specified usability study.

Levels: unit (immutable snapshot), database integration (FEFO, eligibility, rollback, permissions, replay), system/API (two running apps), acceptance scenario (100/60/40/5). Separate PHP processes exercise real PostgreSQL concurrency. A test-only reverse proxy forwards a hold to Operations and discards its first successful reply, testing a real uncertain response after authoritative commit.

Techniques: equivalence partitioning for positive/invalid quantities and role classes; boundary values for expiry day/next day and zero/excess returns; state transitions for NEW/RESERVED/DISPATCHED and DRAFT/BLOCKING/ACTIVE/CLOSED; decision rules for hold, expiry and quarantine eligibility. These do not establish complete branch/statement coverage. No coverage percentage is claimed.

Raw evidence: api-failure-results.json, api-results.json (earlier normal scenario), concurrency-results.json, phpunit.xml, browser-results.json, web-results.json, screenshots/. Keep execution dates and commands. Newer failure-suite results include the strengthened timestamp/state race assertion. Browser evidence checks representative routes/viewports and one catalog form; it does not prove every workflow at every viewport.

Outstanding: transfer/compensation full acceptance, exact return-boundary set, all failure injection points, full cross-app malformed-contract tests, 500-batch/5000-movement/20-user performance, timed backup restore, representative-operator usability, Android run, complete manual table/video and final clean setup. Never substitute planned expected results for observed actual results.
