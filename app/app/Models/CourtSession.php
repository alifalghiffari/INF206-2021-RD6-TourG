<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CourtSession extends Model
{
    protected $fillable = ['host_id', 'title', 'sport', 'scheduled_at', 'location', 'notes', 'spots'];
    protected $casts = ['scheduled_at' => 'datetime'];

    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function requests(): HasMany
    {
        return $this->hasMany(CourtRequest::class);
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('scheduled_at', '>', now())->orderBy('scheduled_at');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereColumn('spots_taken', '<', 'spots');
    }

    public function remainingSpots(): int
    {
        return $this->spots - $this->spots_taken;
    }
}
