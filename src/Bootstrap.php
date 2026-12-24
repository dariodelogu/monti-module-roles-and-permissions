<?php
	namespace App\Modules\RolesAndPermissions;

	class Bootstrap {

		public function init() {
			new RolesAndPermissions()->load_routes();
			\App\System\MVC\View\View::addModuleSourcePath(__DIR__ . "/views", "RolesAndPermissions");
			\App\System\Project::pushModule("RolesAndPermissions", RolesAndPermissions::class);
			//the permissions of the users come from their roles; who doesn't have it is left to the other resolvers
			\App\System\Authorization\Authorizer::resolver(
				\App\Modules\Users\User::class,
				fn(\Illuminate\Database\Eloquent\Model $subject, string $permission) => PermissionsResolver::has($subject, $permission) ? true : null
			);
		}
	}
