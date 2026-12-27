<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table(keyType: 'string', incrementing: false)]
#[Fillable([
    'id', 'slug', 'title', 'description', 'category', 'status', 'version',
    'owner_id', 'schema_json', 'published_schema_json', 'published_at', 'retention_months',
])]
class Template extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'schema_json' => 'array',
            'published_schema_json' => 'array',
            'version' => 'integer',
            'retention_months' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function responses(): HasMany
    {
        return $this->hasMany(Response::class);
    }

    public function isOwnedBy(?int $userId): bool
    {
        return $userId !== null && $this->owner_id === (string) $userId;
    }

    public function isSystem(): bool
    {
        return $this->owner_id === 'system';
    }

    public function liveSchema(): array
    {
        if ($this->status === 'publie' && is_array($this->published_schema_json)) {
            return $this->published_schema_json;
        }

        return $this->schema_json ?? ['settings' => [], 'questions' => []];
    }
}
