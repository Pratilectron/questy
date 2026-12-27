<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table(keyType: 'string', incrementing: false)]
#[Fillable([
    'id', 'template_id', 'endpoint_id', 'response_id', 'event', 'payload_json',
    'delivered_at', 'attempts', 'next_retry_at', 'last_status', 'last_error',
])]
class WebhookEvent extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload_json' => 'array',
            'delivered_at' => 'datetime',
            'next_retry_at' => 'datetime',
            'attempts' => 'integer',
            'last_status' => 'integer',
        ];
    }
}
