<?php
	namespace App\Modules\RolesAndPermissions\Middlewares;

	use Illuminate\Database\Eloquent\Model;
	use Psr\Http\Message\ResponseInterface;
	use Psr\Http\Message\ServerRequestInterface;
	use Psr\Http\Server\RequestHandlerInterface;

	abstract class PermissionMiddleware {

		/**
		 * Whether the subject passes the check.
		 *
		 * @param      Model|null  $subject  The logged user, null if nobody is logged
		 *
		 * @return     bool
		 */
		abstract protected function isAllowed(?Model $subject): bool;

		/**
		 * Passes allowed users. Redirects guests to the login, answers 403 to the others and to AJAX requests.
		 * @param      ServerRequestInterface  $request  Current request
		 * @param      RequestHandlerInterface  $handler  Next handler
		 * @return     ResponseInterface
		 */
		public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface {
			$subject = \Auth::user();
			if($this->isAllowed($subject)) {
				return $handler->handle($request);
			}
			if($subject === null && !\App\System\Http\ServerRequest::get()->isAjax()) {
				$query = $request->getUri()->getQuery();
				\Session::set("login_redirect_url", router()->currentRoute()->toUrl() . ($query !== "" ? "?" . $query : ""));
				return \App\System\Http\Response::redirect(url("users.login"));
			}
			abort(403);
		}
	}