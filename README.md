# TraceFlow — Batch Inventory and Recall Coordination
Two connected Laravel/Blade/Bootstrap/PostgreSQL business backends: Operations owns stock/identity; Quality coordinates cases, impact and recovery through authenticated APIs. A Flutter Android companion uses both owning APIs.

Start on the original D: workstation:
    python tools/run-local.py --scaled
Operations: http://127.0.0.1:8000/ · Quality: http://127.0.0.1:8001/
Keep the command open. Use --database-running only when a PostgreSQL instance is already running under your control. The four-worker profile is the measured workload configuration; single-worker development mode does not meet the 20-user target.

Fresh machines require external PHP 8.4, Composer, PostgreSQL and Flutter/Android tooling. Runtime/dependency caches and private .env files are intentionally excluded. Follow docs/installation.md; SQL and migrations are supplied. Local synthetic accounts are manager/operator/quality/admin @traceflow.test, with password TraceFlow-demo-2026!; configure new private keys and matching local database credentials.

Read docs/discussion/READ_THIS_FIRST.md for the concept/demo and seven-member review allocation, CODE_MAP.md for modifications, TEST_EVIDENCE.md for actual results and SUBMISSION_CHECKLIST.md for open acceptance. PROJECT_STATE.md records the current gate. The requested final folder/ZIPs include explicit human blockers; do not equate the filename Final_Submission with completed manual acceptance.

Source: operations/, quality/, mobile/, docs/ and tools/. Preserve docs/baseline/phase1 unchanged. New report sources are docs/srs/main.tex; UML sources/renderings are docs/uml/. tools/package-final.py is the final bundle builder; the older checkpoint generator is historical.

Private repository: https://github.com/ArsanyOsama/TraceFlow
Private Jira: https://traceflow-ecu.atlassian.net/jira/software/projects/TF/boards/2
Keep academic IDs/material private. Never commit private environment files, database clusters, dependency caches or signing keys.
