<?php

use App\Models\DatabaseEntry;
use App\Models\NetcallLog;
use App\Models\NetcallSession;
use App\Services\CheckinService;

test('checking in a known callsign creates checkin and netcall log', function () {
    $session = NetcallSession::factory()->create();
    $entry = DatabaseEntry::factory()->create([
        'callsign' => 'DY3EOR', 'name' => 'EXIE',
        'location' => 'MEYCAUAYAN, BULACAN', 'group_affiliation' => 'DX3ARS',
    ]);

    $checkin = CheckinService::checkIn($session, $entry);

    expect($checkin->callsign)->toBe('DY3EOR');
    expect($checkin->database_entry_id)->toBe($entry->id);
    expect($checkin->acknowledged)->toBeFalse();
    expect($session->checkins()->count())->toBe(1);
    expect(NetcallLog::count())->toBe(1);
    expect(NetcallLog::first()->callsign)->toBe('DY3EOR');
});

test('checking in an unknown callsign stores raw data', function () {
    $session = NetcallSession::factory()->create();

    $checkin = CheckinService::checkIn($session, null, [
        'callsign' => 'DY3UNK', 'name' => 'UNKNOWN', 'location' => 'SOMEWHERE',
    ]);

    expect($checkin->callsign)->toBe('DY3UNK');
    expect($checkin->database_entry_id)->toBeNull();
    expect(NetcallLog::first()->callsign)->toBe('DY3UNK');
});

test('duplicate detection returns the existing checkin', function () {
    $session = NetcallSession::factory()->create();
    $entry = DatabaseEntry::factory()->create(['callsign' => 'DY3EOR']);

    CheckinService::checkIn($session, $entry);
    $duplicate = CheckinService::findDuplicate($session, 'DY3EOR');

    expect($duplicate)->not->toBeNull();
    expect(CheckinService::findDuplicate($session, 'DW3JUB'))->toBeNull();
});

test('add to database and log creates entry plus checkin in one transaction', function () {
    $session = NetcallSession::factory()->create();

    $checkin = CheckinService::addEntryAndCheckIn($session, [
        'callsign' => 'DY3NEW', 'name' => 'NEW', 'location' => 'MARILAO',
        'group_affiliation' => 'DX3ARS',
    ]);

    expect(DatabaseEntry::where('callsign', 'DY3NEW')->exists())->toBeTrue();
    expect($session->checkins()->count())->toBe(1);
    expect($checkin->database_entry_id)->toBe(DatabaseEntry::where('callsign', 'DY3NEW')->first()->id);
    expect(NetcallLog::count())->toBe(1);
});

test('ended session rejects check-ins', function () {
    $session = NetcallSession::factory()->create(['ended_at' => now()]);
    $entry = DatabaseEntry::factory()->create();

    expect(fn () => CheckinService::checkIn($session, $entry))
        ->toThrow(RuntimeException::class, 'session has ended');
});
