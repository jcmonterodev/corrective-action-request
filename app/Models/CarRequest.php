<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class CarRequest extends Model
{
    use LogsActivity;
    protected $table = 'car_request';

    protected $fillable = [
        'car_no',
        'date_issued',
        'category',
        'source',
        'customer_supplier',
        'contact',
        'process_function',
        'iso_clause_no',
        'classification',
        'date_incident',
        'findings',
        'immediate_action',
        'root_cause',
        'created_by',
        'updated_by',
        'status',
    ];

    protected $casts = [
        'date_issued'   => 'date',
        'date_incident' => 'date',
    ];

    public function correctiveActions()
    {
        return $this->hasMany(CarCorrectiveAction::class, 'car_request_id');
    }

    public function followUps()
    {
        return $this->hasMany(FollowUp::class, 'car_request_id');
    }

    public function creator()
    {
        return $this->belongsTo(Employee::class, 'created_by');
    }
}
