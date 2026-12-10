<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ImportJobStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $uuid
 * @property string $file_name
 * @property ImportJobStatus $status
 * @property array<string, mixed>|null $metadata
 */
class ImportJob extends Model
{
    protected $fillable = ['uuid', 'file_name', 'status', 'metadata', 'started_at', 'finished_at'];

    protected function casts(): array
    {
        return [
            'status' => ImportJobStatus::class,
            'metadata' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<Contact, $this>
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }
}
