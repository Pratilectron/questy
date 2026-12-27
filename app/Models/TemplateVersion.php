<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table(name: 'template_versions', keyType: 'string', incrementing: false)]
#[Fillable(['id', 'template_id', 'version', 'schema_json'])]
class TemplateVersion extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'schema_json' => 'array',
            'version' => 'integer',
        ];
    }
}
