<?php

namespace App\Models;

use App\Enums\ProjectStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    protected $fillable = [
        'user_id', 'created_by', 'name', 'software_type', 'description', 'country',
        'currency_id', 'client_estimate', 'contact_name', 'contact_email',
        'contact_phone', 'status', 'is_public', 'published_at',
    ];

    protected function casts(): array
    {
        return [
            'client_estimate' => 'decimal:2',
            'status' => ProjectStatus::class,
            'is_public' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function currency(): BelongsTo
    {
        return $this->belongsTo(Currency::class);
    }

    public function technologies(): BelongsToMany
    {
        return $this->belongsToMany(Technology::class, 'project_technology')
            ->withPivot('is_suggested', 'justification');
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class);
    }

    /** RN04: el cliente solo ve sus proyectos; el gestor ve todos. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isGestor() ? $query : $query->where('user_id', $user->id);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }
        $like = '%' . addcslashes($term, '%_\\') . '%';

        return $query->where(fn (Builder $w) => $w
            ->where('name', 'like', $like)
            ->orWhere('software_type', 'like', $like)
            ->orWhere('country', 'like', $like)
            ->orWhere('status', 'like', $like));
    }
}
