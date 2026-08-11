<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DatabaseEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'callsign', 'name', 'location', 'group_affiliation', 'created_by',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeSearch($query, ?string $q)
    {
        if ($q) {
            $escaped = addcslashes($q, '\\%_');
            $query->where(function ($query) use ($escaped) {
                $query->where('callsign', 'like', "%{$escaped}%")
                    ->orWhere('name', 'like', "%{$escaped}%")
                    ->orWhere('location', 'like', "%{$escaped}%")
                    ->orWhere('group_affiliation', 'like', "%{$escaped}%");
            });
        }

        return $query;
    }
}
