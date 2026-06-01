<?php namespace gesecole\Http\Controllers\admin;

use gesecole\Http\Controllers\Controller;
use gesecole\OperationLog;
use gesecole\User;
use Illuminate\Http\Request;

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

        $logs = OperationLog::orderBy('created_at', 'desc')
            ->where('created_at', '>=', $dateDebut . ' 00:00:00')
            ->where('created_at', '<=', $dateFin . ' 23:59:59');

        if ($userId !== null && strlen($userId) > 0) {
            $logs->where('id_user', '=', $userId);
        }

        return view('admin.operation_logs')
            ->with('titre', 'Journal des operations')
            ->with('logs', $logs->paginate(100))
            ->with('users', User::orderBy('fullname')->get())
            ->with('date_debut', $dateDebut)
            ->with('date_fin', $dateFin)
            ->with('id_user', $userId);
    }
}
