<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\LogsActivity;

class UserPermission extends Model
{
    use LogsActivity;
    protected $table = 'car_user_permissions';
    protected $fillable = ['name', 'permissions', 'status']; // REQUIRED for create()

    protected $casts = [
        'permissions' => 'array', // auto-cast JSON <-> array
        'status' => 'string',
    ];

    public function users()
    {
        return $this->hasMany(User::class, 'user_permission_id');
    }
}
