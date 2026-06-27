<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class CarCorrectiveAction extends Model
{
    use LogsActivity;

    protected $table = 'car_corrective_action';

    protected $fillable = [
        'car_request_id',
        'action',
        'action_owner_id',
        'timeline',
        'remarks',
        'status',
    ];

    protected $casts = [
        'timeline'      => 'date', // on CarCorrectiveAction model
    ];

    public function carRequest()
    {
        return $this->belongsTo(CarRequest::class);
    }

    public function correctiveActions()
    {
        return $this->hasMany(CarCorrectiveAction::class);
    }

    public function actionOwner()
    {
        return $this->belongsTo(Employee::class, 'action_owner_id');
    }

    public function getActivityPage(): string
    {
        $carNo = $this->carRequest?->car_no ?? "CAR #{$this->car_request_id}";
        return "Corrective Action ({$carNo})";
    }

    public function getActivityDescription(string $action): string
    {
        $carNo = $this->carRequest?->car_no ?? "CAR #{$this->car_request_id}";
        $label = $action === 'deleted' ? 'Removed' : ucfirst($action);
        return "{$label} Corrective Action for {$carNo}";
    }
}
