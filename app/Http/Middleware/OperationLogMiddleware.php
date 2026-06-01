<?php namespace gesecole\Http\Middleware;

use Closure;
use gesecole\OperationLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class OperationLogMiddleware
{
    public function handle($request, Closure $next)
    {
        $response = $next($request);

        if (Auth::check() && $request->route()) {
            $this->logOperation($request, $response);
        }

        return $response;
    }

    protected function logOperation($request, $response)
    {
        try {
            $routeAction = $request->route()->getAction();
            $user = Auth::user();

            $data = [
                'id_user' => $user ? $user->id : null,
                'user_name' => $user ? $user->fullname : null,
                'operation_type' => $this->detectOperationType($request, $routeAction),
                'method' => $request->method(),
                'route_uri' => $request->route()->getPath(),
                'route_name' => isset($routeAction['as']) ? $routeAction['as'] : null,
                'controller_action' => isset($routeAction['controller']) ? $routeAction['controller'] : null,
                'permission_action' => isset($routeAction['action']) ? $routeAction['action'] : null,
                'status_code' => method_exists($response, 'getStatusCode') ? $response->getStatusCode() : null,
                'ip_address' => $request->ip(),
                'details' => json_encode($this->filteredInput($request)),
            ];

            if (Schema::hasColumn('operation_logs', 'request_url')) {
                $data['request_url'] = $request->path();
            }

            OperationLog::create($data);
        } catch (\Exception $e) {
            // Le journal ne doit jamais bloquer l'operation utilisateur.
        }
    }

    protected function detectOperationType($request, $routeAction)
    {
        $method = strtoupper($request->method());
        $path = strtolower($request->path());
        $controller = strtolower(isset($routeAction['controller']) ? $routeAction['controller'] : '');

        if (strpos($path, 'destroy') !== false || strpos($path, 'delete') !== false || strpos($path, 'remove') !== false || strpos($controller, 'destroy') !== false) {
            return 'suppression';
        }
        if (strpos($path, 'store') !== false || strpos($path, 'create') !== false || strpos($controller, 'store') !== false || strpos($controller, 'create') !== false) {
            return 'creation';
        }
        if ($method !== 'GET' || strpos($path, 'update') !== false || strpos($path, 'edit') !== false || strpos($controller, 'update') !== false || strpos($controller, 'edit') !== false) {
            return 'modification';
        }
        if (strpos($path, 'show') !== false || strpos($path, 'print') !== false || strpos($path, 'liste') !== false || strpos($path, 'list') !== false) {
            return 'visualisation';
        }
        return 'affichage';
    }

    protected function filteredInput($request)
    {
        $data = $request->except(['password', 'password_again', 'ancien_mot_de_passe', 'nouveau_mot_de_passe', '_token']);

        foreach ($data as $key => $value) {
            if (is_string($value) && strlen($value) > 120) {
                $data[$key] = substr($value, 0, 120) . '...';
            }
        }

        return $data;
    }
}
