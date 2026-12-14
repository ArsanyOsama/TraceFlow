<?php

namespace App\Http\Controllers;

use App\Http\Requests\IdentityRequest;
use App\Models\User;
use App\Services\IdentityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class IdentityController extends Controller
{
    public function login(IdentityRequest $request, IdentityService $identity)
    {
        return $identity->login($request->validated('email'), $request->validated('password'));
    }

    public function me(Request $request)
    {
        return $request->attributes->get('identity');
    }

    public function logout(Request $request, IdentityService $identity)
    {
        $identity->logout($request->bearerToken() ?: $request->session()->get('token'));

        return ['message' => 'Signed out.'];
    }

    public function password(Request $request)
    {
        $data = $request->validate(['current_password' => 'required|string', 'password' => 'required|string|min:12|max:200|confirmed']);
        $user = User::findOrFail($request->attributes->get('identity')['id']);
        abort_unless(Hash::check($data['current_password'], $user->password), 422, 'Current password is incorrect.');
        DB::transaction(function () use ($user, $data) {
            $user->update(['password' => Hash::make($data['password']), 'must_change_password' => false]);
            DB::table('identity.tokens')->where('user_id', $user->id)->update(['revoked_at' => now()]);
            app(IdentityService::class)->audit('identity.password.change', $user->id, $user->id, ['result' => 'Credentials replaced and sessions revoked']);
        });

        return ['message' => 'Password replaced. Sign in again.'];
    }

    public function users()
    {
        return User::orderBy('name')->get();
    }

    public function createUser(Request $request)
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate(['name' => 'required|string|max:160', 'email' => 'required|email|max:200|unique:pgsql.identity.users,email', 'password' => 'required|string|min:12|max:200', 'roles' => 'required|array|min:1', 'roles.*' => Rule::in(['operator', 'manager', 'quality', 'admin'])]);

        return DB::transaction(function () use ($data, $request) {
            $user = User::create([...$data, 'id' => (string) Str::uuid(), 'password' => Hash::make($data['password']), 'active' => true, 'must_change_password' => true]);
            app(IdentityService::class)->audit('identity.account.create', $request->attributes->get('identity')['id'], $user->id, ['roles' => $data['roles'], 'active' => true]);

            return $user;
        });
    }

    public function updateUser(Request $request, string $id)
    {
        $data = $request->validate(['roles' => 'required|array|min:1', 'roles.*' => Rule::in(['operator', 'manager', 'quality', 'admin']), 'active' => 'required|boolean']);

        return DB::transaction(function () use ($data, $id, $request) {
            // Serialize role edits to protect the last active administrator.
            DB::select('SELECT pg_advisory_xact_lock(71001)');
            $users = User::orderBy('id')->lockForUpdate()->get();
            $user = $users->find($id);
            abort_unless($user, 404);
            $remaining = $users->filter(fn ($u) => $u->id !== $id && $u->active && in_array('admin', $u->roles))->count();
            abort_if($remaining === 0 && (! $data['active'] || ! in_array('admin', $data['roles'])), 409, 'At least one active administrator is required.');
            $user->update($data);
            app(IdentityService::class)->audit('identity.account.update', $request->attributes->get('identity')['id'], $user->id, $data);

            return $user;
        });
    }
}
