# TraceFlow manual acceptance — start here
Official records MAN-01..10 remain unchanged. MT steps map to them; PASS requires all relevant subchecks with genuine observations and video.

## Before recording
1. Open Operations http://127.0.0.1:8000/login and Quality http://127.0.0.1:8001/login. Already running servers may be reused. If unavailable, start python tools/run-local.py --scaled; add --database-running only when PostgreSQL already runs. Never start duplicate servers on occupied ports.
2. Accounts: operator@traceflow.test, manager@traceflow.test, quality@traceflow.test. Local synthetic password: TraceFlow-demo-2026! Use a fresh browser profile if stale sessions confuse roles.
3. Read session-data.json for unique product/catalog labels. Create them manually; do not reuse TF-1042 or reset a database. Copy returned UUIDs/prefixes to notes.
4. Capture only the browser/app region with microphone. Windows Snipping Tool recording may open with Win+Shift+R; select the region and enable microphone if supported. Otherwise use an installed recorder. Test ten seconds first; verify readable text and audible voice.
5. Save to docs/testing/manual/video/TraceFlow_Phase2_Manual_Test_Execution.mp4. Supplementary clips can cover replay/fault/Android. No recording has yet been made by this preparation.
6. AFTER each step fill observations.csv: Actual result, PASS/FAIL/BLOCKED, real Tester, date, relative Video file, start/end times, evidence/defect. Keep failed runs; label retests.

## Recording order
Group A: MT-01,02,03.
Group B: MT-04,05,06,21,07,08,22.
Group C: MT-09..18.
Group D: MT-20,23,24 and Android MT-19.
Do21/22 BEFORE09. FEFO, RETRY and MOBILE use separate products; MAIN starts dispatch with100.
After every successful form action click Refresh records before the next versioned operation. Use the correct eight-character request/case prefix. Zero/negative may be browser validation: label it accurately.

## Narration
Opening: TraceFlow has two independently runnable business subsystems. Operations owns stock and identity; Quality owns coordination and calls Operations APIs. We will compare manual observations with test expectations.
For each step say the MT/MAN IDs, input and expectation; perform it; show feedback/result rows; say the actual result and PASS/FAIL/BLOCKED.
Target15–20 minutes for the core scenario if comfortable; extra tests may be supplementary labeled clips. No TA duration was supplied. Do not hide failures or invent timestamps.

## Session labels
- status: PLANNED; not executed
- session: 20261214-1504
- main_product: MAIN-20261214-1504
- main_lot: MAIN-LOT-20261214-1504
- fefo_product: FEFO-20261214-1504
- retry_product: RETRY-20261214-1504
- supplier: Supplier-20261214-1504
- destination_A: Destination-A-20261214-1504
- destination_B: Destination-B-20261214-1504
- normal_A: Normal-A-20261214-1504
- normal_B: Normal-B-20261214-1504
- quarantine: Quarantine-20261214-1504
- main_expiry: 2027-06-30
- note: Create through UI; use product names as unique SKUs. MAIN100/60/40/5 story is isolated. Existing TF-1042 untouched.

## Exact execution cards

### MT-01 → MAN-01 | FR-01/02;AC-01/02
Role: operator. Page/target: 8000/login.

Do: Wrong password, then correct operator login. Logout and revisit /inventory.

Expected: Wrong login rejected; correct login works; after logout protected page redirects.

Record actual result, tester/date, status and real video time range in observations.csv.

### MT-02 → MAN-01 | FR-28;AC-28
Role: operator. Page/target: 8000/accounts.

Do: As operator type /accounts directly.

Expected: 403 denial; account maintenance forbidden.

Record actual result, tester/date, status and real video time range in observations.csv.

### MT-03 → MAN-02 | FR-05–07;AC-05–07
Role: manager. Page/target: 8000/catalog.

Do: Create MAIN, FEFO and RETRY products, unit carton; supplier; destinations A/B; Normal A/B and Quarantine. Use session labels below. Edit unused product. After MT-04 attempt MAIN unit change and deletion of referenced location.

Expected: Valid records saved; used unit change and referenced deletion rejected.

Record actual result, tester/date, status and real video time range in observations.csv.

### MT-04 → MAN-03 | FR-08;AC-08
Role: manager. Page/target: 8000/receive.

Do: MAIN product, supplier, MAIN-LOT, expiry2027-06-30, Normal A, Quantity100. Confirm then Refresh records. Save batch and movement UUIDs.

