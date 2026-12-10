<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\ProcessCsvImport;
use App\Repositories\ImportJobRepository;
use App\Support\ContactCsvSchema;
use Illuminate\Console\Command;

class ImportCsvCommand extends Command
{
    protected $signature = 'lab:import-csv {file : CSV file name inside the import directory}';

    protected $description = 'Queue the import of a contact CSV file';

    public function handle(ImportJobRepository $jobs): int
    {
        $fileName = (string) $this->argument('file');

        if (! ContactCsvSchema::isValidFileName($fileName)) {
            $this->error('Invalid file name. Use letters, digits, "_" or "-" with a .csv extension.');

            return self::INVALID;
        }

        $job = $jobs->create($fileName);
        ProcessCsvImport::dispatch($job->uuid);

        $this->info("Import job queued: {$job->uuid}");

        return self::SUCCESS;
    }
}
