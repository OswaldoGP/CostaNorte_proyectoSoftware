<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Stage extends Model
{
    protected $fillable = [
        'project_id', 'name', 'responsible', 'due_date', 'position',
        'status', 'progress', 'note', 'updated_by',
    ];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'progress' => 'integer'];
    }
}
