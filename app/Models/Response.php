<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Table(keyType: 'string', incrementing: false)]
#[Fillable([
    'id', 'template_id', 'template_version', 'token', 'status', 'answers_json',
    'started_at', 'submitted_at', 'locale', 'consent_text', 'consent_at',
    'device_class', 'country_code', 'session_id', 'user_id', 'is_preview',
])]
class Response extends Model
{
    public const CREATED_AT = 'started_at';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'answers_json' => 'array',
            'template_version' => 'integer',
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'consent_at' => 'datetime',
            'is_preview' => 'boolean',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(Template::class);
    }

    public function synthesis(): HasOne
    {
        return $this->hasOne(SynthesisRecord::class, 'response_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
