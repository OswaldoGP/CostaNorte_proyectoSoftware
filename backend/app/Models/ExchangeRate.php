<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** RN24/RN25: solo se agregan filas; la tasa anterior nunca se sobrescribe. */
class ExchangeRate extends Model
{
    public $timestamps = false;

    protected $fillable = ['currency_id', 'rate', 'set_by'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
