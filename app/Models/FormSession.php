<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table(name: 'form_sessions', keyType: 'string', incrementing: false)]
#[Fillable([
    'id', 'template_id', 'visitor_key', 'response_id', 'device_class', 'country_code',
    'is_preview', 'viewed_at', 'started_at', 'submitted_at', 'last_question_id',
])]
class FormSession extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_preview' => 'boolean',
            'viewed_at' => 'datetime',
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }
}
