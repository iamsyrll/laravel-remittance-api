<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Country extends Model
{
    protected $table = 'm_countries';
    protected $fillable = [
        'code',
        'name',
        'required_fields',
        'admin_fee',
        'is_active',
    ];

    protected $casts = [
        'required_fields' => 'array',
        'is_active'       => 'boolean',
        'admin_fee'       => 'float',
    ];

    public function recipients(): HasMany
    {
        return $this->hasMany(Recipient::class, 'country_code', 'code');
    }
}