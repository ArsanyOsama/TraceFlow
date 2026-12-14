# TraceFlow in five minutes
TraceFlow is a packaged-food inventory and recall-coordination prototype. A batch has a product, supplier lot and expiry. We need to know what remains in the warehouse and who received earlier shipments when a quality issue appears.

Operations owns stock. It records receipts, positions, immutable movements, reservations and dispatch. Quality owns cases, recipient follow-up and recovery coordination. The two Laravel apps run independently and use authenticated APIs. They share one PostgreSQL server through separate schemas and database roles. Quality cannot directly write Operations stock. The website and Flutter app are clients, not the two business subsystems.

FEFO means first expiry, first out. We sort eligible stock by expiry, first receipt time and batch ID. Reservations require the entire quantity. A reservation changes reserved quantity, not physical stock. Dispatch rechecks eligibility. A hold blocks a batch; quarantine is a storage classification. Returned stock enters quarantine. Closing a case records resolved coordination and does not release its hold. Releasing one case's hold does not clear other holds or override expiry/quarantine.

Example: receive100, dispatch35 to A and25 to B, hold the remaining40, trace60 historically shipped, verify5 returned into quarantine. On-hand becomes45; historical shipped stays60; quarantine is not available. All quantities are synthetic coursework data, not market validation.

Why this is engineering: operations have states, permissions, transaction boundaries and failure outcomes. MVC separates rendering/controllers/domain logic; layers separate presentation, business rules and persistence. A command UUID plus payload hash makes retries replay an earlier effect. PostgreSQL transactions commit stock, movement, command and audit together. Stock writes use a conservative global transaction advisory lock plus sorted batch locks. That simplifies correctness while limiting throughput; the performance target is not yet measured.

If a hold reply disappears, Quality remains BLOCKING, even if Operations already protected the stock. On retry, Quality queries authoritative hold status and reconciles. The fault-injection HTTP proxy tested this exact case. A separate-process PostgreSQL race tested both services competing for stock authority; evidence is in docs/testing/concurrency-results.json. One observed race is not exhaustive concurrency or performance proof.

The process is structured requirements baseline plus iterative incremental Agile, Kanban and selected testing/refactoring practices. We do not claim Scrum roles/ceremonies or pair programming that did not occur. Waterfall alone would expose integration too late; full Scrum adds unestablished roles/events. The baseline and linked tests still give discipline.

Patterns: Product/Batch is Abstraction–Occurrence; DispatchService delegates selection to FefoAllocator; TraceSnapshot is final readonly with scalar JSON state, so clients cannot change history through references. See code, UML and tests rather than memorizing labels.

Current limits: Flutter is source-only; manual video, human usability validation, complete requirement coverage, performance/backup checks, real Jira activity and GitHub destination remain pending. Poster brief/materials are prepared for image generation; the physical print is still a team action.
