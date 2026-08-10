<?php

use App\Models\DatabaseEntry;
use Illuminate\Support\Facades\Storage;

test('import command upserts entries from CSV', function () {
    Storage::fake('local');
    Storage::put('imports/database.csv', implode("\n", [
        'CALLSIGN,NAME,LOCATION,GROUP AFFILIATION',
        'DY3EOR,EXIE,MEYCAUAYAN BULACAN,DX3ARS',
        'DW3JUB,JAYDEE,MARILAO BULACAN,DX3ARS',
        'DY3EOR,EXIE UPDATED,MEYCAUAYAN BULACAN,DX3ARS',
    ]));

    $this->artisan('netcall:import-database')
        ->expectsOutputToContain('Imported 2 new entries')
        ->assertExitCode(0);

    expect(DatabaseEntry::count())->toBe(2);
    expect(DatabaseEntry::where('callsign', 'DY3EOR')->first()->name)->toBe('EXIE UPDATED');
});

test('import command reports missing file', function () {
    Storage::fake('local');

    $this->artisan('netcall:import-database')
        ->expectsOutputToContain('not found')
        ->assertExitCode(1);
});
