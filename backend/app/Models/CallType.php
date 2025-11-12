<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CallType extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'category',
        'rate_per_unit',
    ];

    protected $casts = [
        'rate_per_unit' => 'decimal:4',
    ];

    public function records(): HasMany
    {
        return $this->hasMany(Record::class);
    }
}
