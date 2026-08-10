<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Checkin;
use App\Models\DatabaseEntry;
use App\Models\NetcallLog;
use App\Models\NetcallSession;
use App\Services\CheckinService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

class SessionCheckinController extends Controller
{
    public function store(Request $request, NetcallSession $session): JsonResponse
    {
        if ($session->ended_at !== null) {
            return response()->json(['session_ended' => true, 'message' => 'This session has ended.'], 422);
        }

        // Normalize BEFORE validation (whitespace-only callsign must fail 'required', not post-trim)
        $request->merge(['callsign' => strtoupper(trim($request->string('callsign')->toString()))]);

        $validated = $request->validate([
            'callsign' => ['required', 'string', 'max:16'],
            'name' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'group_affiliation' => ['nullable', 'string', 'max:255'],
            'force' => ['sometimes', 'boolean'],
        ]);

        $callsign = $validated['callsign'];
        $entry = DatabaseEntry::where('callsign', $callsign)->first();

        if (! $entry && ! $request->boolean('force')) {
            return response()->json([
                'not_found' => true,
                'message' => "{$callsign} is not in the database. Add their details to log them.",
            ], 422);
        }

        if (! $request->boolean('force')) {
            $duplicate = CheckinService::findDuplicate($session, $callsign);
            if ($duplicate) {
                return response()->json([
                    'duplicate' => true,
                    'callsign' => $callsign,
                    'message' => "Already in log at {$duplicate->checked_in_at->format('H:i')}. Log anyway?",
                    'existing_time' => $duplicate->checked_in_at->format('H:i'),
                ]);
            }
        }

        try {
            $checkin = CheckinService::checkIn($session, $entry, $validated);
        } catch (RuntimeException|InvalidArgumentException $e) {
            return response()->json(['session_ended' => true, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'id' => $checkin->id,
            'callsign' => $checkin->callsign,
            'name' => $checkin->name,
            'location' => $checkin->location,
            'group_affiliation' => $checkin->group_affiliation,
            'acknowledged' => $checkin->acknowledged,
            'checked_in_at' => $checkin->checked_in_at->format('H:i'),
            'duplicate' => false,
        ]);
    }

    public function acknowledge(Request $request, Checkin $checkin): JsonResponse
    {
        $validated = $request->validate(['acknowledged' => ['required', 'boolean']]);

        $checkin->update(['acknowledged' => $validated['acknowledged']]);

        $log = NetcallLog::where('checkin_id', $checkin->id)->first();
        if ($log) {
            $log->update(['acknowledged' => $validated['acknowledged']]);
        }

        return response()->json(['acknowledged' => $checkin->fresh()->acknowledged]);
    }

    public function quickStore(Request $request, NetcallSession $session): JsonResponse
    {
        if ($session->ended_at !== null) {
            return response()->json(['session_ended' => true, 'message' => 'This session has ended.'], 422);
        }

        // Normalize BEFORE validation (case-insensitive unique check must see uppercase)
        $request->merge(['callsign' => strtoupper(trim($request->string('callsign')->toString()))]);

        $validated = $request->validate([
            'callsign' => ['required', 'string', 'max:16', 'unique:database_entries,callsign'],
            'name' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'group_affiliation' => ['nullable', 'string', 'max:255'],
        ]);

        $checkin = CheckinService::addEntryAndCheckIn($session, [
            ...$validated,
            'created_by' => $request->user()->id,
        ]);

        return response()->json([
            'id' => $checkin->id,
            'callsign' => $checkin->callsign,
            'name' => $checkin->name,
            'location' => $checkin->location,
            'group_affiliation' => $checkin->group_affiliation,
            'acknowledged' => $checkin->acknowledged,
            'checked_in_at' => $checkin->checked_in_at->format('H:i'),
            'duplicate' => false,
        ]);
    }
}
