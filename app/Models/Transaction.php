<?php

namespace App\Models;

use App\Traits\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use BelongsToUser;

     protected $fillable = [
        'account_id',
        'bank_connection_id',
        'to_account_id',
        'category_id',
        'type',
        'amount',
        'date',
        'description',
        'receipt_path',
        'external_id',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function toAccount()
    {
        return $this->belongsTo(Account::class, 'to_account_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}