<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Outbound third-party webhook delivery attempt log.
 */
#[Fillable([
    'event',
    'url',
    'status_code',
    'success',
    'duration_ms',
    'payload_summary',
    'response_body',
])]
class WebhookLog extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'success' => 'boolean',
            'status_code' => 'integer',
            'duration_ms' => 'integer',
        ];
    }
}
