<?php

namespace App\Http\Controllers;

use App\Models\DatabaseEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DatabaseEntryController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Database/Index', [
            'entries' => DatabaseEntry::query()
                ->search($request->query('q'))
                ->orderBy('callsign')
                ->paginate(50)
                ->withQueryString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['callsign' => strtoupper(trim($request->string('callsign')->toString()))]);

        $validated = $request->validate([
            'callsign' => ['required', 'string', 'max:16', 'unique:database_entries,callsign'],
            'name' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'group_affiliation' => ['nullable', 'string', 'max:255'],
        ]);

        DatabaseEntry::create([
            ...$validated,
            'created_by' => $request->user()->id,
        ]);

        return back();
    }

    public function update(Request $request, DatabaseEntry $entry): RedirectResponse
    {
        $request->merge(['callsign' => strtoupper(trim($request->string('callsign')->toString()))]);

        $validated = $request->validate([
            'callsign' => ['required', 'string', 'max:16', 'unique:database_entries,callsign,' . $entry->id],
            'name' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'group_affiliation' => ['nullable', 'string', 'max:255'],
        ]);

        $entry->update($validated);

        return back();
    }

    public function destroy(DatabaseEntry $entry): RedirectResponse
    {
        $entry->delete();

        return back();
    }
}
