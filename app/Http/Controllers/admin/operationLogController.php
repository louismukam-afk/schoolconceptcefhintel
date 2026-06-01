<?php namespace gesecole\Http\Controllers\admin;

use gesecole\Http\Controllers\Controller;
use gesecole\OperationLog;
use gesecole\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class operationLogController extends Controller
{
    public function __construct()
    {
        session(['big_title' => 'Journal des operations']);
        $this->renewSchoolYear();
    }

    public function index(Request $request)
    {
        $dateDebut = $request->input('date_debut', date('Y-m-d'));
        $dateFin = $request->input('date_fin', date('Y-m-d'));
        $userId = $request->input('id_user');
        $method = $request->input('method');
        $route = $request->input('route');
        $hasRequestUrl = Schema::hasColumn('operation_logs', 'request_url');

        $logs = OperationLog::orderBy('created_at', 'desc')
            ->where('created_at', '>=', $dateDebut . ' 00:00:00')
            ->where('created_at', '<=', $dateFin . ' 23:59:59');

        if ($userId !== null && strlen($userId) > 0) {
            $logs->where('id_user', '=', $userId);
        }

        if ($method !== null && strlen($method) > 0) {
            $logs->where('method', '=', $method);
        }

        if ($route !== null && strlen($route) > 0) {
            $logs->where(function ($query) use ($route, $hasRequestUrl) {
                $query->where('route_name', 'LIKE', '%' . $route . '%')
                    ->orWhere('route_uri', 'LIKE', '%' . $route . '%');

                if ($hasRequestUrl) {
                    $query->orWhere('request_url', 'LIKE', '%' . $route . '%');
                }
            });
        }

        return view('admin.operation_logs')
            ->with('titre', 'Journal des operations')
            ->with('logs', $logs->paginate(100))
            ->with('users', User::orderBy('fullname')->get())
            ->with('date_debut', $dateDebut)
            ->with('date_fin', $dateFin)
            ->with('id_user', $userId)
            ->with('method', $method)
            ->with('route', $route);
    }
}
