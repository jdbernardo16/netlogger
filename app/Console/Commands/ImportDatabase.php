<?php

namespace App\Console\Commands;

use App\Models\DatabaseEntry;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ImportDatabase extends Command
{
    protected $signature = 'netcall:import-database {file=imports/database.csv}';

    protected $description = 'Import the callsign database from a CSV (CALLSIGN,NAME,LOCATION,GROUP AFFILIATION)';

    public function handle(): int
    {
        $path = $this->argument('file');

        if (! Storage::disk('local')->exists($path)) {
            $this->error("File not found: storage/app/{$path}");

            return self::FAILURE;
        }

        $lines = array_filter(array_map('trim', explode("\n", Storage::disk('local')->get($path))));
        $header = str_getcsv(array_shift($lines));

        $created = 0;
        $updated = 0;
        foreach ($lines as $line) {
            $row = str_getcsv($line);
            $data = array_combine($header, array_pad($row, count($header), null));

            $entry = DatabaseEntry::updateOrCreate(
                ['callsign' => strtoupper(trim((string) $data['CALLSIGN']))],
                [
                    'name' => trim((string) ($data['NAME'] ?? '')),
                    'location' => trim((string) ($data['LOCATION'] ?? '')),
                    'group_affiliation' => trim((string) ($data['GROUP AFFILIATION'] ?? '')),
                ]
            );
            $entry->wasRecentlyCreated ? $created++ : $updated++;
        }

        $this->info("Imported {$created} new entries, updated {$updated}.");

        return self::SUCCESS;
    }
}
