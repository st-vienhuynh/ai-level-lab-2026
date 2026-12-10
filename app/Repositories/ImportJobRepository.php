<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Enums\ImportJobStatus;
use App\Models\ImportJob;
use Illuminate\Support\Str;

class ImportJobRepository
{
    public function create(string $fileName): ImportJob
    {
        return ImportJob::query()->create([
            'uuid' => (string) Str::uuid(),
            'file_name' => $fileName,
            'status' => ImportJobStatus::PENDING,
        ]);
    }

    public function findByUuid(string $uuid): ?ImportJob
    {
        return ImportJob::query()->where('uuid', $uuid)->first();
    }

    public function markProcessing(ImportJob $job): void
    {
        $job->update(['status' => ImportJobStatus::PROCESSING, 'started_at' => now()]);
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function finish(ImportJob $job, ImportJobStatus $status, array $metadata): void
    {
        $job->update(['status' => $status, 'metadata' => $metadata, 'finished_at' => now()]);
    }
}
