<?php
	namespace App\Modules\RolesAndPermissions\Middlewares;

	use Illuminate\Database\Eloquent\Model;

	class Can extends PermissionMiddleware {

		private readonly array $permissions;

		/**
		 * @param      string|array  $permission  The permission, or all the permissions required
		 */
		public function __construct(string|array $permission) {
			$this->permissions = (array) $permission;
		}

		#[\Override]
		protected function isAllowed(?Model $subject): bool {
			return \App\System\Authorization\Authorizer::allows($this->permissions, $subject);
		}
	}