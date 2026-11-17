<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GameInvitation extends Model
{
    public const SPORTS = ['Tennis', 'Badminton'];

    public const PENDING = 'pending';
    public const ACCEPTED = 'accepted';
    public const DECLINED = 'declined';

    protected $fillable = ['organizer_id', 'recipient_id', 'sport', 'scheduled_at', 'location', 'alternate_at', 'backup_location', 'organizer_choice'];

    protected $casts = ['scheduled_at' => 'datetime', 'alternate_at' => 'datetime', 'backup_active' => 'boolean'];

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function playAt(): \Illuminate\Support\Carbon
    {
        return $this->status === self::ACCEPTED && $this->recipient_choice === 'alternate'
            ? $this->alternate_at : $this->scheduled_at;
    }

    public function playLocation(): string
    {
        return $this->backup_active ? $this->backup_location : $this->location;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::PENDING => 'Menunggu jawaban',
            self::ACCEPTED => 'Diterima',
            self::DECLINED => 'Ditolak',
        };
    }
}
