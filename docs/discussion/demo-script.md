# Demonstration and manual recording script
Use a dedicated synthetic database if a clean audience-facing dataset is required. The automated suites append test data and are not a demo reset. Create two NORMAL locations and one QUARANTINE location, one product with unit box, one supplier and destinations A/B. Login to Operations as manager and Quality as quality officer in separate workspace tabs.

1. Show catalog and assigned roles. Explain separate business apps and schema ownership.
2. Receive100 units with a unique lot, future expiry and normal location. Show batch ID, movement, on-hand100. Attempt qty0 and show validation.
3. Create request35 to A, reserve, show FEFO allocations, refresh before confirm (version changes). Confirm dispatch. Repeat25 to B. On-hand40.
4. Open a Quality case and confirm hold. Refresh after each successful command. Show ACTIVE hold; attempt allocation of1 in Operations and show rejection.
5. Explicitly refresh historical impact. Show60 shipped to two recipients, separately from current held40.
6. Attempt premature closure: rejected. Enter verified return5 against one shipped allocation and quarantine location. Show on-hand45, unavailable quarantine5. Attempt excess return: rejected.
7. Resolve each follow-up with actual synthetic disposition explanation and evidence. Refresh case/version after each action. Close with a reason. Show hold remains ACTIVE.
8. Separately release the named hold. Show only normal unexpired unheld stock becomes available; quarantine remains unavailable. Print reports and show attributable audit actions.
9. Explain failure test evidence: lost acknowledgment leaves BLOCKING and retries reconcile. The repeatable automated command is `python tools/run-local.py --failure`; this is not a substitute for the manual video.
10. Show source route → controller → request → service → transaction. Make one small display/expiry-warning change from CODE_MAP.md, run its relevant check, then review/revert only that exercise change.

Recording: identify tester/date/build, display each manual test ID, preconditions, input, expected result, actual outcome and evidence filename. Record actual actions; do not dub a scripted success over missing behavior. Capture failed cases as well as normal flow. Save the real video and link it in manual-cases.csv. Manual results remain NOT RUN until a team member performs and records them.
