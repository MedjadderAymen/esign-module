<?php

namespace Trae\ESign\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Crypt;

class Signature extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'type',
        'data',
    ];

    /**
     * Get the user that owns the signature.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model', '\App\Models\User'));
    }

    /**
     * Set the signature's data (encrypted).
     */
    public function setDataAttribute($value)
    {
        $this->attributes['data'] = Crypt::encryptString($value);
    }

    /**
     * Get the signature's data (decrypted).
     */
    public function getDataAttribute($value)
    {
        try {
            return Crypt::decryptString($value);
        } catch (\Exception $e) {
            return $value;
        }
    }
}

