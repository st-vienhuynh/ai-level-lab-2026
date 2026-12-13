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
    private const string DUPLICATE_EMAIL = 'duplicate_email';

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
                    $this->reject($job, $errors, $line, $reason);

                    continue;
                }

                $buffer[] = [
                    'line' => $line,
                    'name' => trim((string) $row[0]),
                    'email' => mb_strtolower(trim((string) $row[1])),
                ];
                if (count($buffer) >= $chunkSize) {
                    $processed += $this->flushChunk($job, $buffer, $errors);
                    $buffer = [];
                }
            }

            $processed += $this->flushChunk($job, $buffer, $errors);
        } finally {
            fclose($stream);
        }

        // Duplicates are found when a chunk is flushed, after later lines were validated.
        usort($errors, fn (array $a, array $b): int => $a['line'] <=> $b['line']);

        return [
            'metrics' => ['total_rows' => $total, 'processed_rows' => $processed, 'failed_rows' => $total - $processed],
            'errors' => $errors,
        ];
    }

    /**
     * Rejects rows whose email is already in contacts or earlier in this chunk
     * (earlier chunks are already inserted), then inserts the rest.
     *
     * @param  list<array{line: int, name: string, email: string}>  $buffer
     * @param  list<array{line: int, reason: string}>  $errors
     * @return int rows inserted
     */
    private function flushChunk(ImportJob $job, array $buffer, array &$errors): int
    {
        if ($buffer === []) {
            return 0;
        }

        $existing = array_flip($this->contacts->existingEmails(
            array_values(array_unique(array_column($buffer, 'email'))),
        ));

        $seen = [];
        $rows = [];
        foreach ($buffer as $row) {
            if (isset($existing[$row['email']]) || isset($seen[$row['email']])) {
                $this->reject($job, $errors, $row['line'], self::DUPLICATE_EMAIL);

                continue;
            }

            $seen[$row['email']] = true;
            $rows[] = ['name' => $row['name'], 'email' => $row['email']];
        }

        $this->contacts->insertForJob($job->id, $rows);

        return count($rows);
    }

    /**
     * @param  list<array{line: int, reason: string}>  $errors
     */
    private function reject(ImportJob $job, array &$errors, int $line, string $reason): void
    {
        $errors[] = ['line' => $line, 'reason' => $reason];
        Log::warning('import.row_rejected', ['job' => $job->uuid, 'line' => $line, 'reason' => $reason]);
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
