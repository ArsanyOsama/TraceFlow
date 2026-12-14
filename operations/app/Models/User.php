<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class User extends Model
{
    protected $table = 'identity.users';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $guarded = [];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return ['roles' => 'array', 'active' => 'boolean', 'must_change_password' => 'boolean'];
    }

    public function claims(): array
    {
        return $this->only(['id', 'name', 'email', 'roles', 'must_change_password']);
    }
}
