<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeePrivacyNoticeVersion extends Model
{
    protected $fillable = ['version', 'content', 'is_development_placeholder', 'created_by'];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'is_development_placeholder' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
