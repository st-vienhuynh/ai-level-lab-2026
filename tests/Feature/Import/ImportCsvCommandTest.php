<?php

declare(strict_types=1);

use App\Enums\ImportJobStatus;
use App\Models\Contact;
use App\Models\ImportJob;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
});

function putImport(string $name, string $content): void
{
    Storage::disk('local')->put('imports/'.$name, $content);
}

function lastJob(): ImportJob
{
    return ImportJob::query()->latest('id')->firstOrFail();
}

test('imports every valid row and completes', function () {
    putImport('ok.csv', "name,email\nAn,an@example.com\nBinh,binh@example.com\n");

    $this->artisan('lab:import-csv', ['file' => 'ok.csv'])->assertSuccessful();

    $job = lastJob();
    expect($job->status)->toBe(ImportJobStatus::COMPLETED)
        ->and($job->metadata['metrics'])->toBe(['total_rows' => 2, 'processed_rows' => 2, 'failed_rows' => 0])
        ->and(Contact::query()->count())->toBe(2);
});

test('keeps valid rows and reports rejected lines', function () {
    putImport('partial.csv', "name,email\nAn,an@example.com\n,missing@example.com\nCuong,not-an-email\n");

    $this->artisan('lab:import-csv', ['file' => 'partial.csv'])->assertSuccessful();

    $job = lastJob();
    expect($job->status)->toBe(ImportJobStatus::COMPLETED_WITH_ERRORS)
        ->and($job->metadata['errors'])->toBe([
            ['line' => 3, 'reason' => 'name_required'],
            ['line' => 4, 'reason' => 'email_invalid'],
        ])
        ->and(Contact::query()->count())->toBe(1);
});

test('fails when no row is valid', function () {
    putImport('bad.csv', "name,email\n,x\n");

    $this->artisan('lab:import-csv', ['file' => 'bad.csv'])->assertSuccessful();

    expect(lastJob()->status)->toBe(ImportJobStatus::FAILED);
});

test('completes with zero rows when the file has only a header', function () {
    putImport('empty.csv', "name,email\n");

    $this->artisan('lab:import-csv', ['file' => 'empty.csv'])->assertSuccessful();

    expect(lastJob()->status)->toBe(ImportJobStatus::COMPLETED)
        ->and(lastJob()->metadata['metrics']['total_rows'])->toBe(0);
});

test('fails the job on a wrong header', function () {
    putImport('header.csv', "full_name,mail\nAn,an@example.com\n");

    expect(fn () => $this->artisan('lab:import-csv', ['file' => 'header.csv'])->run())
        ->toThrow(RuntimeException::class);

    expect(lastJob()->status)->toBe(ImportJobStatus::FAILED)
        ->and(lastJob()->metadata['error'])->toContain('Invalid header');
});

test('fails the job when the file does not exist', function () {
    expect(fn () => $this->artisan('lab:import-csv', ['file' => 'missing.csv'])->run())
        ->toThrow(RuntimeException::class);

    expect(lastJob()->status)->toBe(ImportJobStatus::FAILED);
});

test('rejects unsafe file names without creating a job', function (string $name) {
    $this->artisan('lab:import-csv', ['file' => $name])->assertExitCode(2);

    expect(ImportJob::query()->count())->toBe(0);
})->with(['../secret.csv', 'a/b.csv', 'data.txt', '.env']);

test('rejects a later row with the same email, ignoring case, and stores emails lowercased', function () {
    putImport('dupe.csv', "name,email\nAn,An@Example.com\nBinh,binh@example.com\nAn Two,an@example.com\n");

    $this->artisan('lab:import-csv', ['file' => 'dupe.csv'])->assertSuccessful();

    $job = lastJob();
    expect($job->status)->toBe(ImportJobStatus::COMPLETED_WITH_ERRORS)
        ->and($job->metadata['errors'])->toBe([['line' => 4, 'reason' => 'duplicate_email']])
        ->and(Contact::query()->orderBy('id')->pluck('email')->all())->toBe(['an@example.com', 'binh@example.com']);
});

test('rejects an email that an earlier import already stored', function () {
    putImport('first.csv', "name,email\nAn,an@example.com\n");
    putImport('second.csv', "name,email\nAn Again,AN@example.com\nCuong,cuong@example.com\n");

    $this->artisan('lab:import-csv', ['file' => 'first.csv'])->assertSuccessful();
    $this->artisan('lab:import-csv', ['file' => 'second.csv'])->assertSuccessful();

    expect(lastJob()->metadata['errors'])->toBe([['line' => 2, 'reason' => 'duplicate_email']])
        ->and(Contact::query()->count())->toBe(2);
});

test('rejects duplicates across chunks and keeps errors ordered by line', function () {
    config(['lab_import.chunk_size' => 2]);
    putImport('chunks.csv', "name,email\nAn,a@example.com\nBinh,b@example.com\nCuong,a@example.com\n,x@example.com\nDung,d@example.com\n");

    $this->artisan('lab:import-csv', ['file' => 'chunks.csv'])->assertSuccessful();

    $job = lastJob();
    expect($job->metadata['errors'])->toBe([
        ['line' => 4, 'reason' => 'duplicate_email'],
        ['line' => 5, 'reason' => 'name_required'],
    ])
        ->and($job->metadata['metrics'])->toBe(['total_rows' => 5, 'processed_rows' => 3, 'failed_rows' => 2]);
});

test('fails a re-import of the same file because every row is a duplicate', function () {
    putImport('again.csv', "name,email\nAn,an@example.com\nBinh,binh@example.com\n");

    $this->artisan('lab:import-csv', ['file' => 'again.csv'])->assertSuccessful();
    $this->artisan('lab:import-csv', ['file' => 'again.csv'])->assertSuccessful();

    expect(lastJob()->status)->toBe(ImportJobStatus::FAILED)
        ->and(array_column(lastJob()->metadata['errors'], 'reason'))->toBe(['duplicate_email', 'duplicate_email'])
        ->and(Contact::query()->count())->toBe(2);
});
