CREATE TABLE identity.users (
 id uuid PRIMARY KEY, name varchar(160) NOT NULL, email varchar(200) NOT NULL UNIQUE,
 password varchar(255) NOT NULL, roles jsonb NOT NULL, active boolean NOT NULL DEFAULT true,
 must_change_password boolean NOT NULL DEFAULT true, created_at timestamptz NOT NULL DEFAULT now()
);
CREATE TABLE identity.tokens (
 id uuid PRIMARY KEY, user_id uuid NOT NULL REFERENCES identity.users(id), token_hash char(64) NOT NULL UNIQUE,
 expires_at timestamptz NOT NULL, revoked_at timestamptz
);
CREATE TABLE ops.products (id uuid PRIMARY KEY, sku varchar(60) NOT NULL UNIQUE, name varchar(160) NOT NULL, unit varchar(30) NOT NULL);
CREATE TABLE ops.partners (id uuid PRIMARY KEY, name varchar(160) NOT NULL, role varchar(20) NOT NULL CHECK(role IN ('SUPPLIER','DESTINATION','BOTH')));
CREATE TABLE ops.locations (id uuid PRIMARY KEY, name varchar(100) NOT NULL UNIQUE, kind varchar(16) NOT NULL CHECK(kind IN ('NORMAL','QUARANTINE')));
CREATE TABLE ops.batches (id uuid PRIMARY KEY, product_id uuid NOT NULL REFERENCES ops.products, supplier_id uuid NOT NULL REFERENCES ops.partners,
 supplier_lot varchar(100) NOT NULL, expiry_date date NOT NULL, received_at timestamptz NOT NULL DEFAULT now(), version integer NOT NULL DEFAULT 1,
 UNIQUE(product_id,supplier_id,supplier_lot));
CREATE TABLE ops.positions (batch_id uuid NOT NULL REFERENCES ops.batches, location_id uuid NOT NULL REFERENCES ops.locations,
 qty integer NOT NULL CHECK(qty>=0), PRIMARY KEY(batch_id,location_id));
CREATE TABLE ops.dispatches (id uuid PRIMARY KEY, product_id uuid NOT NULL REFERENCES ops.products, destination_id uuid NOT NULL REFERENCES ops.partners,
 qty integer NOT NULL CHECK(qty>0), planned_dispatch_date date NOT NULL, state varchar(16) NOT NULL DEFAULT 'NEW' CHECK(state IN ('NEW','RESERVED','DISPATCHED','CANCELLED')), version integer NOT NULL DEFAULT 1);
CREATE TABLE ops.allocations (id uuid PRIMARY KEY, dispatch_id uuid NOT NULL REFERENCES ops.dispatches, batch_id uuid NOT NULL REFERENCES ops.batches,
 location_id uuid NOT NULL REFERENCES ops.locations, qty integer NOT NULL CHECK(qty>0), state varchar(12) NOT NULL CHECK(state IN ('RESERVED','RELEASED','SHIPPED')), shipped_at timestamptz);
CREATE TABLE ops.holds (case_id uuid PRIMARY KEY, batch_id uuid NOT NULL REFERENCES ops.batches, reason text NOT NULL, effective_at timestamptz NOT NULL DEFAULT now(), released_at timestamptz);
CREATE TABLE ops.commands (request_id uuid PRIMARY KEY, operation varchar(40) NOT NULL, actor uuid NOT NULL, payload_hash char(64) NOT NULL,
 response jsonb NOT NULL, committed_at timestamptz NOT NULL DEFAULT now());
CREATE TABLE ops.movements (id uuid PRIMARY KEY, batch_id uuid NOT NULL REFERENCES ops.batches, kind varchar(20) NOT NULL CHECK(kind IN ('RECEIPT','TRANSFER','DISPATCH','RETURN','COMPENSATION')),
 from_location uuid REFERENCES ops.locations, to_location uuid REFERENCES ops.locations, qty integer NOT NULL CHECK(qty>0), allocation_id uuid REFERENCES ops.allocations,
 reverses_id uuid REFERENCES ops.movements, case_id uuid, actor uuid NOT NULL REFERENCES identity.users, request_id uuid NOT NULL, reason text,
 at timestamptz NOT NULL DEFAULT now(), CHECK(from_location IS DISTINCT FROM to_location));
CREATE UNIQUE INDEX one_compensation_per_movement ON ops.movements(reverses_id) WHERE reverses_id IS NOT NULL;
CREATE TABLE ops.audit (id uuid PRIMARY KEY, actor uuid NOT NULL, action varchar(40) NOT NULL, subject uuid, request_id uuid NOT NULL, details jsonb NOT NULL, at timestamptz NOT NULL DEFAULT now());
CREATE FUNCTION ops.deny_history_edit() RETURNS trigger LANGUAGE plpgsql AS $$ BEGIN RAISE EXCEPTION 'Posted history is append-only'; END $$;
CREATE TRIGGER immutable_movements BEFORE UPDATE OR DELETE ON ops.movements FOR EACH ROW EXECUTE FUNCTION ops.deny_history_edit();
CREATE TRIGGER immutable_audit BEFORE UPDATE OR DELETE ON ops.audit FOR EACH ROW EXECUTE FUNCTION ops.deny_history_edit();
CREATE INDEX allocation_batch_state ON ops.allocations(batch_id,state);
CREATE INDEX movement_batch_at ON ops.movements(batch_id,at);
