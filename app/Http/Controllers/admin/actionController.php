<?php namespace gesecole\Http\Controllers\admin;

use gesecole\Action;
use gesecole\ActionRoute;
use gesecole\Functions;
use gesecole\Http\Requests;
use gesecole\Http\Controllers\Controller;

use gesecole\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;

class actionController extends Controller {

	/**
	 * Display a listing of the resource.
	 *
	 * @return Response
	 */
	public function index($id)
	{
        $u=User::with('actions')->find($id);
        $actions = $u->actions->fetch('action_name')->toArray();
        $titre = trans_choice('admin.action', 10) . ': '.$u->fullname;
        $r=Action::where('id_user', '=', $id)->get();
        $syncedRoutes = ActionRoute::where('active', '=', 1)
            ->orderBy('permission_action')
            ->orderBy('uri')
            ->get();

        $ro=\Auth::user()->roles->fetch('value')->toArray();
        $valid=Functions::pp_exists($ro,0);

        $values= array('titre'=>$titre,'actions'=>$r,'actions_array' => $actions,'validated'=>$valid,'user'=>$u,'synced_routes'=>$syncedRoutes);
        if(session('success')){
            Session::forget('success');
            $values['success']=true;
        }
        if(session('sync_success')){
            $values['sync_success']=session('sync_success');
            Session::forget('sync_success');
        }

        return view('admin.actions',$values);
	}

	/**
	 * Show the form for creating a new resource.
	 *
	 * @return Response
	 */
	public function create()
	{
		//
	}

	/**
	 * Store a newly created resource in storage.
	 *
	 * @return Response
	 */
	public function store()
	{
		//
	}

	/**
	 * Display the specified resource.
	 *
	 * @param  int  $id
	 * @return Response
	 */
	public function show($id)
	{
		//
	}

	/**
	 * Show the form for editing the specified resource.
	 *
	 * @param  int  $id
	 * @return Response
	 */
	public function edit($id)
	{
		//
	}

	/**
	 * Update the specified resource in storage.
	 *
	 * @param  int  $id
	 * @return Response
	 */
	public function update(Request $request)
	{
		$this->validate($request, [
		    'id' => 'required',
        ]);
		$current_user = Auth::user();
		$id = $request->input('id');

		if($current_user->id != $id) {
            $actions = array_unique($request->input('actions', []));
            Action::where('id_user', '=', $id)->delete();
            foreach ($actions as $a) {
                $ac = new Action();
                $ac->id_user = $id;
                $ac->action_name = $a;
                $ac->save();
            }
        }


        return redirect()->to(\URL::previous())->with('success',true);
    }

    public function syncRoutes()
    {
        $count = 0;
        $seen = [];

        foreach (Route::getRoutes() as $route) {
            $routeAction = $route->getAction();
            $permissionAction = isset($routeAction['action']) ? $routeAction['action'] : $this->guessPermissionAction($route);

            foreach ($route->getMethods() as $method) {
                if ($method == 'HEAD') {
                    continue;
                }

                $uri = $route->getPath();
                $key = $method . '|' . $uri;
                $seen[] = $key;

                $actionRoute = ActionRoute::firstOrNew([
                    'method' => $method,
                    'uri' => $uri,
                ]);
                $actionRoute->route_name = isset($routeAction['as']) ? $routeAction['as'] : null;
                $actionRoute->controller_action = isset($routeAction['controller']) ? $routeAction['controller'] : null;
                $actionRoute->permission_action = $permissionAction;
                $actionRoute->operation_type = $this->detectOperationType($method, $uri, $actionRoute->controller_action);
                $actionRoute->active = 1;
                $actionRoute->save();
                $count++;
            }
        }

        $all = ActionRoute::all();
        foreach ($all as $route) {
            if (!in_array($route->method . '|' . $route->uri, $seen)) {
                $route->active = 0;
                $route->save();
            }
        }

        return redirect()->to(\URL::previous())->with('sync_success', $count);
    }

    protected function guessPermissionAction($route)
    {
        $uri = $route->getPath();
        $method = current($route->getMethods());
        $value = strtoupper($method . '_' . preg_replace('/[^A-Za-z0-9]+/', '_', $uri));

        return 'ROUTE_' . trim($value, '_');
    }

    protected function detectOperationType($method, $uri, $controller)
    {
        $method = strtoupper($method);
        $uri = strtolower($uri);
        $controller = strtolower($controller);

        if (strpos($uri, 'destroy') !== false || strpos($uri, 'delete') !== false || strpos($uri, 'remove') !== false || strpos($controller, 'destroy') !== false) {
            return 'suppression';
        }
        if (strpos($uri, 'store') !== false || strpos($uri, 'create') !== false || strpos($controller, 'store') !== false || strpos($controller, 'create') !== false) {
            return 'creation';
        }
        if ($method !== 'GET' || strpos($uri, 'update') !== false || strpos($uri, 'edit') !== false || strpos($controller, 'update') !== false || strpos($controller, 'edit') !== false) {
            return 'modification';
        }
        if (strpos($uri, 'show') !== false || strpos($uri, 'print') !== false || strpos($uri, 'liste') !== false || strpos($uri, 'list') !== false) {
            return 'visualisation';
        }
        return 'affichage';
    }

	/**
	 * Remove the specified resource from storage.
	 *
	 * @param  int  $id
	 * @return Response
	 */
	public function destroy($id)
	{
		//
	}

}
