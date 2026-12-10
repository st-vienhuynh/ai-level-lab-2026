<?php

declare(strict_types=1);

use App\Services\ContactRowValidator;
use App\Support\ContactCsvSchema;

test('accepts a valid row', function () {
    expect((new ContactRowValidator)->rejectReason(['An', 'an@example.com']))->toBeNull();
});

test('rejects invalid rows with a reason', function (array $row, string $reason) {
    expect((new ContactRowValidator)->rejectReason($row))->toBe($reason);
})->with([
    'too few columns' => [['An'], 'column_count_mismatch'],
    'too many columns' => [['An', 'an@example.com', 'x'], 'column_count_mismatch'],
    'blank name' => [['  ', 'an@example.com'], 'name_required'],
    'name too long' => [[str_repeat('a', ContactCsvSchema::NAME_MAX_LENGTH + 1), 'an@example.com'], 'name_too_long'],
    'bad email' => [['An', 'not-an-email'], 'email_invalid'],
]);
