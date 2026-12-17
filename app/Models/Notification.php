<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    protected $table = 'notifications';

    protected $fillable = ['user_id', 'title', 'message', 'type', 'is_read', 'related_model_type', 'related_model_id', 'read_at'];

    protected function casts(): array
    {
        return ['is_read' => 'boolean', 'read_at' => 'datetime'];
    }

    public static function forEmployee(Employee $employee, Model $record, string $type, string $title, string $message): void
    {
        $accounts = User::query()->where('is_active', true);
        if ($employee->user_id !== null) {
            $accounts->whereKey($employee->user_id)->where(fn ($query) => $query
                ->whereNull('employee_id')->orWhere('employee_id', $employee->id));
        } else {
            $accounts->where('employee_id', $employee->id);
        }
        $recipients = $accounts->limit(2)->pluck('id');
        if ($recipients->count() !== 1) {
            return;
        }

        self::query()->create([
            'user_id' => $recipients->first(),
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'related_model_type' => $record->getMorphClass(),
            'related_model_id' => $record->getKey(),
        ]);
    }

    public static function passwordChanged(User $account): void
    {
        $account->notifications()->create([
            'title' => 'Account password changed',
            'message' => 'The password for your HRIS account was changed. Contact HR if you did not make this change.',
            'type' => 'account',
        ]);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