Expected: Exactly100 on-hand and one receipt movement.

Record actual result, tester/date, status and real video time range in observations.csv.

### MT-05 → MAN-03 | FR-08/15;AC-08/15
Role: manager. Page/target: 8000/receive.

Do: Try Quantity0 then -1; record browser versus server rejection accurately; recheck MAIN stock.

Expected: No new movement; MAIN stays100.

Record actual result, tester/date, status and real video time range in observations.csv.

### MT-06 → MAN-04 | FR-09;AC-09
Role: manager. Page/target: 8000/transfer.

Do: Read current MAIN version in Inventory. Transfer5 Normal A to Normal B. Save transfer movement ID. Do MT-21 before dispatch.

Expected: Normal A95 + Normal B5; total100.

Record actual result, tester/date, status and real video time range in observations.csv.

### MT-07 → MAN-05 | FR-11/29;AC-11/29
Role: manager. Page/target: 8000/receive then /dispatch.

Do: For FEFO product receive EARLY10 exp2027-03-31 and LATE10 exp2027-09-30, Normal A. Create outbound15 to A, date today. Refresh; Reserve matching request prefix. Inventory shows reserved per lot. Cancel reservation afterwards.

Expected: EARLY reserved10; LATE reserved5. Cancel releases both; stock20 remains.

Record actual result, tester/date, status and real video time range in observations.csv.

### MT-08 → MAN-05 | FR-11;AC-11
Role: manager. Page/target: 8000/dispatch.

Do: FEFO product outbound999, date today, destination A. Refresh and Reserve.

Expected: Insufficient stock rejected; no partial allocation; reserved0.

Record actual result, tester/date, status and real video time range in observations.csv.

### MT-09 → MAN-05 | FR-12/13;AC-12/13
Role: manager. Page/target: 8000/dispatch.

Do: MAIN outbound35 to A, today. Refresh, Reserve matching prefix; refresh, Confirm; refresh. Repeat25 to B. Save both request IDs.

Expected: Both DISPATCHED; MAIN on-hand40; shipped60.

Record actual result, tester/date, status and real video time range in observations.csv.

### MT-10 → MAN-06 | FR-16;AC-16
Role: quality. Page/target: 8001/cases.

Do: Open MAIN case; concern Synthetic seal-integrity exercise. Refresh; save case UUID/prefix.

Expected: Correct batch/reason; DRAFT.

Record actual result, tester/date, status and real video time range in observations.csv.

### MT-11 → MAN-06 | FR-17/18;AC-17/18
Role: quality. Page/target: 8001/cases.

Do: Confirm / reconcile MAIN hold; refresh Quality and Operations Inventory.

Expected: Case ACTIVE, hold ACTIVE; on-hand40; available0.

Record actual result, tester/date, status and real video time range in observations.csv.

### MT-12 → MAN-05/MAN-06 | FR-17/29;AC-17/29
Role: manager. Page/target: 8000/dispatch.

Do: Create MAIN outbound1 to A, today; attempt Reserve.

Expected: Held stock rejected; request NEW; stock unchanged.

Record actual result, tester/date, status and real video time range in observations.csv.

### MT-13 → MAN-07 | FR-19/20;AC-19/20
Role: quality. Page/target: 8001/cases then /recovery.

Do: Refresh historical impact for MAIN. In Recovery show A/B shipments; acknowledge one follow-up with synthetic evidence; refresh.

Expected: Historical35+25=60 is separate from held40. Two follow-ups; acknowledgment adds no stock.

Record actual result, tester/date, status and real video time range in observations.csv.

### MT-14 → MAN-08 | FR-21;AC-21
Role: quality. Page/target: 8001/recovery.

Do: MAIN case: select its shipped allocation and Quarantine, Physically verified quantity5. Submit once; refresh and inspect Inventory. Save allocation ID.

Expected: Normal40 + quarantine5 = on-hand45; available0; historical shipped60.

Record actual result, tester/date, status and real video time range in observations.csv.

### MT-15 → MAN-08 | FR-21;AC-21
Role: quality. Page/target: 8001/recovery.

Do: For same allocation try999 then0; show rejection and recheck balance.

Expected: No extra return; total45 remains.

Record actual result, tester/date, status and real video time range in observations.csv.

### MT-16 → MAN-08 | FR-22;AC-22
Role: quality. Page/target: 8001/recovery.

