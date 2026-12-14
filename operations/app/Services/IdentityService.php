<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class IdentityService
{
    public function login(string $email, string $password): array
    {
        return DB::transaction(function () use ($email, $password) {
            $user = User::where('email', strtolower(trim($email)))->where('active', true)->lockForUpdate()->first();
            abort_unless($user && Hash::check($password, $user->password), 401, 'Invalid credentials.');
            $token = bin2hex(random_bytes(32));
            DB::table('identity.tokens')->insert(['id' => (string) Str::uuid(), 'user_id' => $user->id, 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addHours(8)]);
            $this->audit('identity.login', $user->id, $user->id, ['result' => 'Authenticated']);

            return ['token' => $token, 'user' => $user->claims()];
        });
    }

    public function verify(?string $token): array
    {
        abort_unless($token, 401, 'Sign in required.');
        $record = DB::table('identity.tokens')->where('token_hash', hash('sha256', $token))->whereNull('revoked_at')->where('expires_at', '>', now())->first();
        $user = $record ? User::whereKey($record->user_id)->where('active', true)->first() : null;
        abort_unless($user, 401, 'Credential expired or revoked.');

        return $user->claims();
    }

    public function logout(string $token): void
    {
        DB::transaction(function () use ($token) {
            $record = DB::table('identity.tokens')->where('token_hash', hash('sha256', $token))->first();
            if (! $record) {
                return;
            }
            DB::table('identity.tokens')->where('id', $record->id)->update(['revoked_at' => now()]);
            $this->audit('identity.logout', $record->user_id, $record->user_id, ['result' => 'Credential revoked']);
        });
    }

    public function audit(string $action, string $actor, string $subject, array $details): void
    {
        // Never include plaintext credentials, tokens or password hashes.
        DB::table('ops.audit')->insert(['id' => (string) Str::uuid(), 'actor' => $actor, 'action' => $action,
            'subject' => $subject, 'request_id' => (string) Str::uuid(), 'details' => json_encode($details, JSON_THROW_ON_ERROR)]);
    }
}
