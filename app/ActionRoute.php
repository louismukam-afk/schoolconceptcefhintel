<?php namespace gesecole;

use Illuminate\Database\Eloquent\Model;

class ActionRoute extends Model
{
    protected $table = 'action_routes';

    protected $fillable = [
        'method',
        'uri',
        'route_name',
        'controller_action',
        'permission_action',
        'operation_type',
        'active',
    ];
}
