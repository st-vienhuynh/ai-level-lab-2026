<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ImportJobStatus;
use App\Models\ImportJob;
use App\Repositories\ContactRepository;
use App\Repositories\ImportJobRepository;
use App\Support\ContactCsvSchema;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class CsvImportService
{
    public function __construct(
        private readonly ImportJobRepository $jobs,
        private readonly ContactRepository $contacts,
        private readonly ContactRowValidator $validator,
    ) {}

    public function run(ImportJob $job): void
    {
        $this->jobs->markProcessing($job);
        Log::info('import.started', ['job' => $job->uuid, 'file' => $job->file_name]);

        try {
            $metadata = $this->importFile($job);
        } catch (Throwable $e) {
            $this->jobs->finish($job, ImportJobStatus::FAILED, ['error' => $e->getMessage()]);
            Log::error('import.failed', ['job' => $job->uuid, 'error' => $e->getMessage()]);

            throw $e;
        }

        $status = $this->resolveStatus($metadata['metrics']);
        $this->jobs->finish($job, $status, $metadata);
        Log::info('import.finished', ['job' => $job->uuid, 'status' => $status->name] + $metadata['metrics']);
    }

    /**
     * @return array{metrics: array{total_rows: int, processed_rows: int, failed_rows: int}, errors: list<array{line: int, reason: string}>}
     */
    private function importFile(ImportJob $job): array
    {
        $stream = $this->openStream($job->file_name);

        try {
            $this->assertHeader(fgetcsv($stream, escape: ''));

            $chunkSize = max(1, (int) config('lab_import.chunk_size'));
            $buffer = [];
            $errors = [];
            $total = 0;
            $processed = 0;
            $line = 1;

            while (($row = fgetcsv($stream, escape: '')) !== false) {
                $line++;
                if ($row === [null]) {
                    continue; // blank line
                }
                $total++;

                $reason = $this->validator->rejectReason($row);
                if ($reason !== null) {
                    $errors[] = ['line' => $line, 'reason' => $reason];
                    Log::warning('import.row_rejected', ['job' => $job->uuid, 'line' => $line, 'reason' => $reason]);

                    continue;
                }

                $buffer[] = ['name' => trim((string) $row[0]), 'email' => trim((string) $row[1])];
                if (count($buffer) >= $chunkSize) {
                    $this->contacts->insertForJob($job->id, $buffer);
                    $processed += count($buffer);
                    $buffer = [];
                }
            }

            $this->contacts->insertForJob($job->id, $buffer);
            $processed += count($buffer);
        } finally {
            fclose($stream);
        }

        return [
            'metrics' => ['total_rows' => $total, 'processed_rows' => $processed, 'failed_rows' => $total - $processed],
            'errors' => $errors,
        ];
    }

    /**
     * @return resource
     */
    private function openStream(string $fileName)
    {
        $disk = Storage::disk((string) config('lab_import.disk'));
        $path = trim((string) config('lab_import.directory'), '/').'/'.$fileName;

        if (! $disk->exists($path)) {
            throw new RuntimeException("Import file not found: {$path}");
        }

        $stream = $disk->readStream($path);
        if (! is_resource($stream)) {
            throw new RuntimeException("Import file cannot be opened: {$path}");
        }

        return $stream;
    }

    /**
     * @param  list<string|null>|false  $header
     */
    private function assertHeader(array|false $header): void
    {
        $normalized = $header === false ? [] : array_map(fn (?string $v): string => trim((string) $v), $header);

        if ($normalized !== ContactCsvSchema::HEADER) {
            throw new RuntimeException('Invalid header, expected: '.implode(',', ContactCsvSchema::HEADER));
        }
    }

    /**
     * @param  array{total_rows: int, processed_rows: int, failed_rows: int}  $metrics
     */
    private function resolveStatus(array $metrics): ImportJobStatus
    {
        return match (true) {
            $metrics['total_rows'] > 0 && $metrics['processed_rows'] === 0 => ImportJobStatus::FAILED,
            $metrics['failed_rows'] > 0 => ImportJobStatus::COMPLETED_WITH_ERRORS,
            default => ImportJobStatus::COMPLETED,
        };
    }
}
