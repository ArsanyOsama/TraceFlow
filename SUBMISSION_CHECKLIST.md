# TraceFlow Phase 2 — rubric acceptance matrix
Status: final digital packages produced by tools/package-final.py; human acceptance remains open. No grade is guaranteed.
Visible marks are 12 core plus six listed bonuses; the rubric header says 20. Ask the TA to resolve the discrepancy.

| Criterion | Marks | Evidence supplied | Acceptance status / remaining action |
|---|---:|---|---|
| Updated IEEE-style SRS, retained Phase 1 requirements/models | update/recovery | 28-page compiled report; preserved 28-file baseline; FR/NFR/BR/UC/AC traceability | Compiled and visually inspected; baseline byte-verified |
| SSDs and detailed sequences | 1 | Black-box SSDs, internal/cross-subsystem sequences; editable and rendered UML | Supplied; team must explain |
| Architecture | 1 | Two independent layered MVC backends, schema roles and API boundary | Executed; database-role denial evidence |
| Implementation class diagram | 2 | Source-derived MVC-OPS/QRS, MVC-IDENTITY and MVC-OPS-SAFETY, public signatures/attributes | Supplied; landscape report views reviewed |
| HTML/Bootstrap interfaces for all functions | 0 (-1 if absent) | Two working web workspaces; 19 web/security checks and 16 Chrome and 16 Edge checks | Automated representative checks pass; complete human acceptance still required |
| At least five working/tested modules; target eight | 3 | Identity, catalog, inventory, dispatch, quality/holds, tracing, recovery, reporting/audit | API/unit/web evidence across eight; manual table/video remains open |
| Manual test table, actual execution and video | 2 | manual-cases.csv, test plan, demonstration script | HUMAN BLOCKER: fill actual results and record video |
| Individual discussion | 3 | Seven-member briefing, code map and discussion questions | HUMAN ACTION: rehearse and attend discussion |
| At least two design patterns | +2 | Abstraction–Occurrence, Delegation, Immutable; code and immutability tests | Implemented; examiner judges applicability |
| Documentation/object/communication diagrams | +1 | Updated report, object, communication and package diagrams | Supplied |
| GitHub use | +1 | Private repository, actual source commits/push and evidence | Published; final source commit and offline Git bundle supplied |
| Responsive web | +1 | Chrome 1366×768 and 390×844 checks/screenshots | Representative checks pass; not a percentage of UI coverage |
| Professional printed poster | +1 | Approved V5 preview and identity assets; approved Figma link | HUMAN/ASSET BLOCKER: approved print-master PDF not found locally; import, proof and print |
| Jira mandatory | — | Private TF Kanban project, epic TF-1, 17 linked tasks and real activity | Live project exists; teammate/TA account access remains a human action |
| Android baseline | — | Real debug APK build/install, unit/widget tests and device-test logs | Native physical workflow PASS; normal replacement install blocked by phone storage; see APK verification |
| Measurable NFRs | — | Raw workload/restore/contract/fault/race results | Measured targets documented; five-person usability and production HTTPS acceptance remain unverified |
| Reproducibility | — | Fresh source, fresh Composer install, random keys, empty database, migrations and live smoke | PASS; external PHP/PostgreSQL tools reused; Android build is separate |

The file name TraceFlow_Final_Submission.zip is the requested delivery name. It does not override the open human acceptance items above. Do not submit it as fully accepted until the manual evidence and required physical hand-in are complete.

