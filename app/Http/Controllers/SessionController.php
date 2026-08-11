<?php

namespace App\Http\Controllers;

use App\Models\Checkin;
use App\Models\NetcallSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SessionController extends Controller
{
    public function index(): Response
    {
        $sessions = NetcallSession::query()
            ->withCount('checkins')
            ->orderByDesc('started_at')
            ->get()
            ->map(fn (NetcallSession $session) => [
                'id' => $session->id,
                'name' => $session->name,
                'frequency' => $session->frequency,
                'controller_callsign' => $session->controller_callsign,
                'controller_name' => $session->controller_name,
                'started_at' => $session->started_at?->format('M d, Y · h:i A'),
                'ended_at' => $session->ended_at?->format('M d, Y · h:i A'),
                'checkins_count' => $session->checkins_count,
                'is_live' => $session->isLive(),
            ]);

        return Inertia::render('Dashboard', [
            'sessions' => $sessions,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'frequency' => ['nullable', 'string', 'max:32'],
            'controller_callsign' => ['nullable', 'string', 'max:16'],
            'controller_name' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $session = NetcallSession::create([
            ...$validated,
            'controller_callsign' => strtoupper(trim((string) $validated['controller_callsign'])),
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('sessions.show', $session);
    }

    public function show(NetcallSession $session): Response
    {
        return Inertia::render('Sessions/Show', [
            'session' => [
                'id' => $session->id,
                'name' => $session->name,
                'frequency' => $session->frequency,
                'notes' => $session->notes,
                'controller_callsign' => $session->controller_callsign,
                'controller_name' => $session->controller_name,
                'started_at' => $session->started_at?->format('M d, Y · h:i A'),
                'ended_at' => $session->ended_at?->format('M d, Y · h:i A'),
            ],
            'checkins' => $session->checkins()
                ->orderBy('checked_in_at')
                ->orderBy('id')
                ->get()
                ->map(fn (Checkin $checkin) => [
                    'id' => $checkin->id,
                    'callsign' => $checkin->callsign,
                    'name' => $checkin->name,
                    'location' => $checkin->location,
                    'group_affiliation' => $checkin->group_affiliation,
                    'acknowledged' => $checkin->acknowledged,
                    'checked_in_at' => $checkin->checked_in_at?->format('h:i A'),
                ]),
            'is_live' => $session->isLive(),
        ]);
    }

    public function end(NetcallSession $session): RedirectResponse
    {
        if ($session->ended_at === null) {
            $session->update(['ended_at' => now()]);
        }

        return back();
    }
}
