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
            $query->where(function ($query) use ($q) {
                $query->where('callsign', 'like', "%{$q}%")
                    ->orWhere('name', 'like', "%{$q}%")
                    ->orWhere('location', 'like', "%{$q}%")
                    ->orWhere('group_affiliation', 'like', "%{$q}%");
            });
        }

        return $query;
    }
}
