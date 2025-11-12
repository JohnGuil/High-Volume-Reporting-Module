<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Region extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'country_code',
    ];

    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }

    public function records(): HasMany
    {
        return $this->hasMany(Record::class);
    }
}
