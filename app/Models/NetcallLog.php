<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NetcallLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'session_id', 'database_entry_id', 'checkin_id', 'callsign', 'name',
        'location', 'group_affiliation', 'acknowledged', 'checked_in_at',
    ];

    protected function casts(): array
    {
        return [
            'acknowledged' => 'boolean',
            'checked_in_at' => 'datetime',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(NetcallSession::class, 'session_id');
    }

    public function databaseEntry(): BelongsTo
    {
        return $this->belongsTo(DatabaseEntry::class);
    }
}
