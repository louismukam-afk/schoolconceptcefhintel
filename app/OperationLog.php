<?php namespace gesecole;

use Illuminate\Database\Eloquent\Model;

class OperationLog extends Model
{
    protected $table = 'operation_logs';

    protected $fillable = [
        'id_user',
        'user_name',
        'operation_type',
        'method',
        'request_url',
        'route_uri',
        'route_name',
        'controller_action',
        'permission_action',
        'status_code',
        'ip_address',
        'details',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user');
    }
}
