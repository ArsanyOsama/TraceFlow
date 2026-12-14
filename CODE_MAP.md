# Code map and safe modifications
| Feature | File / class | Main method | Requirement | Evidence | How to modify |
|---|---|---|---|---|---|
| Identity | operations/app/Services/IdentityService.php | login, verify, logout | FR-01–04 | IdentityRulesTest; HTTP scenario | Keep hashed token persistence, active-user checks and revocation |
| Role gate | operations/app/Http/Middleware/RequireRole.php | handle | FR-28 | negative API/feature tests | Change route roles explicitly; admin is not an automatic business role |
| Catalog | operations/app/Services/CatalogService.php | save, remove | FR-05–07 | CatalogRulesTest | Add validation in CatalogRequest, then service checks and UI fields |
| Receipt | operations/app/Services/ReceiptService.php | receive | FR-08 | API T03–05 | Keep work inside StockCommand; no view-side stock arithmetic |
| Atomic command | operations/app/Services/StockCommand.php | execute | FR-15/26/29 | rollback, 20 replay and race checks | Never move command/audit writes outside the transaction |
| Stock eligibility | operations/app/Services/StockQuery.php | eligible, balances | FR-10/11/13 | expiry/quarantine/hold checks | Preserve Cairo date, independent hold and quarantine rules |
| FEFO | operations/app/Services/FefoAllocator.php | allocate | FR-11 | StockRulesTest | Change ordering here; service delegates selection |
| Dispatch | operations/app/Services/DispatchService.php | create, transition | FR-11–13 | API dispatch/race | Preserve full allocation, version checks and dispatch recheck |
| Transfer/correction | operations/app/Services/TransferService.php | transfer, compensate | FR-09/14 | code present; full acceptance pending | Reasoned compensation only; no historical movement edits |
| Hold authority | operations/app/Services/HoldService.php | apply, release | FR-17/23 | API and concurrent processes | Release every still-reserved line of affected requests |
| Historical trace | operations/app/Services/TraceService.php | snapshot | FR-19 | API T09 | Keep shipped cutoff separate from current stock/returns |
| Immutable value | operations/app/Services/TraceSnapshot.php | constructor, toArray | pattern | TraceSnapshotTest | Retain readonly scalar state; return decoded copies |
| Quality orchestration | quality/app/Services/CaseService.php | confirm, impact, returned, close, release | FR-16–23 | HTTP loss/retry/return/closure | Commit intent first, then remote IO, then confirmation |
| Cross-app client | quality/app/Services/OperationsClient.php | call | FR-28/30 | live integration | Never expose service key to browser/mobile |
| Web forms | resources/views/workspace.blade.php in each app | action-form rendering | UI | Chrome+CSRF create | Add fields to owning WorkspaceController, no business rules in view |
| Tokens/colors | public/assets/traceflow.css in each app | CSS variables | NFR-08 | viewport screenshots | Change --petrol/--teal/--amber in both copies |
| Mobile | mobile/lib/services/api_client.dart | mutate, resume | FR-27/30 | unbuilt source | Preserve persisted command payload and ID across uncertain retries |

Examples: expiry warning threshold is operations/config/traceflow.php → expiry_warning_days. Add a table column by exposing the field in the query and adding its header key in WorkspaceController; Blade already escapes values. Input constraints belong in Http/Requests and domain constraints in Services. A report filter currently filters rendered rows in public/assets/workspace.js; server-side reporting filters/pagination remain a follow-up. Add an API test alongside the affected rule. Follow a route, then its controller, request class and service before editing. Use Git diff to review changes; do not run generator scripts to make small edits.


## Final client and verification additions
mobile/lib/screens/case_lookup.dart: Quality list/detail via owning API. mobile/lib/widgets/command_form.dart: named selectors and original-payload mutation handling. ApiClient: version checks, role identity, pending actor protection and password onboarding. MainActivity.kt: foreground debug-only screen-awake behavior; native JUnit runner is under androidTest. tools/worker-proxy.py preserves redirects/cookies and never retries mutations. tools/verify-clean-install.py and verify-clean-instance-restore.py use isolated databases/clusters. tools/package-final.py produces the two requested archives and manifests.
