<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\IdentityService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class IdentityRulesTest extends TestCase
{
    use DatabaseTransactions;

    private function headers(string $name): array
    {
        return ['Authorization' => 'Bearer '.app(IdentityService::class)->login($name.'@traceflow.test', 'TraceFlow-demo-2026!')['token']];
    }

    public function test_admin_create_normalization_temporary_password_gate_and_revocation(): void
    {
        $email = 'TEST-'.Str::uuid().'@TRACEFLOW.TEST';
        $password = 'Temporary-test-2026!';
        $admin = $this->headers('admin');
        $this->postJson('/api/users', ['name' => 'Synthetic test operator', 'email' => $email, 'password' => $password, 'roles' => ['operator']], $admin)->assertCreated()->assertJsonPath('must_change_password', true);
        $this->postJson('/api/users', ['name' => 'Duplicate', 'email' => strtolower($email), 'password' => $password, 'roles' => ['operator']], $admin)->assertUnprocessable();
        $login = app(IdentityService::class)->login(strtolower($email), $password);
        $headers = ['Authorization' => 'Bearer '.$login['token']];
        $this->getJson('/api/stock', $headers)->assertForbidden();
        $this->postJson('/api/identity/password', ['current_password' => $password, 'password' => 'Replaced-test-2026!', 'password_confirmation' => 'Replaced-test-2026!'], $headers)->assertOk();
        $this->getJson('/api/identity/me', $headers)->assertUnauthorized();
        $fresh = app(IdentityService::class)->login(strtolower($email), 'Replaced-test-2026!');
        $this->assertFalse($fresh['user']['must_change_password']);
    }

    public function test_last_active_admin_cannot_be_removed_and_operator_cannot_edit_roles(): void
    {
        $admin = User::where('email', 'admin@traceflow.test')->firstOrFail();
        $this->putJson('/api/users/'.$admin->id, ['roles' => ['operator'], 'active' => true], $this->headers('admin'))->assertConflict();
        $this->putJson('/api/users/'.$admin->id, ['roles' => ['admin'], 'active' => true], $this->headers('operator'))->assertForbidden();
    }

    public function test_logout_revokes_current_credential(): void
    {
        $headers = $this->headers('manager');
        $this->postJson('/api/identity/logout', [], $headers)->assertOk();
        $this->getJson('/api/identity/me', $headers)->assertUnauthorized();
    }
}
