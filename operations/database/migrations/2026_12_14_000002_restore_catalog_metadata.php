<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up(): void {
  DB::statement('ALTER TABLE ops.products ADD COLUMN active boolean NOT NULL DEFAULT true');
  DB::statement('ALTER TABLE ops.partners ADD COLUMN contact varchar(254), ADD COLUMN active boolean NOT NULL DEFAULT true');
  DB::statement("ALTER TABLE ops.locations ADD COLUMN code varchar(40) NOT NULL DEFAULT ('L-' || gen_random_uuid()::text), ADD COLUMN active boolean NOT NULL DEFAULT true, ADD CONSTRAINT location_code_unique UNIQUE (code)");
 }
 public function down(): void { throw new LogicException('Retain catalog history; use a fresh isolated database for reset.'); }
};
