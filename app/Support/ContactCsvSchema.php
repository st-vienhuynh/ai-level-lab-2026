<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Layout of the contact CSV file.
 */
final class ContactCsvSchema
{
    /** @var list<string> */
    public const array HEADER = ['name', 'email'];

    public const string FILE_PATTERN = '/^[A-Za-z0-9_\-]+\.csv$/';

    public const int NAME_MAX_LENGTH = 255;

    public static function isValidFileName(string $fileName): bool
    {
        return preg_match(self::FILE_PATTERN, $fileName) === 1;
    }
}
