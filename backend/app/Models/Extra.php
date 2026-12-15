<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Extra extends Model
{
    protected $fillable = [
        'project_id', 'quote_id', 'percent', 'amount', 'justification', 'origin', 'created_by',
    ];

    protected function casts(): array
    {
        return ['percent' => 'decimal:2', 'amount' => 'decimal:2'];
    }
}