Do: Attempt Close while unresolved. Resolve every MAIN follow-up with Synthetic exercise: recipient contacted; remaining stock isolated; disposition recorded. Refresh after each action; then close with reason.

Expected: Premature close rejected; valid close CLOSED; hold stays ACTIVE. Evidence describes synthetic actions, not real contact.

Record actual result, tester/date, status and real video time range in observations.csv.

### MT-17 → MAN-08 | FR-23;AC-23
Role: quality. Page/target: 8001/recovery.

Do: Show CLOSED case with ACTIVE hold and available0. Explicit hold release reason Synthetic exercise completed; authorized case-only release. Refresh.

Expected: Hold RELEASED; normal40 available if no other restriction; quarantine5 unavailable.

Record actual result, tester/date, status and real video time range in observations.csv.

### MT-18 → MAN-09 | FR-24–26;AC-24–26
Role: manager/quality. Page/target: 8000/reports and8001/reports.

Do: Filter MAIN batch/case. Show45 on-hand, normal40/quarantine5, historical60, verified return5. Print preview; show attributed audit/time/request.

Expected: Correct committed values; filtering/printing read-only.

Record actual result, tester/date, status and real video time range in observations.csv.

### MT-19 → MAN-10 | FR-27/30;NFR-08/AC-27/30/38
Role: manager/quality. Page/target: Android normal APK.

Do: After storage/install closure: manager login, manual MAIN batch UUID lookup, separate MOBILE receipt2 and lookup, logout/quality login and MAIN case lookup. Scan a real MAIN UUID QR if available.

Expected: Record each subcheck; camera PASS only after recognition. MOBILE uses separate product so MAIN totals unchanged.

Record actual result, tester/date, status and real video time range in observations.csv.

### MT-20 → MAN-03 | FR-15;AC-15
Role: manager. Page/target: manual API console.

Do: Run tools/manual-api-console.py. Receive1 for RETRY product using entered UUIDs. Choose replay. Observe stock/movement IDs.

Expected: Same command/payload returns original IDs; RETRY qty1, not2.

Record actual result, tester/date, status and real video time range in observations.csv.

### MT-21 → MAN-04 | FR-14;AC-14
Role: manager. Page/target: 8000/corrections.

Do: Before MT-09 compensate MT-06 transfer movement; reason Synthetic transfer correction. Inspect original and linked compensation.

Expected: Original retained; linked compensation; MAIN Normal A100, Normal B0.

Record actual result, tester/date, status and real video time range in observations.csv.

### MT-22 → MAN-05 | FR-13/29;AC-13/29
Role: manager. Page/target: 8000/dispatch two tabs.

Do: Before MT-09 create extra MAIN request1. Open two tabs same NEW version. Reserve in tab1; submit stale Reserve in tab2. Cancel from fresh tab afterwards.

Expected: Stale version rejected; no duplicate allocation; after cancel available100.

Record actual result, tester/date, status and real video time range in observations.csv.

### MT-23 → MAN-06 | FR-18;AC-18
Role: quality. Page/target: 8033/cases controlled fault demo.

Do: After MT-20 run tools/start-manual-fault-demo.py. Create separate RETRY case on8033; confirm once. Proxy drops committed hold reply. Refresh, show BLOCKING; confirm/reconcile again.

Expected: No false ACTIVE; Operations hold protects stock; retry reconciles ACTIVE without duplicate effect.

Record actual result, tester/date, status and real video time range in observations.csv.

### MT-24 → MAN-10 | NFR-08;AC-38
Role: manager/quality. Page/target: Chrome/Edge inventory/recovery.

Do: In both browsers inspect1366x768 and390x844 responsive viewport; filtering, form visibility and table scrolling; record browser versions.

Expected: Usable controls/text; no overlaps; tables scroll.

Record actual result, tester/date, status and real video time range in observations.csv.

## Return after Group A
Send tester name, actual MT-01/02/03 outcomes and clip path/time ranges, or the filled observations.csv path. Leave all other rows NOT RUN. Stop and report any unexpected error. We will update the official results and LaTeX only from genuine observations.

Camera aid: TF1042-QR.pdf/PNG encodes the existing TF-1042 UUID, not the new MAIN lot. Scan it from the laptop with the phone; expect TF-1042 details. This optional lookup changes no stock. Camera recognition remains NOT RUN until observed.
