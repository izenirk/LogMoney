<?php

namespace App\Models;

use App\Traits\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    use BelongsToUser;

    protected $fillable = ['name', 'balance', 'currency'];

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }
}
