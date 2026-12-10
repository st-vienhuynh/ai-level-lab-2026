<?php

declare(strict_types=1);

return [
    // Storage disk and folder the CSV files are read from.
    'disk' => env('LAB_IMPORT_DISK', 'local'),
    'directory' => env('LAB_IMPORT_DIRECTORY', 'imports'),

    // Rows written per insert.
    'chunk_size' => (int) env('LAB_IMPORT_CHUNK_SIZE', 500),
];
