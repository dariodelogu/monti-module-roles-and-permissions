<?php
	namespace App\Modules\RolesAndPermissions;

	class Permission extends \App\System\MVC\Model {

		/**
		 * The roles that already have the permission are left as they are.
		 * @param      Role|array|\Illuminate\Support\Collection  $roles  Saved roles
		 * @return     bool  False if the permission or every role is not saved
		 */
		public function assignTo(Role|array|\Illuminate\Support\Collection $roles): bool {
			if($roles instanceof Role) {
				$roles = [$roles];
			}
			$saved_roles = collect($roles)->filter(fn(Role $role) => $role->exists);
			if(!$this->exists || $saved_roles->isEmpty()) {
				return false;
			}
			foreach($saved_roles as $role) {
				$role->permissions()->syncWithoutDetaching([$this->id]);
				$role->unsetRelation("permissions");
			}
			PermissionsResolver::invalidate();
			return true;
		}

		/**
		 * @return     \Illuminate\Database\Eloquent\Relations\BelongsToMany
		 */
		public function roles() {
			return $this->belongsToMany(\App\Modules\RolesAndPermissions\Role::class, "roles_permissions");
		}
	}