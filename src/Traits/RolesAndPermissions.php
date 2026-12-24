<?php
	namespace App\Modules\RolesAndPermissions\Traits;

	use \App\Modules\RolesAndPermissions\Role;

	trait RolesAndPermissions {
		
		/**
		 * Converts a role (id, name or Role) to its id.
		 *
		 * @param      mixed     $role   The role id, name or Role instance
		 *
		 * @return     int|null  The role id, null if the role does not exist
		 */
		private function parseRole(mixed $role) {
			if(is_numeric($role)) {
				return Role::find((int) $role)?->id;
			}
			else if($role instanceof Role) {
				return $role->id;
			}
			else if(is_string($role)) {
				return Role::whereRaw("lower(name) = lower(?)", [$role])->first()?->id ?? null;
			}
			return null;
		}

		/**
		 * Assigns a role to the model.
		 *
		 * @param      mixed  $role   The role id, name or Role instance
		 *
		 * @return     bool   False if the role was not found
		 */
		public function addRole(mixed $role) {
			return $this->addRoles([$role]);
		}

		/**
		 * Assigns roles to the model, roles already assigned are kept as they are.
		 *
		 * @param      array|\Illuminate\Support\Collection  $roles  Role ids, names or Role instances
		 *
		 * @return     bool  False if none of the roles was found
		 */
		public function addRoles(array|\Illuminate\Support\Collection $roles) {
			if(is_array($roles)) {
				$roles = collect($roles);
			}
			$parsed = $roles->map(fn($role) => $this->parseRole($role))
			->filter(fn($role) => $role);
			if($parsed->isEmpty()) {
				return false;
			}
			$pivot = ["model_type" => $this->getMorphClass()];
			$this->roles()->syncWithoutDetaching(
				$parsed->mapWithKeys(fn($role_id) => [$role_id => $pivot])->toArray()
			);
			$this->unsetRelation("roles");
			\App\Modules\RolesAndPermissions\PermissionsResolver::invalidate();
			return true;
		}

		/**
		 * Removes a role from the model.
		 *
		 * @param      mixed     $role   The role id, name or Role instance
		 *
		 * @return     int|bool  Number of removed assignments, false if the role was not found
		 */
		public function removeRole(mixed $role) {
			return $this->removeRoles([$role]);
		}

		/**
		 * Removes roles from the model.
		 *
		 * @param      array|\Illuminate\Support\Collection  $roles  Role ids, names or Role instances
		 *
		 * @return     int|bool  Number of removed assignments, false if none of the roles was found
		 */
		public function removeRoles(array|\Illuminate\Support\Collection $roles) {
			if(is_array($roles)) {
				$roles = collect($roles);
			}
			$parsed = $roles->map(fn($role) => $this->parseRole($role))
			->filter(fn($role) => $role);
			if($parsed->isEmpty()) {
				return false;
			}
			$detached = $this->roles()->detach($parsed->toArray());
			$this->unsetRelation("roles");
			\App\Modules\RolesAndPermissions\PermissionsResolver::invalidate();
			return $detached;
		}
		
		/**
		 * Whether the model has the role.
		 *
		 * @param      mixed  $role   The role id, name or Role instance
		 *
		 * @return     bool
		 */
		public function hasRole(mixed $role) {
			$_role = $this->parseRole($role);
			if($_role === null) {
				return false;
			}
			return $this->roles->contains($_role);
		}
		
		/**
		 * Whether the model has at least one of the roles.
		 *
		 * @param      array|\Illuminate\Support\Collection  $roles  Role ids, names or Role instances
		 *
		 * @return     bool
		 */
		public function hasAnyRole(array|\Illuminate\Support\Collection $roles) {
			if(is_array($roles)) {
				$roles = collect($roles);
			}
			$roles = $roles->map(fn($perm) => $this->parseRole($perm))->toArray();
			return $this->roles->filter(function($role) use ($roles) {
				return in_array($role->id, $roles);
			})->isNotEmpty();
		}

		/**
		 * Roles assigned to the model (models_roles filtered by the model class).
		 *
		 * @return     \Illuminate\Database\Eloquent\Relations\BelongsToMany
		 */
		public function roles() {
			return $this->belongsToMany(Role::class, "models_roles", "model_id")
			->wherePivot("model_type", $this->getMorphClass());
		}
	}