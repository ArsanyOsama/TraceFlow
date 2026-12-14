CREATE TABLE qrs.cases (id uuid PRIMARY KEY, batch_id uuid NOT NULL, reason text NOT NULL,
 state varchar(16) NOT NULL DEFAULT 'DRAFT' CHECK(state IN ('DRAFT','BLOCKING','ACTIVE','CLOSED')),
 hold_state varchar(20) NOT NULL DEFAULT 'PENDING' CHECK(hold_state IN ('PENDING','ACTIVE','RELEASE_PENDING','RELEASED')),
 block_request_id uuid NOT NULL UNIQUE, release_request_id uuid UNIQUE, effective_at timestamptz, close_reason text, version integer NOT NULL DEFAULT 1);
CREATE TABLE qrs.followups (id uuid PRIMARY KEY, case_id uuid NOT NULL REFERENCES qrs.cases, allocation_id uuid NOT NULL, destination_id uuid NOT NULL,
 shipped_snapshot integer NOT NULL CHECK(shipped_snapshot>0), state varchar(16) NOT NULL DEFAULT 'OPEN' CHECK(state IN ('OPEN','ACKNOWLEDGED','RESOLVED')),
 evidence text, updated_at timestamptz NOT NULL DEFAULT now(), UNIQUE(case_id,allocation_id));
CREATE TABLE qrs.case_events (id uuid PRIMARY KEY, case_id uuid NOT NULL REFERENCES qrs.cases, request_id uuid NOT NULL UNIQUE,
 payload_hash char(64) NOT NULL, response jsonb NOT NULL, actor uuid NOT NULL, action varchar(40) NOT NULL, details jsonb NOT NULL, at timestamptz NOT NULL DEFAULT now());
CREATE FUNCTION qrs.deny_history_edit() RETURNS trigger LANGUAGE plpgsql AS $$ BEGIN RAISE EXCEPTION 'Case history is append-only'; END $$;
CREATE TRIGGER immutable_case_events BEFORE UPDATE OR DELETE ON qrs.case_events FOR EACH ROW EXECUTE FUNCTION qrs.deny_history_edit();
