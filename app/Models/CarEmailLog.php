<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CarEmailLog extends Model
{
    protected $fillable = [
        'car_request_id',
        'email_type',
        'recipient_email',
        'sent_date',
    ];

    protected $casts = [
        'sent_date' => 'date',
    ];

    public function carRequest(): BelongsTo
    {
        return $this->belongsTo(CarRequest::class);
    }
}
