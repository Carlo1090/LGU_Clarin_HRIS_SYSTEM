<?php

namespace App\Attendance\Models;

use Illuminate\Database\Eloquent\Model;

class AttendanceScheduleDraft extends Model
{
    protected $fillable = ['kind', 'owner_id', 'schedule_id', 'filed_by', 'previous', 'proposed', 'status'];

    protected function casts(): array
    {
        return ['previous' => 'array', 'proposed' => 'array'];
    }
}
