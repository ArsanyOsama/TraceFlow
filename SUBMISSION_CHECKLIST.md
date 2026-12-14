# Phase2 authoritative rubric acceptance matrix
Source: SW Project Grading Rubric-phase2 (1).pdf, physical page2. Current compiled report physical pages are listed below; printed page numbering excludes the cover.
Status: corrected academic report and prepared human acceptance kit; no manual/video/usability/printing completion is claimed.
Visible core allocations total12 and bonuses6, while header states20. TA clarification is required; no extra marks are invented.

| Official criterion | Marks | Current status | Report page / locator | Source or evidence | Remaining human action |
|---|---:|---|---|---|---|
| SRS document (IEEE TEMPLATE) fully written that matches end system | Required | Document revised; human acceptance open | 3 (printed 2); 1 Introduction | docs/srs/main.tex | Complete manual results before final acceptance |
| Jira Required | Required | Live private project; actual activity | 33 (printed 32); Requirement and rubric coverage | docs/project-management/jira-final-export.json | Map real teammate accounts and grant TA access |
| Functional Requirements | Grade correction | Retained and traced | 5 (printed 4); 4 System Features | docs/srs/sections/04-features.tex | Discuss actual behavior |
| Non-Functional Requirements | Grade correction | Measured results; usability pending | 7 (printed 6); 5 Other Nonfunctional Requirements | docs/testing/performance-results.json; usability/participants.csv | Five representative participants |
| Use-Case Diagram(s) including general use-cases and detailed descriptions | Grade correction | Original eight goals restored; include/extend justified | 13 (printed 12); UCD-01: | docs/srs/diagrams/UCD-01.tex; sections/07-cases.tex | Team explanation |
| Activity Diagram(s) | Grade correction | Updated transactions and quality coordination | 17 (printed 16); Stock lifecycle and validation activity | docs/uml/ACTIVITY-02.puml; docs/srs/diagrams/AD-02.tex | Team explanation |
| Database Specification (updated ERD, Tables) | Grade correction | Physical ERDs and dictionary match implementation | 21 (printed 20); ERD-01: | docs/uml/ERD-OPS.puml; ERD-QRS.puml; sections/06-data.tex | Team explanation |
| Class Diagram (Updated Version) | Grade correction | Domain responsibilities and actual PHP decomposition distinguished | 20 (printed 19); Operations domain class model | docs/srs/diagrams/CD-01.tex; CD-02.tex | Team explanation |
| Sequence Diagram(s) updated including SSDs | 1 | Black-box SSDs and actual internal collaborators included | 18 (printed 17); System sequence for Operations | docs/uml/SEQ-DISPATCH.puml; SEQ-HOLD.puml; SSD-OPS.puml; SSD-HOLD.puml | Team explanation |
| System Architecture including applied Architectural Patterns | 1 | Two independent layered MVC apps; API-only stock boundary | 16 (printed 15); ARCH-01: | docs/uml/ARCH-02.puml | Team explanation |
| Implementation Class diagram with MVC pattern | 2 | Four actual implementation views embedded | 29 (printed 28); MVC-OPS: | docs/uml/MVC-OPS.puml; MVC-QRS.puml; MVC-IDENTITY.puml; MVC-OPS-SAFETY.puml | Trace one request through layers |
| Front End Design for all Functions (HTML, Bootstrap) | 0; -1 if absent | Implemented web workspaces; representative browser checks | 4 (printed 3); 3 External Interface Requirements | operations/resources/views; quality/resources/views | Manual end-to-end acceptance |
| Implementation based on submitted Requirements and Design; at least5 worked and tested modules | 3 | Eight modules implemented; automated checks pass | 33 (printed 32); Requirement and rubric coverage | TEST_EVIDENCE.md; operations/app; quality/app; mobile/lib | Execute manual acceptance across modules |
| Test cases table with template; executing test cases manually + video recorded | 2 | Template/cards prepared;0 manual PASS;24 NOT RUN | 33 (printed 32); Manual acceptance test record | docs/testing/manual-cases.csv; manual/observations.csv | Execute, record and return genuine observations/video |
| Discussion | 3 | Seven-member practical guide prepared | 33 (printed 32); Requirement and rubric coverage | docs/discussion/FINAL_DISCUSSION_GUIDE.md | All seven rehearse and attend |
| Apply2 or more design patterns | Bonus2 | Three implemented patterns with UML/code | 27 (printed 26); Applied design patterns | Product/Batch; DispatchService/FefoAllocator; TraceSnapshot | Explain justification and implementation |
| Well-Written Documentation & Additional UML (Object and Communication) | Bonus1 | Both diagrams plus package view embedded | 28 (printed 27); Object, communication and package diagrams | docs/uml/OBJECT-01.puml; COMM-01.puml; PACKAGE-01.puml | Team explanation |
| GitHub Usage | Bonus1 | Actual private source/history; correction push after QA | 33 (printed 32); Requirement and rubric coverage | docs/audit/git-final-evidence.json | Grant actual TA/team accounts |
| Responsive Design (Mobile & Desktop Compatibility) | Bonus1 | Chrome16 + Edge16 checks; native phone workflow passed | 33 (printed 32); Web clients | docs/testing/browser-results.json; edge-results.json; android-device-results.json | Final normal APK install; human responsive/camera results |
| Professional Project Poster: overview, problem, architecture, stack, key features, screenshots; PRINTED submission required | Bonus1 | V6.1 content and authentic screenshot kit; print master missing | 35 (printed 34); Validation and Remaining Acceptance | docs/poster/POSTER_FINAL_CONTENT.md; approved-v6.1 | Import approved60x100cm assets; proof and print |

Implemented modules: Identity; Catalog; Inventory; Dispatch; Quality & Holds; Tracing; Recovery; Reporting & Audit.
Patterns: Abstraction-Occurrence; Delegation; Immutable.
The previous ZIPs are superseded for submission. Rebuild after actual human evidence and approved final assets are integrated.
