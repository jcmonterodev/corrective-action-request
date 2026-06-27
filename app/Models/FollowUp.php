<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class FollowUp extends Model
{
    use LogsActivity;
    protected $table = 'car_follow_up';

    protected $fillable = [
        'car_request_id',
        'corrective_action_id',
        'findings',
        'verified_by',
        'follow_up_date',
        'set_new_date',
        'status',
    ];

    public function verifiedBy()
    {
        return $this->belongsTo(Employee::class, 'verified_by');
    }
    
    public function carRequest()
    {
        return $this->belongsTo(CarRequest::class, 'car_request_id');
    }

    public function getActivityPage(): string
    {
        $carNo = $this->carRequest?->car_no ?? "CAR #{$this->car_request_id}";
        return "Follow Up ({$carNo})";
    }

    public function getActivityDescription(string $action): string
    {
        $carNo = $this->carRequest?->car_no ?? "CAR #{$this->car_request_id}";
        $label = $action === 'deleted' ? 'Removed' : ucfirst($action);
        return "{$label} Follow Up for {$carNo}";
    }
}