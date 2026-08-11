<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DatabaseEntry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StationSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $q = strtoupper(trim($request->query('q', '')));

        if (strlen($q) < 2) {
            return response()->json([]);
        }

        $like = str_replace(['%', '_'], ['\\%', '\\_'], $q);

        $stations = DatabaseEntry::query()
            ->where(function ($query) use ($like) {
                $query->whereRaw('callsign LIKE ? ESCAPE ?', ["%{$like}%", '\\'])
                    ->orWhereRaw('name LIKE ? ESCAPE ?', ["%{$like}%", '\\']);
            })
            ->orderByRaw('CASE WHEN callsign LIKE ? THEN 0 ELSE 1 END', ["{$q}%"])
            ->orderBy('callsign')
            ->limit(8)
            ->get()
            ->map(fn (DatabaseEntry $entry) => [
                'id' => $entry->id,
                'callsign' => $entry->callsign,
                'name' => $entry->name,
                'location' => $entry->location,
                'group_affiliation' => $entry->group_affiliation,
            ]);

        return response()->json($stations);
    }
}
