<?php

namespace App\Models;

use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    /** @use HasFactory<RoleFactory> */
    use HasFactory;

    protected $fillable = ['name', 'guard_name', 'description'];

    protected function casts(): array
    {
        return ['create_travel_requests' => 'boolean', 'approve_travel_requests' => 'boolean'];
    }

    public function canCreateTravel(): bool
    {
        return in_array($this->name, ['HR Office', 'HRMO Head'], true)
            && ($this->create_travel_requests ?? true);
    }

    public function canApproveTravel(): bool
    {
        return in_array($this->name, ['HR Office', 'HRMO Head'], true)
            && ($this->approve_travel_requests ?? ($this->name === 'HRMO Head'));
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
