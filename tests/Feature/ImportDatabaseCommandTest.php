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

test('import handles UTF-8 BOM and quoted commas', function () {
    Storage::fake('local');
    Storage::put('imports/database.csv', implode("\n", [
        "\xEF\xBB\xBFCALLSIGN,NAME,LOCATION,GROUP AFFILIATION",
        'DY3BOM,EXIE,"MEYCAUAYAN, BULACAN",DX3ARS',
    ]));

    $this->artisan('netcall:import-database')->assertExitCode(0);

    expect(DatabaseEntry::where('callsign', 'DY3BOM')->first()->location)->toBe('MEYCAUAYAN, BULACAN');
});

test('import skips malformed rows', function () {
    Storage::fake('local');
    Storage::put('imports/database.csv', implode("\n", [
        'CALLSIGN,NAME,LOCATION,GROUP AFFILIATION',
        'DY3OK,GOOD,MARILAO,DX3ARS',
        'ONLY_CALLSIGN',  // short row -> padded, should import with nulls? No: this has 1 col vs 4 header -> array_pad pads -> fine, imports
        'A,B,C,D,EXTRA',  // long row -> array_combine fails -> skipped
    ]));

    $this->artisan('netcall:import-database')->assertExitCode(0);

    expect(DatabaseEntry::where('callsign', 'DY3OK')->exists())->toBeTrue();
    expect(DatabaseEntry::where('callsign', 'ONLY_CALLSIGN')->exists())->toBeTrue();
    expect(DatabaseEntry::where('callsign', 'A')->exists())->toBeFalse();
});
