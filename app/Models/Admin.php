<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Admin extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'names',
        'email',
        'phone',
        'national_id',
        'password_hash',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function tokens(): HasMany
    {
        return $this->hasMany(AdminToken::class);
    }
}
