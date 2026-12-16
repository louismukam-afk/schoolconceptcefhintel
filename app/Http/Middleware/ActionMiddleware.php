<?php namespace gesecole\Http\Middleware;

use Closure;
use gesecole\User;
use Illuminate\Support\Facades\Auth;

class ActionMiddleware {

	/**
	 * Handle an incoming request.
	 *
	 * @param  \Illuminate\Http\Request  $request
	 * @param  \Closure  $next
	 * @return mixed
	 */
	public function handle($request, Closure $next)
	{
        $params = $request->route()->getAction();
        // section is your key in route, of course it could have any name
        $action = $params['action'];
        $user = Auth::user();

	    if (!$user->canDoAction($action)) {
	        if($request->ajax()) {
	            return response('not_auth', 403);
            }
            return redirect()->to(url('/not-authorized'))->with('access_denied_details', array(
                'user_id' => $user->id,
                'path' => $request->path(),
                'permission' => implode(', ', (array) $action),
            ));
        }
		return $next($request);
	}

	public static function hasAction(User $user, $action) {
	    return true;
    }

}
