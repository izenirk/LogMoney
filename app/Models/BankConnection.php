<?php

namespace App\Models;

use App\Traits\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

class BankConnection extends Model
{
    use BelongsToUser;

    protected $fillable = [
        'account_id',
        'name',
        'provider',
        'credentials',
        'is_active',
        'last_synced_at',
        'last_error',
    ];

    protected $casts = [
        'credentials'    => 'encrypted:array',
        'is_active'      => 'boolean',
        'last_synced_at' => 'datetime',
    ];

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function getProviderLabelAttribute(): string
    {
        return match ($this->provider) {
            'tochka'       => 'Банк Точка (Open API)',
            'generic_json' => 'Внешний JSON API (Bearer)',
            default        => 'Webhook / Push с телефона',
        };
    }
}