<?php

namespace Tests\Feature;

use App\Services\IdentityService;
use App\Services\ReceiptService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class CatalogRulesTest extends TestCase
{
    use DatabaseTransactions;

    private function key(): string
    {
        return (string) Str::uuid();
    }

    public function test_catalog_crud_is_replayable_and_referenced_records_are_protected(): void
    {
        $login = app(IdentityService::class)->login('manager@traceflow.test', 'TraceFlow-demo-2026!');
        $headers = ['Authorization' => 'Bearer '.$login['token']];
        $payload = ['request_id' => $this->key(), 'name' => 'Synthetic catalog test', 'sku' => $this->key(), 'unit' => 'box'];
        $product = $this->postJson('/api/catalog/products', $payload, $headers)->assertOk()->json();
        $this->postJson('/api/catalog/products', $payload, $headers)->assertOk()->assertJsonPath('id', $product['id']);
        $this->postJson('/api/catalog/products', [...$payload, 'request_id' => $this->key()], $headers)->assertConflict();
        $this->putJson('/api/catalog/products/'.$product['id'], [...$payload, 'request_id' => $this->key(), 'name' => 'Renamed'], $headers)->assertOk();
        $supplier = $this->postJson('/api/catalog/partners', ['request_id' => $this->key(), 'name' => 'Supplier', 'role' => 'SUPPLIER'], $headers)->assertOk()->json('id');
        $location = $this->postJson('/api/catalog/locations', ['request_id' => $this->key(), 'name' => $this->key(), 'kind' => 'NORMAL'], $headers)->assertOk()->json('id');
        app(ReceiptService::class)->receive(['request_id' => $this->key(), 'product_id' => $product['id'], 'supplier_id' => $supplier, 'supplier_lot' => 'LOT', 'expiry_date' => '2027-12-31', 'location_id' => $location, 'qty' => 10], $login['user']['id']);
        $this->putJson('/api/catalog/products/'.$product['id'], [...$payload, 'request_id' => $this->key(), 'unit' => 'kg'], $headers)->assertConflict();
        $this->putJson('/api/catalog/locations/'.$location, ['request_id' => $this->key(), 'name' => 'Reclassified', 'kind' => 'QUARANTINE'], $headers)->assertConflict();
        $this->deleteJson('/api/catalog/locations/'.$location, ['request_id' => $this->key()], $headers)->assertConflict();
        $unused = $this->postJson('/api/catalog/locations', ['request_id' => $this->key(), 'name' => $this->key(), 'kind' => 'NORMAL'], $headers)->assertOk()->json('id');
        $delete = ['request_id' => $this->key()];
        $this->deleteJson('/api/catalog/locations/'.$unused, $delete, $headers)->assertOk();
        $this->deleteJson('/api/catalog/locations/'.$unused, $delete, $headers)->assertOk();
    }

    public function test_catalog_metadata_archival_and_inactive_receipt_guard(): void
    {
        $login = app(IdentityService::class)->login('manager@traceflow.test', 'TraceFlow-demo-2026!');
        $headers = ['Authorization' => 'Bearer '.$login['token']];
        $productPayload = ['request_id' => $this->key(), 'name' => 'Archived test product', 'sku' => $this->key(), 'unit' => 'box', 'active' => false];
        $product = $this->postJson('/api/catalog/products', $productPayload, $headers)->assertOk()->assertJsonPath('active', false)->json('id');
        $supplier = $this->postJson('/api/catalog/partners', ['request_id' => $this->key(), 'name' => 'Contact test supplier', 'role' => 'SUPPLIER', 'contact' => 'Warehouse desk'], $headers)->assertOk()->assertJsonPath('contact', 'Warehouse desk')->json('id');
        $code = 'TEST-'.substr($this->key(), 0, 8);
        $location = $this->postJson('/api/catalog/locations', ['request_id' => $this->key(), 'name' => $this->key(), 'kind' => 'NORMAL', 'code' => $code], $headers)->assertOk()->assertJsonPath('code', $code)->json('id');
        $this->postJson('/api/catalog/locations', ['request_id' => $this->key(), 'name' => $this->key(), 'kind' => 'NORMAL', 'code' => $code], $headers)->assertConflict();
        $receipt = ['request_id' => $this->key(), 'product_id' => $product, 'supplier_id' => $supplier, 'supplier_lot' => 'ARCHIVE-TEST', 'expiry_date' => '2027-12-31', 'location_id' => $location, 'qty' => 2];
        $this->postJson('/api/receipts', $receipt, $headers)->assertUnprocessable();
        $this->putJson('/api/catalog/products/'.$product, [...$productPayload, 'request_id' => $this->key(), 'active' => true], $headers)->assertOk();
        $this->postJson('/api/receipts', [...$receipt, 'request_id' => $this->key()], $headers)->assertOk();
        $this->putJson('/api/catalog/products/'.$product, [...$productPayload, 'request_id' => $this->key()], $headers)->assertConflict();
        $this->putJson('/api/catalog/locations/'.$location, ['request_id' => $this->key(), 'name' => 'Occupied test', 'kind' => 'NORMAL', 'active' => false], $headers)->assertConflict();
    }
}
