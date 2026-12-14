# TraceFlow engineering blueprint
Warehouse Operations owns identity, catalog, immutable stock ledger, positions, reservations, dispatch and holds. Quality owns cases, orchestration and recipient follow-up. Operations is authoritative. Quality uses authenticated REST + acting-user credentials and a scoped server-side service secret; it has no stock SQL access.

Routes -> controller -> validated request -> business service -> transaction/models. Blade templates render data without stock calculations. PostgreSQL provides integrity and locking. Flutter uses the same APIs and keeps request IDs during uncertainty. No offline mutations.

Modules: M01 identity; M02 catalog; M03 inventory; M04 dispatch; M05 cases/holds; M06 historical impact; M07 recovery; M08 reporting/audit.
Patterns: Product/Batch Abstraction-Occurrence; DispatchService delegates FEFO; readonly scalar/array-only TraceSnapshot immutable value. Each needs actual implementation and test evidence.

Critical rules remain BR-01–13. Expiry uses Cairo date, expiry-day allowed. Hold and quarantine differ. Closing does not release. Release is per-case. All-or-nothing reservation. Immutable movements use linked compensation. Uncertain hold stays BLOCKING until O confirms. No direct stock writes from Q.

Detailed code/model/test links live in REQUIREMENTS_TRACEABILITY.md. Current acceptance state lives in PROJECT_STATE.md. A planned deliverable does not count as verified.
