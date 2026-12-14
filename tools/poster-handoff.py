from pathlib import Path
import json,shutil,zipfile
root=Path('docs/poster');b=json.loads((root/'poster-content.json').read_text());team='\n'.join(f"- {x['name']} — {x['student_id']}" for x in b['team'])
brief='''# TraceFlow — complete poster image-generation handoff

Paste the master prompt below into the image-generation chat. Attach the original ECU logo, original faculty logo, both actual application screenshots and the layout reference. The project mark is an editable SVG; a PNG export is also supplied for image tools. All assets are in the accompanying materials ZIP. Do not treat the poster as a photograph of a mounted print: request the flat poster artwork itself.

## Master prompt — copy everything between the separators

---
Create a professional, flat, print-oriented university software engineering project poster for **TraceFlow — Batch Inventory & Recall Coordination**. Use the attached official logos and real system screenshots as reference assets. Produce the poster artwork itself, viewed straight-on, with clean rectangular edges. Do not show a wall, exhibition room, easel, frame, person, desk, camera perspective, shadows around a physical poster, or a photographed mockup.

### Format and creative direction
- Portrait-like near-square composition, **width:height = 9:10**. Intended trim size: **90 cm wide × 100 cm tall**. This width/height orientation is the working interpretation of the team's dimensions; the print shop/team must confirm it.
- Creative direction: **Chain of Custody**. Calm, precise, industrial logistics, clear accountability, modern academic engineering. Visually polished with strong typography and generous spacing.
- Main palette: Deep Petrol **#102D36**, Teal **#258F80**, Signal Amber **#F4B65A**, Mist **#F2F5F4**. Use white cards, fine grey-green dividers and restrained geometric tracing paths. Keep original institutional logo colors intact.
- Use Inter/Manrope-like headings and readable sans-serif body text; monospaced student IDs and technical identifiers. Avoid tiny text. Distinguish headings, body copy and captions clearly.
- Keep important content at least 25–30 mm from trim edges. Align a consistent two-column grid. Prefer vector-like sharp lines and flat surfaces. No excessive gradients, glow, texture, decorative illustrations or visual noise.
- The attached poster preview is a hierarchy and palette reference. Improve composition where useful while preserving all required facts and wording. Avoid reproducing the source preview's rasterization artifacts.

### Institutional header
At the top, place the supplied ECU logo on the left and supplied faculty logo on the right, preserving their proportions and internal wording. Between them, write:
**Egyptian Chinese University**
**Faculty of Computers and Information Systems**
**Software Engineering I · CSC3201**
Do not invent another logo or group number. Do not add additional supervisors or university titles.

### Hero / brand
A broad petrol hero area with a clean project mark inspired by a package, connected trace path and one amber tracking node. Use the supplied TraceFlow mark as reference if supported.
Large wordmark: **TraceFlow**, with Trace in white and Flow in a light teal.
Subtitle: **Batch Inventory & Recall Coordination**
Tagline: **Every batch. Every movement. Accounted for.**
Small creative-direction line: **From movement to accountability.**

### 01 — Problem & purpose
Heading:
**Find the batch. Protect the stock. Reach the recipients.**
Body:
“Fragmented inventory records can hide where an affected batch remains and which destinations received earlier shipments.”
Solution subheading: **One connected response**
Body:
“TraceFlow connects warehouse stock control with quality cases, shipment tracing and verified recovery.”
Emphasized rule:
**Hold remaining stock. Trace prior shipments. Keep verified returns in quarantine.**

### 02 — System architecture
Heading: **Two subsystems. One stock authority.**
Draw a clear, technically accurate architecture, using two equal business-subsystem boxes:
1. **Warehouse Operations** — Identity & catalog; receipts & stock movements; FEFO & dispatch; authoritative stock holds.
2. **Quality & Recall** — Cases & hold coordination; historical impact tracing; recipient follow-up; recovery & closure.
Above the two boxes: **Browser workspaces · Flutter Android client***.
Client-to-application connections: **REST / JSON**.
Between the two application boxes: a bidirectional connection labeled **Authenticated APIs**.
Below the boxes: one PostgreSQL server block split into separately owned schemas: **ops + identity** under Operations and **qrs** under Quality.
Caption: **Quality requests stock actions through Operations APIs.**
Do not draw Quality writing directly into Operations tables. The website and Flutter client are clients, not the two business subsystems. Do not draw a third backend, AI service, blockchain, cloud microservice cluster or two disconnected inventories.

### 03 — From receipt to recall
Create four strong quantity cards joined by a simple trace path. Explicit label: **Synthetic acceptance scenario**.
- **100 units received** — One batch with lot and expiry.
- **60 units dispatched** — Two destinations remain traceable.
- **40 units held** — Remaining stock cannot be allocated.
- **5 units returned** — Verified physical return enters quarantine.
These are sequential scenario quantities, not four categories to add together. The 5 returned units increase recorded on-hand from 40 to 45, but remain quarantined. The historical shipped quantity stays 60. Do not imply 60 recovered or automatically safe stock.

### 04 & 05 — Actual system screenshots
Use the two attached screenshots inside restrained, aligned application panels. Preserve the real interface and labels. Crop to useful dashboard areas, showing navigation, workspace title and key metrics; avoid excessive empty interface space. These are real screenshots using synthetic coursework records. They show an aggregate database, so their totals need not equal the separate illustrative 100/60/40/5 scenario.
Left heading: **Inventory with context** — Operations workspace.
Right heading: **Coordination with accountability** — Quality workspace.
Caption under the screenshots: **Actual application screens · Synthetic coursework data**.
Nearby business-rule callout: **Closing a case does not automatically release inventory.**
Do not fabricate a mobile screenshot or replace the real screenshots with invented dashboards. If the generation tool cannot preserve a screenshot faithfully, keep its panel as a clean image-placement area for compositing the supplied screenshot afterward.

### 06 — Technology & engineering
Technology labels:
**Laravel / PHP · Blade / Bootstrap · PostgreSQL · REST APIs · Flutter* · PHPUnit**
Engineering highlights:
**MVC + layered architecture**
**Abstraction–Occurrence · Delegation · Immutable snapshot**
**Atomic stock commands · Idempotent retries · FEFO · Audit history**
Small, readable implementation-status note:
**“Flutter source is prepared; Android build and device verification remain pending.”**
Do not claim a completed Android build, certified product safety, regulatory compliance, validated market adoption, a particular grade, a test-coverage percentage or performance figures. Do not add AI/LLM features, forecasting, GS1 certification or a chatbot.

### Team footer — copy every name and ID exactly
Heading: **Project Team**
__TEAM__
Use two orderly columns, preserving each full name and its corresponding ID. Do not shorten names, swap IDs, or add an eighth person.

Academic credits:
**Dean: Prof. Soha Safwat**
**Course Instructor: Dr. Heba Hamdy**
Small footer: **Software Engineering I · CSC3201**
Brand sign-off: **Trace. Track. Resolve.**

### Final output discipline
Produce one coherent flat poster, with an obvious reading order: institutional identity → TraceFlow → problem/solution and architecture → workflow → real screenshots → engineering and team/credits. Keep all seven names and IDs sharp and correct. Use no invented QR code or repository URL; no repository address has been confirmed. Before finalizing, check all exact text, architecture connections, quantities, spelling and logo proportions.
---

## Materials supplied
- `assets/ecu-logo.png`: original image extracted from the professor's Phase 2 rubric DOCX, 211×95 pixels.
- `assets/faculty-logo.png`: original image from the same rubric, 419×191 pixels.
- `assets/traceflow-mark.svg` and `assets/traceflow-mark.png`: editable project mark and PNG reference.
- `assets/operations.png`: actual running Operations screenshot, synthetic data.
- `assets/quality.png`: actual running Quality screenshot, synthetic data.
- `TraceFlow-Poster-preview.png`: rendered layout reference.
- `TraceFlow-Poster.html`, `poster-template.html`, `poster-content.json`: editable layout/text source for exact typography or later correction.
- `TraceFlow-Poster-90x100cm.pdf`: existing typeset alternative; image generation is the chosen next design route.

## Print handoff
At 300 PPI, 90×100 cm is approximately **10,630×11,811 pixels**. A smaller generated image does not become a 300-PPI print merely by changing its DPI metadata. Keep a high-resolution master; retain vector text/logo composition when possible. Proofread all seven IDs and institutional names at full size. The supplied rubric logos are low-resolution raster originals; a higher-resolution official asset improves physical printing. Do not recreate or invent their lettering to compensate. The full university/faculty names are also typeset beside the logos for clarity.

The current typeset PDF uses RGB, trim-size artwork and safe interior margins. Bleed, printer color profile, paper and PDF standard must be agreed with the print shop. No bleed or CMYK certification is claimed. Confirm orientation before ordering the print. Save both the editable image-generation result and the final approved print file.

## Confirmed factual sources
Team names/IDs: submitted Phase 1 baseline, `docs/baseline/phase1/baseline.json`.
Dean and instructor: explicitly confirmed by Arsany in this chat. ECU's faculty page also lists the dean: https://ecu.edu.eg/computers-and-information-systems/ .
Institutional logos and poster content criteria: supplied `SW Project Grading Rubric-phase 2 (1).docx/.pdf`.
Runtime/screenshots and test claims: `docs/testing/`; Flutter is still unbuilt.
'''.replace('__TEAM__',team)
(root/'POSTER-CHAT-HANDOFF.md').write_text(brief,encoding='utf-8')
(root/'PRINT-NOTES.md').write_text('''# Poster production notes
Design: Chain of Custody; petrol #102D36, teal #258F80, amber #F4B65A, mist #F2F5F4. Intended trim: 90 cm wide × 100 cm tall; confirm width/height orientation before ordering. Dean Prof. Soha Safwat and instructor Dr. Heba Hamdy are user-confirmed. All seven exact names/IDs are retained. Group number and other supervisors were not provided; none is invented or printed as a placeholder.

Logos are original raster assets from the professor's rubric DOCX. At their current physical widths, effective resolution is approximately 74 PPI (ECU, 72 mm) and 124 PPI (faculty, 86 mm). Higher-resolution official logos are recommended for a sharper print. Screenshot crops are actual screens; they are illustrations of the running prototype, not the same dataset snapshot as the 100/60/40/5 acceptance scenario.

Existing PDF is a typeset alternative. User prefers a generated image in another chat; use POSTER-CHAT-HANDOFF.md and the reference-materials ZIP. No generated image has been claimed or fabricated. Keep the Flutter pending-build note until Android execution is verified. No fabricated QR/URL is included.

PDF production: one page; all team IDs and confirmed credits checked by text extraction. Chrome rounds page dimensions slightly; normalize the final PDF media box and verify exact 900×1000 mm. RGB output, no bleed or printer PDF/X/CMYK claim. Confirm print-shop requirements and proof all text before printing.
''',encoding='utf-8')
print('Poster handoff prepared:',len(brief.split()),'words')
