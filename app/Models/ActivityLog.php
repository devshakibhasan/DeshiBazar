<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Audit trail entry recording which staff member performed what CRUD operation and field changes.
 */
#[Fillable([
    'user_id',
    'actor_name',
    'actor_role',
    'module',
    'action',
    'subject_type',
    'subject_id',
    'subject_label',
    'description',
    'changes',
    'ip_address',
])]
class ActivityLog extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'changes' => 'array',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
