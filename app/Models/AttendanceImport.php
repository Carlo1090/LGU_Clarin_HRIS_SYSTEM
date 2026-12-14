<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property array{employees_affected?: int, unlinked_machine_ids?: list<int>, coverage?: array{from: string, to: string}|null, date_range?: array{from: string, to: string}|null}|null $recompute_summary
 */
class AttendanceImport extends Model
{
    protected $table = 'attendance_imports';

    protected $fillable = ['file_name', 'upload_batch', 'uploaded_by', 'status', 'error_message', 'imported_at', 'file_sha256', 'total_lines', 'inserted_count', 'duplicate_count', 'invalid_count', 'clock_offset_seconds', 'invalid_lines', 'recompute_summary'];

    protected function casts(): array
    {
        return ['invalid_lines' => 'array', 'recompute_summary' => 'array'];
    }

    /** @return BelongsTo<User, $this> */
    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
