# Phase1 use-case correction log
Original UCD-01 is unchanged under docs/baseline/phase1. The Phase2 general view preserves UC-01–08 as trace groups; detailed views split independent goals with suffixes. Manager generalizes Operator because code permits managers to perform the same warehouse operations; Administrator does not automatically inherit business permissions.

| Relationship | Decision and evidence |
|---|---|
| Reserve → Check stock eligibility, «include» | Required shared behavior, implemented through FefoAllocator→StockQuery::eligible. Arrow points to included behavior. |
| Dispatch → Check stock eligibility, «include» | Required recheck, DispatchService→StockQuery::eligible. Reservation is not dispatch. |
| Manual identification → Identify batch, «extend» | Conditional input alternative at extension point capture identifier, when manual entry selected/camera unavailable. Flutter source only; device verification pending. Arrow points toward base. |
| Receipt validation | Retained as a step in UC-02 rather than an artificial shared-goal include. |
| FEFO | Retained as an algorithm step and code delegation, not an invented actor goal. |
| Reconcile uncertain hold | Independent user-initiated recovery goal/exception flow after uncertainty. Do not force a chronological extend dependency. |
| Close → Release | No relationship: closing coordination does not release stock. Separate authorized goals, states and tests. |

Detailed UC-01–08 remain in the IEEE report. UC-04.R preconditions: authorized operator/manager, NEW request and current version; trigger: Reserve; success: complete eligible FEFO allocation; insufficient/stale: no partial stock mutation; postcondition: RESERVED. UC-04.D requires RESERVED/current version; recheck hold/expiry/location; success DISPATCHED with immutable movement; conflict leaves no partial dispatch. Linked FR-11–13/29, AC-11–13/29.

UC-05.H trigger: officer confirms case; precondition DRAFT/BLOCKING with current version; persist BLOCKING intent; query O status; apply only if absent; ACTIVE only after authoritative confirmation. Exception: unavailable/lost response returns explicit error and retains BLOCKING; retry queries original case/command. Linked FR-16–18 and AC-16–18.

UC-02.I extension point: capture identifier. Scan supplies internal UUID; manual entry is the alternative. Authorized backend lookup returns details or explicit not-found/authorization/network failure. No stock effect occurs merely by identification. Linked FR-27 and AC-27; mobile execution remains pending.
