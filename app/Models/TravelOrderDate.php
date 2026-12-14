<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TravelOrderDate extends Model
{
    protected $fillable = ['date', 'portion', 'status', 'reason', 'cancellation_reason'];
}
