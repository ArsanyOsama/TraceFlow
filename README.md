# TraceFlow — Batch Inventory & Recall Coordination
Two independently runnable Laravel applications connect Warehouse Operations with Quality & Recall. Operations owns stock, identity and authoritative holds; Quality coordinates cases, historical recipients and verified recovery through authenticated APIs. Blade/Bootstrap web workspaces are functional. Flutter client source is prepared but not built or device-verified.

## Start on this computer
From the project root run `python tools/run-local.py`. It starts the portable PostgreSQL cluster on **127.0.0.1:55432**, migrates both applications, seeds local demo accounts and serves Operations at **http://127.0.0.1:8000** and Quality at **http://127.0.0.1:8001**. Keep that command running. Ctrl+C stops the processes it started. It does not reset existing data. The `.runtime` tools/data are local and excluded from source distribution.

Local synthetic accounts: `manager@traceflow.test`, `operator@traceflow.test`, `quality@traceflow.test`, `admin@traceflow.test`. Password: `TraceFlow-demo-2026!`. The admin account manages identities; stock work requires a business role. These credentials are for local coursework only.

## Verify
- `python tools/run-local.py --failure`: real HTTP scenario, deliberately lost hold acknowledgment, separate-process hold/dispatch race and PHPUnit. Creates new synthetic test records; it does not wipe existing records.
- `python tools/run-local.py --unit`: targeted PostgreSQL/PHPUnit suite.
- `python tools/run-local.py --web`: server-rendered page and session/CSRF checks.
- `python tools/run-local.py --browser`: actual Chrome page/viewport checks and a catalog form interaction; dependencies/paths are documented in docs/installation.md.

Read [PROJECT_STATE.md](PROJECT_STATE.md) first for current evidence, limitations and next actions. [CODE_MAP.md](CODE_MAP.md) explains modifications. [docs/discussion/brief.md](docs/discussion/brief.md) explains the project. [docs/poster/POSTER-CHAT-HANDOFF.md](docs/poster/POSTER-CHAT-HANDOFF.md) contains the requested complete image-generation poster brief.

## Source structure
`operations/` and `quality/`: conventional Laravel routes → request validation → controllers → services → persistence. `mobile/lib/`: Flutter API service and client screens. `docs/baseline/phase1/`: unchanged submitted baseline. `docs/srs/`: compiled Phase 2 working report, not a final readiness claim. `docs/uml/`: editable PlantUML and rendered SVGs. `docs/testing/`: actual results, screenshots and manual-test preparation.

Fresh machine setup is in [docs/installation.md](docs/installation.md). Keep the repository private: this local academic workspace includes student IDs and supplied course material. Never commit `.env`, database clusters, dependencies or runtime caches.
