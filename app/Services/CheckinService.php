<?php

namespace App\Services;

use App\Models\Checkin;
use App\Models\DatabaseEntry;
use App\Models\NetcallLog;
use App\Models\NetcallSession;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CheckinService
{
    public static function checkIn(
        NetcallSession $session,
        ?DatabaseEntry $entry = null,
        array $raw = []
    ): Checkin {
        if ($session->ended_at !== null) {
            throw new RuntimeException('session has ended');
        }

        $callsign = $entry?->callsign ?? strtoupper(trim((string) ($raw['callsign'] ?? '')));

        if ($callsign === '') {
            throw new \InvalidArgumentException('callsign is required');
        }

        $data = [
            'callsign' => $callsign,
            'name' => $entry?->name ?? ($raw['name'] ?? null),
            'location' => $entry?->location ?? ($raw['location'] ?? null),
            'group_affiliation' => $entry?->group_affiliation ?? ($raw['group_affiliation'] ?? null),
            'acknowledged' => false,
        ];

        return DB::transaction(function () use ($session, $entry, $data) {
            $checkin = $session->checkins()->create([
                ...$data,
                'database_entry_id' => $entry?->id,
                'checked_in_at' => now(),
            ]);

            NetcallLog::create([
                ...$data,
                'session_id' => $session->id,
                'database_entry_id' => $entry?->id,
                'checkin_id' => $checkin->id,
                'checked_in_at' => $checkin->checked_in_at,
            ]);

            return $checkin;
        });
    }

    public static function findDuplicate(NetcallSession $session, string $callsign): ?Checkin
    {
        return $session->checkins()
            ->where('callsign', strtoupper(trim($callsign)))
            ->latest('checked_in_at')
            ->first();
    }

    public static function addEntryAndCheckIn(NetcallSession $session, array $data): Checkin
    {
        return DB::transaction(function () use ($session, $data) {
            $entry = DatabaseEntry::create([
                'callsign' => strtoupper(trim($data['callsign'])),
                'name' => $data['name'] ?? null,
                'location' => $data['location'] ?? null,
                'group_affiliation' => $data['group_affiliation'] ?? null,
                'created_by' => $data['created_by'] ?? null,
            ]);

            return self::checkIn($session, $entry);
        });
    }
}
