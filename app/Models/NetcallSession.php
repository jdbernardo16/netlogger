<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NetcallSession extends Model
{
    use HasFactory;

    public const DEFAULT_NAME = 'DX3ARS NET';

    public const DEFAULT_FREQUENCY = '145.620';

    protected $table = 'netcall_sessions';

    protected $fillable = [
        'name', 'frequency', 'notes', 'controller_callsign', 'controller_name',
        'started_at', 'ended_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (NetcallSession $session) {
            if ($session->started_at === null) {
                $session->started_at = now();
            }
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function checkins(): HasMany
    {
        return $this->hasMany(Checkin::class, 'session_id');
    }

    public function isLive(): bool
    {
        return $this->ended_at === null;
    }
}
