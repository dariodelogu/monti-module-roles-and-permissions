<?php
	namespace App\Modules\RolesAndPermissions\Middlewares;

	use Illuminate\Database\Eloquent\Model;

	class CanAny extends PermissionMiddleware {

		/**
		 * @var        array  Permissions, at least one is required
		 */
		private readonly array $permissions;

		/**
		 * @param      string|array  $permissions  The permissions, at least one is required
		 */
		public function __construct(string|array $permissions) {
			$this->permissions = (array) $permissions;
		}

		#[\Override]
		protected function isAllowed(?Model $subject): bool {
			return \App\System\Authorization\Authorizer::allowsAny($this->permissions, $subject);
		}
	}