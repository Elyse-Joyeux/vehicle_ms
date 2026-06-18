<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Vehicle extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'chassis_number',
        'manufacturer',
        'manufacture_year',
        'price',
        'model_name',
    ];

    protected function casts(): array
    {
        return [
            'manufacture_year' => 'integer',
            'price' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function assignment(): HasOne
    {
        return $this->hasOne(VehicleAssignment::class);
    }
}
