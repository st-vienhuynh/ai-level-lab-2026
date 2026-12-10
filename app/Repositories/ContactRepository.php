<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Contact;

class ContactRepository
{
    /**
     * @param  list<array{name: string, email: string}>  $rows
     */
    public function insertForJob(int $importJobId, array $rows): void
    {
        if ($rows === []) {
            return;
        }

        $now = now();
        $records = array_map(
            fn (array $row): array => [
                'import_job_id' => $importJobId,
                'name' => $row['name'],
                'email' => $row['email'],
                'created_at' => $now,
                'updated_at' => $now,
            ],
            $rows,
        );

        Contact::query()->insert($records);
    }
}
