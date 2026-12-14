# Read this first — TraceFlow in brief

TraceFlow helps a small packaged-food distributor find what happened to a batch, stop affected stock from being dispatched, identify recipients and record physically verified returns.

It has two connected business subsystems. **Operations** owns products, partners, locations, receipts, stock movements, FEFO reservations, dispatch, authoritative holds and returns. **Quality & Recall** owns cases, recipient follow-up, coordination and closure. Quality uses Operations APIs and cannot write its stock tables. The two websites and Flutter Android app are clients of those business subsystems.

## The demonstration story
Look for supplier lot **TF-1042**:
1. Receive 100 cartons.
2. Dispatch 35 and 25 to two destinations: 60 shipped.
3. Apply a quality hold: 40 normal-storage cartons are protected.
4. Physically verify five returned cartons into quarantine.
5. Current on-hand is 45 (40 normal + 5 quarantine), historical shipped remains 60, and availability is zero while held.
Closing coordination never releases a hold. Explicit release affects only that case; quarantine, expiry or another hold can still prevent dispatch. Other seeded batches demonstrate near-expiry and quarantine, so warehouse-wide totals differ from TF-1042 totals.

## Run it
From the main D: workspace, run:
    python tools/run-local.py --scaled
Use --database-running only if PostgreSQL is already running under your control. Keep the command open. The default one-worker profile is convenient for one operator; the measured 20-user target requires the documented four-worker profile.

- Operations: http://127.0.0.1:8000/
- Quality: http://127.0.0.1:8001/
- Manager: manager@traceflow.test
- Quality officer: quality@traceflow.test
- Operator/admin: operator@traceflow.test / admin@traceflow.test
- Local synthetic password: TraceFlow-demo-2026!

These are local demo accounts. The real private .env files and development database are excluded from the packages. Fresh-machine installation is in docs/installation.md. The APK uses USB forwarding to the two local API ports; read the Android folder instructions.

## What to explain to the TA
The stock ledger is append-only. Corrections create linked compensating movements. A single Operations transaction protects projections, movements, allocations, command receipts and audit together. FEFO allocates the complete quantity or rejects without a partial reservation. Holds and dispatch share serialized decisions.

A timeout is uncertain: Operations might already have committed. Reuse the original UUID/payload; Quality stores intent before network I/O and reconciles status. A verified return is bounded by its actual shipped allocation and always enters quarantine. A recipient acknowledgment does not create stock.

Three patterns are implemented: Product/Batch as Abstraction–Occurrence; DispatchService delegates to FefoAllocator; TraceSnapshot is an immutable readonly JSON value. The course process is a structured baseline plus iterative Agile increments, Kanban flow and selected XP testing/refactoring practices. Rigid waterfall delays integration feedback; full Scrum adds events/roles the team has not actually practiced. Do not claim ceremonies or pair programming happened.

## Seven-member review allocation
These are intended review/explanation responsibilities, not fabricated historical contributions:
- Arsany: integration, architecture, identity, setup and final evidence.
- Philopateer: catalog and inventory screens/rules.
- Mina: dispatch, research, test demonstration and presentation.
- Kerolos: quality cases, historical tracing and recovery.
- Reem: UML, report alignment and report/audit explanations.
- Shahd Mohamed: Android workflow and client/API behavior.
- Shahd Ashry: visual identity, approved V5 poster handoff and responsive UI review.

## Read the result honestly
28 PHPUnit tests / 115 assertions, 21 live API checks, 12 consumer contract checks, 19 web/session/security checks and 16 Chrome plus 16 Edge checks passed. Five Flutter widget/client tests passed. The 20-user workload achieved p95 1.5213 seconds only on the documented four-worker setup after four warmups; both failed single-worker baselines are retained. Fresh-instance backup restore passed in 8.415 seconds (same computer, separate PostgreSQL cluster); the earlier same-instance result was 1.747 seconds. Clean installation of both backends passed.

The real Android 16 phone workflow passed one native integration test with zero failed/skipped tests, covering both backends; the verification file supplies exact checks. Camera scanning remains untested. Automated screenshots/tests are not the required human manual test/video. Five-person usability validation, discussion rehearsal, approved V5 print-master import/printing and actual private-project access remain team actions. Read the acceptance matrix before submitting.


The final normal APK is rebuilt and signature-verified. Its replacement installation is currently blocked by phone internal storage; free additional space and install the supplied normal build. The earlier native physical workflow PASS is retained.
