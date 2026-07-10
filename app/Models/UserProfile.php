<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserProfile extends Model
{
    protected $table = 'm_user_profiles';
    protected $fillable = [
        'birth_date',
        'nationality',
        'phone_number',
        'user_id',
        'identity_number',
        'identity_card',
        'selfie',
        'address',
        'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}