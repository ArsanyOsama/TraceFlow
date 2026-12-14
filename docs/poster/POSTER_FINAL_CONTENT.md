# TraceFlow V6.1 final content — The Connected Batch
Approved final poster: V6.1; trim60cm wide x100cm tall. Preserve approved creative direction. V5/V5.1 are historical references only.
Instructor: Dr. Heba Hamdy. Dean: Prof. Soha Safwat.

## Content
Overview: Batch inventory and recall coordination for packaged-food distributors.
Problem: Disconnected warehouse and quality records delay stock protection, affected-recipient tracing and accountable recovery.
Solution: Two connected, independently runnable Operations and Quality & Recall subsystems; web workspaces and an Android companion.
Architecture: Browser/Android -> two layered Laravel MVC backends -> one PostgreSQL server with separately owned schemas. Operations owns stock/identity; Quality owns case coordination and uses authenticated Operations APIs.
Stack: Laravel12 / Blade / Bootstrap5 / PostgreSQL17 / Flutter/Dart.
Eight modules: Identity; Catalog; Inventory; Dispatch; Quality & Holds; Tracing; Recovery; Reporting & Audit.
Three patterns: Abstraction-Occurrence; Delegation; Immutable.
Key features: traceable receipts, deterministic FEFO, confirmed batch holds, historical recipient tracing, verified quarantine returns, separate case closure/hold release, reports and immutable audit.

## Actual engineering evidence
-28 PostgreSQL/PHPUnit tests;115 assertions.
-21 live API checks;12 client contract checks.
-19 web/security;16 Chrome;16 Edge checks.
-5 Flutter tests; no analyzer issues.
-1 native physical Android integration test; six workflow checks; zero failures/skips.
-20-user workload p95:1.52seconds (four PHP workers with OPcache, four warmups,100 reads,500 batches/5000 movements).
-Fresh PostgreSQL instance setup/restore/count check:8.42seconds (same computer, separate cluster).
-Fresh backend installation:PASS.
These match docs/testing results. Do not sum different test types into a coverage percentage.
Physical integration passed; final normal APK replacement is storage-blocked; camera recognition remains unverified. Do not label either pending check passed.

## Authentic screenshots
Use final-authentic-screenshots alongside approved feature illustrations. These are actual automated Chrome runtime captures, not human manual execution proof. The provenance file identifies originals and browser evidence. Prefer Operations stock/report and Quality historical-impact/report views. An authentic final Android capture remains pending normal app installation.
For TF-1042, distinguish on-hand45 (normal40/quarantine5), historical shipped60 and availability0 while held. Warehouse totals include other batches.

## Print gate
Import actual approved V6.1 native/print files into approved-v6.1. No approved V6.1 print master is currently found locally. Do not recreate it or use V5 in its place.
Ask the printer for bleed, safe margins, color/ICC profile, accepted PDF preset and proof requirements; no printer-specific values are invented. Confirm trim60x100cm, orientation, logos, instructor/dean spellings, architecture, screenshots and final metrics. Confirm TA roster requirements. Keep student IDs/coursework private.
