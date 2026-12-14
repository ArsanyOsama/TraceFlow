<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new \LogicException('Synthetic seeds are local/test only.');
        }
        foreach (['admin' => ['admin'], 'manager' => ['manager'], 'operator' => ['operator'], 'quality' => ['quality']] as $name => $roles) {
            User::firstOrCreate(['email' => $name.'@traceflow.test'], ['id' => (string) Str::uuid(), 'name' => 'Demo '.ucfirst($name), 'password' => Hash::make('TraceFlow-demo-2026!'), 'roles' => $roles, 'active' => true, 'must_change_password' => false]);
        }
    }
}
