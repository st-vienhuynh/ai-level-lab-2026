<?php

declare(strict_types=1);

namespace App\Services;

use App\Support\ContactCsvSchema;

class ContactRowValidator
{
    /**
     * Returns the reason the row is rejected, or null when it is valid.
     *
     * @param  list<string|null>  $row
     */
    public function rejectReason(array $row): ?string
    {
        if (count($row) !== count(ContactCsvSchema::HEADER)) {
            return 'column_count_mismatch';
        }

        [$name, $email] = array_map(fn (?string $v): string => trim((string) $v), $row);

        if ($name === '') {
            return 'name_required';
        }

        if (mb_strlen($name) > ContactCsvSchema::NAME_MAX_LENGTH) {
            return 'name_too_long';
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return 'email_invalid';
        }

        return null;
    }
}
