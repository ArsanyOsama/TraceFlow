# Decision record
- D01: Retain approved stack and two independently runnable Laravel apps; web/mobile are clients. No AI features.
- D02: Preserve v1.1 under docs/baseline/phase1. Phase 2 corrections are explicitly versioned; no silent baseline edits.
- D03: Apply newer Phase 2 rubric (1).pdf; retain older rubric conflict and 12+6 versus 20 discrepancy for TA clarification. Do not invent marks.
- D04: PHP 8.4 / Laravel 12 chosen as compatible maintained major versions; exact dependency versions are in composer.lock after successful resolution. Bootstrap assets are local for offline demonstration.
- D05: PostgreSQL schemas ops+identity owned by tf_ops; qrs owned by tf_quality. Loopback-only local portable database. Local demo authentication is not a production deployment.
- D06: Hybrid structured baseline + incremental Agile, Kanban, selected tested/refactoring practices. Do not claim Scrum ceremonies or pair programming that did not happen.
- D07: Conservative prototype concurrency serializes stock writes with a PostgreSQL transaction advisory lock, then locks batch rows in ID order. This exceeds batch-only serialization and reduces throughput; performance target still requires measurement. No distributed transaction.
- D08: Additional identity.tokens table stores hashed opaque tokens, expiry and revocation; never store raw API tokens in the database. Technical persistence addition, not a new business feature.
- D09: No public publication, fabricated Jira activity, measured results, screenshots, or poster names. Personal IDs retained only in local academic materials.

- D10: Working schema dictionary now reflects executable SQL, with explicit physical-name mappings. Missing baseline active/contact metadata is an open gap, not an approved deletion. Initial domain class models are kept separate from actual PHP implementation views.
- D11: User confirmed Dean Prof. Soha Safwat and instructor Dr. Heba Hamdy. Poster image generation will occur in another chat using the complete handoff/materials. No final generated image or print is claimed.
- D12: Laravel Pint 1.32.3 formatted60 PHP files. Sandbox permission probes required temporary copies; no formatter/vendor behavior was patched.
