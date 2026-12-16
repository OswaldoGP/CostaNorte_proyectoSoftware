<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quote extends Model
{
    protected $fillable = [
        'project_id', 'version', 'base_price', 'extras_amount', 'exchange_rate',
        'iva_rate', 'total', 'currency_id', 'status', 'reason', 'created_by', 'accepted_at',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'extras_amount' => 'decimal:2',
            'exchange_rate' => 'decimal:6',
            'iva_rate' => 'decimal:4',
            'total' => 'decimal:2',
            'accepted_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function extras(): HasMany
    {
        return $this->hasMany(Extra::class);
    }
}
