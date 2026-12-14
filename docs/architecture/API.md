# API contracts — implemented checkpoint
Endpoints are under `/api` on the owning application, not shared direct SQL. Operations defaults to port8000 and Quality to8001. Exact route/controller inventory is in operations-routes.json and quality-routes.json. `/workspace` routes are same-origin Blade adapters with file sessions/CSRF, not a second business backend.

## Identity and transport
POST Operations `/api/identity/login` with email/password returns an opaque token and user claims. Subsequent API calls use `Authorization: Bearer <token>` and `Accept: application/json`; JSON mutation requests use Content-Type application/json. Tokens are stored hashed, expire after8h and are revocable. An active account and matching role are checked on every action. Password replacement revokes all current credentials; a temporary account cannot use business endpoints first.

Quality introspects the opaque token at Operations `/api/identity/introspect`, using its private X-Service-Key. Operations hold/status/trace/return gateways require both the quality business role and that independent server-side secret. No service key is supplied to browser or Flutter. Operations unavailable during introspection denies a new protected Quality action explicitly.

UUIDs identify products, batches, requests, allocations and cases. Quantities are positive integers in a product's fixed stock unit. Expiry input is YYYY-MM-DD; instant timestamps are UTC; the business expiry rule uses the Cairo date. Deployed HTTPS remains required; the tested local demo uses loopback HTTP.

## Mutation semantics
Stock/catalog commands require `request_id` UUID. The owning service stores operation, actor, canonical payload hash and response atomically with state/movement/audit. Identical replay returns its original response; changed-payload reuse returns409. Validations before a command may reject malformed input. Never retry an uncertain mutation with a new UUID. Case creation, follow-up, return, close and release use persisted Quality events/intents; hold orchestration retains its internal block_request_id. Identity CRUD is protected separately and is not claimed as complete cross-module idempotency coverage.

Versioned actions require integer `expected_version`: transfer uses the batch version; request transitions use dispatch version; case confirmation/follow-up/close/release use case version. Refresh after a confirmed state change. On release uncertainty, preserve the original release payload/version/request ID and use reconciliation rather than constructing a new command.

## Core Operations requests
| Endpoint | Required fields beyond authorization |
|---|---|
| POST receipts | request_id, product_id, supplier_id, supplier_lot, expiry_date, location_id, qty |
| POST transfers | request_id, batch_id, expected_version, from_location, to_location, qty |
| POST compensations | request_id, movement_id, reason |
| POST dispatches | request_id, product_id, destination_id, qty, planned_dispatch_date |
| POST dispatches/{id}/reserve or cancel or confirm | request_id, expected_version |
| GET stock | none; returns labeled current positions, quantities, eligibility and version |
| POST holds (service gateway) | request_id, case_id, batch_id, reason |
| GET holds/{case} (service gateway) | none; ACTIVE/RELEASED + effective time |
| GET trace/{batch} (service gateway) | as_of; historical shipments up to cutoff plus separately labeled current stock |
| POST returns (service gateway) | request_id, case_id, allocation_id, location_id, qty; location must be QUARANTINE |
| POST holds/{case}/release (service gateway) | request_id, reason |

## Quality requests
| Endpoint | Required fields |
|---|---|
| POST cases | request_id, batch_id, reason |
| GET cases or cases/{id} | list, or case/followups/events |
| POST cases/{id}/confirm | expected_version; internally retains stable block command |
| POST cases/{id}/impact | explicit refresh; seeds fixed historical recipient follow-ups |
| POST cases/{id}/followup | request_id, expected_version, followup_id, state ACKNOWLEDGED/RESOLVED, evidence |
| POST cases/{id}/returned | request_id, allocation_id, location_id, qty; Quality adds case_id |
| POST cases/{id}/close | request_id, expected_version, reason |
| POST cases/{id}/release | request_id, expected_version, reason |

Quality persists BLOCKING before remote hold IO; GET status reconciles an earlier commit. Missing status leads to POST apply using the original command. Only an authoritative ACTIVE response enables ACTIVE case state. A503 means uncertainty/unavailability, never successful protection. Already committed holds remain in Operations if Quality disappears. Closing and releasing are independent operations. Return receipt is bounded across all cases by allocation's shipped-minus-already-returned quantity.

## Responses and limits
Successful creations may return200 or201 depending on their Laravel response type; account creation returns201. Error statuses:401 unauthenticated/revoked,403 role/service denial,404 missing resource,409 state/version/payload conflict,422 validation,429 login throttling,503 upstream unavailable/unconfirmed outcome. JSON error bodies include message and validation errors where applicable. A successful HTTP response is required before UI confirmation.

Current API path is `/api`; full explicit contract versioning and malformed-response compatibility tests remain open NFR-07 work. Do not describe current integration tests as complete formal API-contract certification.
