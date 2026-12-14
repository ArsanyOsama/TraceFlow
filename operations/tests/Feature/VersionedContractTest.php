<?php

namespace Tests\Feature;

use App\Services\IdentityService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class VersionedContractTest extends TestCase
{
    use DatabaseTransactions;

    public function test_v1_stock_exposes_explicit_contract_version_and_existing_shape(): void
    {
        $token = app(IdentityService::class)->login('manager@traceflow.test', 'TraceFlow-demo-2026!')['token'];
        $this->getJson('/api/v1/stock', ['Authorization' => 'Bearer '.$token])->assertOk()->assertHeader('X-TraceFlow-Contract', '1')->assertJsonStructure(['data']);
    }

    public function test_v1_temporary_password_user_can_replace_password_but_cannot_read_stock(): void
    {
        $admin = app(IdentityService::class)->login('admin@traceflow.test', 'TraceFlow-demo-2026!')['token'];
        $email = 'version-test-'.Str::uuid().'@traceflow.test';
        $this->postJson('/api/users', ['name' => 'Version onboarding test', 'email' => $email, 'password' => 'Temporary-test-2026!', 'roles' => ['operator']], ['Authorization' => 'Bearer '.$admin])->assertCreated();
        $token = app(IdentityService::class)->login($email, 'Temporary-test-2026!')['token'];
        $headers = ['Authorization' => 'Bearer '.$token];
        $this->getJson('/api/v1/identity/me', $headers)->assertOk()->assertJsonPath('must_change_password', true);
        $this->getJson('/api/v1/stock', $headers)->assertForbidden();
        $this->postJson('/api/v1/identity/password', ['current_password' => 'Temporary-test-2026!', 'password' => 'Changed-test-2026!', 'password_confirmation' => 'Changed-test-2026!'], $headers)->assertOk();
        $this->getJson('/api/v1/identity/me', $headers)->assertUnauthorized();
    }
}
