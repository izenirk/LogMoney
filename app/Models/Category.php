<?php

namespace App\Models;

use App\Traits\BelongsToUser;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use BelongsToUser;

    protected $fillable = ['name', 'type', 'color', 'monthly_limit'];

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }
}
