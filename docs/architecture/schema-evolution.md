# Physical schema mapping and open gaps
The unchanged Phase 1 SRS remains in docs/baseline/phase1. The Phase 2 migration SQL is authoritative for the current executable checkpoint; working SRS table fields are synchronized to that SQL. These are implementation mappings, not a claim that all planned behavior is finished.

| Baseline physical term | Executable checkpoint | Rationale / status |
|---|---|---|
| password_hash / must_change / roles text[] | identity.users.password / must_change_password / roles jsonb | Conventional field names; hashed passwords and role semantics retained |
| batch lot / expiry / first_received_at | supplier_lot / expiry_date / received_at | Explicit units and meaning; identity tuple preserved |
| positions.on_hand + position version | qty + batch version | Batch lock/version and conservative global advisory lock protect stock decisions; no independent position version |
| requested_qty | dispatches.qty | Physical name refinement; positive integer full request preserved |
| hold active + applied_at | released_at IS NULL + effective_at | Active state derived from release timestamp; per-case identity preserved |
| REVERSAL movement label | COMPENSATION | Reasoned linked receipt/transfer correction; no dispatch reversal replacing return |
| framework token/session support | identity.tokens; file web sessions | Hashed opaque credentials, 8h expiry, revocation, separate cookies and CSRF |
| release intent support | qrs.cases.release_request_id | Stable persisted release command identity |

Earlier dictionary active/contact metadata and selected maximum lengths differ from the current schema. Missing metadata/archival capability remains a baseline gap; it has not been silently approved away. Some baseline domain diagrams use conceptual names (RecallCase/RecallService); implementation views use CaseService and Query Builder stdClass records. Keep those views explicitly separated.

Hold effective_at is recorded inside the authoritative serialized transaction. Protection becomes visible on commit. Since dispatch uses the same transaction/batch serialization, earlier committed dispatches precede that cutoff and later attempts observe the hold. It is not a separately measured PostgreSQL wall-clock commit timestamp.


## 14 December 2026 — catalog baseline metadata restored
Migration 2026_12_14_000002 adds active (default true) to products/partners/locations, nullable partner contact (254), and unique location code (40). Existing locations receive generated L-UUID codes. APIs accept optional metadata for backward compatibility; updates preserve omitted active/code fields. Web catalog updates expose metadata and archive/reactivate actions. Product archiving is blocked while stock or pending requests exist; location archiving requires zero stock/reservations; destinations with pending requests cannot be archived. Receipts, new dispatches, transfers and verified returns reject inactive catalog destinations as applicable. Historical joins remain available; no referenced record is deleted.
