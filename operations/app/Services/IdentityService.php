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
        $user = User::where('email', strtolower(trim($email)))->where('active', true)->first();
        abort_unless($user && Hash::check($password, $user->password), 401, 'Invalid credentials.');
        $token = bin2hex(random_bytes(32));
        DB::table('identity.tokens')->insert(['id' => (string) Str::uuid(), 'user_id' => $user->id, 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addHours(8)]);

        return ['token' => $token, 'user' => $user->claims()];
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
        DB::table('identity.tokens')->where('token_hash', hash('sha256', $token))->update(['revoked_at' => now()]);
    }
}
