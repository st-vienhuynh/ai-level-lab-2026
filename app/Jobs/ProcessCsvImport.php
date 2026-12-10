<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Repositories\ImportJobRepository;
use App\Services\CsvImportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class ProcessCsvImport implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public readonly string $importJobUuid) {}

    public function handle(ImportJobRepository $jobs, CsvImportService $service): void
    {
        $job = $jobs->findByUuid($this->importJobUuid);

        if ($job === null || ! $job->status->isProcessable()) {
            Log::warning('import.skipped', ['job' => $this->importJobUuid, 'status' => $job?->status->name]);

            return;
        }

        $service->run($job);
    }
}
