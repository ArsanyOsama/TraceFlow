# TraceFlow discussion — seven-member practical guide
Everyone must explain the shared architecture, invariant and test result. Allocations below are review responsibilities, not claims about historical authorship.

## Shared sixty-second explanation
TraceFlow coordinates food-batch inventory and quality recalls. Operations owns identity, stock, FEFO reservations, dispatch, holds and physical returns. Quality owns cases and follow-up, calling Operations APIs rather than writing stock tables. Two Laravel MVC apps share one PostgreSQL server with separate schema roles. Browser workspaces and Flutter are clients. Closing a case resolves coordination; releasing its hold is a separate authorized action. Quarantine and expiry can still block stock afterwards.

## Arsany — integration/architecture/identity
Open operations/routes/api.php, operations/app/Http/Controllers/IdentityController.php, operations/app/Services/IdentityService.php, quality/app/Http/Middleware/VerifyIdentity.php and docs/uml/ARCH-02.puml.
- Why two subsystems? Independent stock authority versus recall coordination; website/mobile are interfaces, not subsystem boundaries.
- Why one server/separate schemas? Affordable local setup; separate ownership roles enforce the write boundary. Same server does not imply shared write authority or distributed transactions.
- How identity crosses? Opaque user token verified by Operations; acting-user identity and scoped service credential serve different purposes.
- What process? Fixed academic baseline + iterative Agile increments and Kanban; selected XP tests/refactoring. Do not claim Scrum events or full XP ceremonies that did not happen.

## Philopateer — catalog/inventory
Open operations/app/Http/Controllers/CatalogController.php, operations/app/Services/ReceiptService.php::receive, operations/app/Services/StockQuery.php and operations/app/Services/StockCommand.php::execute.
- Requirement versus rule? FR-08 describes receipt capability; positive quantity and atomic stock/history are constraints on it.
- Why Product/Batch? Product is abstraction; each supplier lot/expiry is an occurrence. SKU/unit are not copied for every lot.
- Why immutable movement history? Corrections append linked compensating records; original attribution/trace remains.
- Why separate on-hand and available? Available excludes reservations and non-eligible stock; a positive physical balance can still be unavailable.

## Mina — dispatch/testing/presentation
Open operations/app/Services/DispatchService.php::transition and FefoAllocator.php::allocate.
- FEFO? Earliest eligible expiry, then received_at and UUID; full quantity or rejection.
- Delegation? DispatchService owns transition orchestration; FefoAllocator owns selection policy; StockQuery owns shared eligibility.
- Reserve versus confirm? Reservation commits independently; confirmation rechecks state/version/eligibility in a later transaction.
- Why locks plus expected_version? Locks serialize concurrent authoritative changes; versions reject stale client intent. The advisory lock is deliberately coarse, limiting write throughput.

## Kerolos — cases/recovery
Open quality/app/Services/CaseService.php::create/confirm/impact/returned/close/release, quality/app/Services/OperationsClient.php::call and operations/app/Services/HoldService.php.
- Case versus hold states? DRAFT/BLOCKING/ACTIVE/CLOSED are coordination; hold state is orthogonal PENDING/ACTIVE/RELEASE_PENDING/RELEASED.
- Lost reply? Intent is durable; O may have committed. Keep BLOCKING and reconcile the same command through authoritative status.
- Why verified return? Receipt back into quarantine is limited by actual shipped allocation less already verified returns.
- Why closure is not release? Resolved recipient communication does not prove stock safe or all quantities recovered.

## Reem — UML/requirements
Open docs/srs/main.tex, docs/srs/diagrams/UCD-01.tex, docs/uml/SEQ-HOLD.puml, ERD-OPS.puml and MVC-QRS.puml.
- Include direction? Base use case points to always-required included behavior; stock action requires eligibility.
- Extend direction? Optional manual input points to base UC-02 at existing-batch identification; no forced close->release edge.
- SSD versus sequence? SSD shows actor/system events; detailed sequence shows actual internal collaborators and local transactions.
- Domain class versus implementation class versus ERD? Concepts/responsibilities; actual PHP classes/methods/dependencies; physical tables/keys/types. Query Builder rows are not invented Eloquent classes.
- Object versus communication? An instance snapshot versus numbered interactions among instances; see course Lecture7/Tutorial7.

## Shahd Mohamed — Android/API boundary
Open mobile/lib/main.dart and mobile/lib/services/api_client.dart.
- How clients connect? Both versioned APIs with opaque tokens, no direct database access.
- Why USB reverse? The local debug build uses127.0.0.1:8000/8001 on the phone forwarded to the workstation.
- What really passed? Five Flutter tests, analysis, one native physical integration test with six checks. Final normal APK replacement was storage-blocked; camera is not claimed verified.
- Uncertain mutation? Retain original command/payload, show pending outcome and retry safely; changing request identity can duplicate a business effect.

## Shahd Ashry — interface/poster/responsiveness
Open operations/resources/views/workspace.blade.php, operations/public/assets/workspace.js, quality/resources/views/workspace.blade.php and docs/poster/POSTER_FINAL_CONTENT.md.
- Why explicit feedback? A confirmation banner represents acknowledged outcome; the user refreshes records before the next versioned action.
- Responsive evidence? Representative Chrome and Edge desktop/390px checks; no unmeasured percentage of UI coverage.
- Poster? Approved V6.1 The Connected Batch,60x100cm; authentic runtime screenshots are required alongside illustrations. Print master/proof/printing remain actual hand-in tasks.

## Every member: testing and evidence
- Verification versus validation: correctness against specification versus fitness for representative user needs.
- Test levels: snapshot unit test, real PostgreSQL integration, two-app API integration, browser and Android system checks, human acceptance/usability.
- Techniques: role/input equivalence classes; zero/excess boundary values; request/case state transitions; use-case scenario. Do not claim statement/branch coverage without measurement.
- Current automated counts:28 PHPUnit/115 assertions;21 live API;12 contracts;19 web/security;16 Chrome;16 Edge;5 Flutter;1 native phone integration.
- Performance: p95 1.52s only for four workers/OPcache after four warmups at the exact workload; single-worker failures preserved.
- Restore:8.42s including fresh local PostgreSQL cluster setup, not a second-machine disaster drill.
- Human tests: identify real tester/date/actual result/video time; prepared expectations and screenshots are not a completed manual video.
- Requirement trace: choose FR-17 -> UC-05 -> architecture/hold sequence/ERD -> MAN-06 -> actual execution evidence.

## Safe live modification exercises
1. Change a UI label in workspace.blade.php or a color token in assets/traceflow.css; refresh and inspect both viewport sizes. Explain View responsibility. Restore only your exercise edit afterwards.
2. Trace Quantity validation from FormRequest to ReceiptService and StockCommand. Explain where changing a business rule would require requirement, tests and diagrams to change; do not casually weaken the positive-quantity rule.
3. Explain how a proposed FEFO change belongs in FefoAllocator; point to tests and tie-break logic before editing. Do not replace policy during the assessed demonstration without a corresponding requirement/test.
Before discussion, each member independently traces one input from route -> validation/controller -> service -> owning persistence/API -> response and explains one rejected case.
