<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DatabaseEntry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuickAddController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $request->merge(['callsign' => strtoupper(trim($request->string('callsign')->toString()))]);

        $validated = $request->validate([
            'callsign' => ['required', 'string', 'max:16', 'unique:database_entries,callsign'],
            'name' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'group_affiliation' => ['nullable', 'string', 'max:255'],
        ]);

        $entry = DatabaseEntry::create([
            ...$validated,
            'created_by' => $request->user()->id,
        ]);

        return response()->json(['id' => $entry->id, 'callsign' => $entry->callsign]);
    }
}
