<?php

namespace App\Http\Controllers;

use App\Models\NetcallSession;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SessionExportController extends Controller
{
    public function csv(NetcallSession $session): StreamedResponse
    {
        $filename = 'netcall-' . $session->started_at?->format('Y-m-d-Hi') . '-' . str($session->name)->slug() . '.csv';

        return response()->streamDownload(function () use ($session) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
            fputcsv($out, ['CALLSIGN', 'NAME', 'LOCATION', 'GROUP AFFILIATION', 'ACKNOWLEDGED', 'TIME']);

            foreach ($session->checkins()->orderBy('checked_in_at')->cursor() as $checkin) {
                fputcsv($out, [
                    $checkin->callsign,
                    $checkin->name,
                    $checkin->location,
                    $checkin->group_affiliation,
                    $checkin->acknowledged ? 'Y' : '',
                    $checkin->checked_in_at?->format('H:i'),
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function print(NetcallSession $session): Response
    {
        return Inertia::render('Sessions/Print', [
            'session' => [
                'name' => $session->name,
                'frequency' => $session->frequency,
                'notes' => $session->notes,
                'started_at' => $session->started_at?->format('M d, Y · h:i A'),
                'ended_at' => $session->ended_at?->format('M d, Y · h:i A'),
            ],
            'checkins' => $session->checkins()
                ->orderBy('checked_in_at')
                ->get()
                ->map(fn ($checkin) => [
                    'callsign' => $checkin->callsign,
                    'name' => $checkin->name,
                    'location' => $checkin->location,
                    'group_affiliation' => $checkin->group_affiliation,
                    'acknowledged' => $checkin->acknowledged,
                    'checked_in_at' => $checkin->checked_in_at?->format('h:i A'),
                ]),
        ]);
    }
}
