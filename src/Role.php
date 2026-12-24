<?php
	namespace App\Modules\RolesAndPermissions;

	class Role extends \App\System\MVC\Model {

		/**
		 * @param      mixed  $permission  Permission id, name or instance
		 * @return     int|string|null  Null if the permission does not exist
		 */
		private function parsePermission(mixed $permission) {
			if(is_numeric($permission)) {
				return Permission::find($permission)?->id;
			}
			else if($permission instanceof \App\Modules\RolesAndPermissions\Permission) {
				return $permission->id;
			}
			else if(is_string($permission)) {
				return Permission::whereRaw("lower(name) = lower(?)", [$permission])->first()?->id ?? null;
			}
			return null;
		}

		/**
		 * Accepts id, name or instance.
		 * @param      mixed  $permission  Permission id, name or instance
		 * @return     bool  False if the permission was not found
		 */
		public function addPermission(mixed $permission) {
			return $this->addPermissions([$permission]);
		}

		/**
		 * Accepts ids, names or instances.
		 * @param      array|\Illuminate\Support\Collection  $permissions  Ids, names or instances
		 * @return     bool  False if no valid permission was given
		 */
		public function addPermissions(array|\Illuminate\Support\Collection $permissions) {
			if(is_array($permissions)) {
				$permissions = collect($permissions);
			}
			$parsed = $permissions->map(fn($permission) => $this->parsePermission($permission))
			->filter(fn($permission) => $permission);
			if($parsed->isEmpty()) {
				return false;
			}
			$this->permissions()->syncWithoutDetaching($parsed->toArray());
			$this->unsetRelation("permissions");
			PermissionsResolver::invalidate();
			return true;
		}

		/**
		 * Accepts id, name or instance.
		 * @param      mixed  $permission  Permission id, name or instance
		 * @return     bool  False if the permission was not found
		 */
		public function removePermission(mixed $permission) {
			return $this->removePermissions([$permission]);
		}

		/**
		 * Accepts ids, names or instances.
		 * @param      array|\Illuminate\Support\Collection  $permissions  Ids, names or instances
		 * @return     bool  False if no valid permission was given
		 */
		public function removePermissions(array|\Illuminate\Support\Collection $permissions) {
			if(is_array($permissions)) {
				$permissions = collect($permissions);
			}
			$parsed = $permissions->map(fn($permission) => $this->parsePermission($permission))
			->filter(fn($permission) => $permission);
			if($parsed->isEmpty()) {
				return false;
			}
			$this->permissions()->detach($parsed->toArray());
			$this->unsetRelation("permissions");
			PermissionsResolver::invalidate();
			return true;
		}

		public function emptyPermissions() {
			$this->permissions()->detach();
			$this->unsetRelation("permissions");
			PermissionsResolver::invalidate();
		}
		
		/**
		 * Accepts id, name or instance.
		 * @param      mixed  $permission  Permission id, name or instance
		 * @return     bool
		 */
		public function hasPermission(mixed $permission) {
			$perm = $this->parsePermission($permission);
			if($perm === null) {
				return false;
			}
			return $this->permissions->contains($perm);
		}
		
		/**
		 * Accepts ids, names or instances.
		 * @param      array|\Illuminate\Support\Collection  $permissions  Ids, names or instances
		 * @return     bool
		 */
		public function hasAnyPermission(array|\Illuminate\Support\Collection $permissions) {
			if(is_array($permissions)) {
				$permissions = collect($permissions);
			}
			$permissions = $permissions->map(fn($perm) => $this->parsePermission($perm))->toArray();
			return $this->permissions->filter(function($permission) use ($permissions) {
				return in_array($permission->id, $permissions);
			})->isNotEmpty();
		}

		/**
		 * The users who already have the role are left as they are.
		 * @param      \App\Modules\Users\User|array|\Illuminate\Support\Collection  $users  Saved users
		 * @return     bool  False if the role or every user is not saved
		 */
		public function assignTo(\App\Modules\Users\User|array|\Illuminate\Support\Collection $users): bool {
			if($users instanceof \App\Modules\Users\User) {
				$users = [$users];
			}
			$saved_users = collect($users)->filter(fn(\App\Modules\Users\User $user) => $user->exists);
			if(!$this->exists || $saved_users->isEmpty()) {
				return false;
			}
			$rows = [];
			foreach($saved_users as $user) {
				$rows[] = [
					"role_id" => $this->id,
					"model_id" => $user->getKey(),
					"model_type" => $user->getMorphClass()
				];
			}
			\App\System\Database::table("models_roles")->insertOrIgnore($rows);
			PermissionsResolver::invalidate();
			return true;
		}

		/**
		 * @return     \Illuminate\Database\Eloquent\Relations\BelongsToMany
		 */
		public function permissions() {
			return $this->belongsToMany(\App\Modules\RolesAndPermissions\Permission::class, "roles_permissions");
		}
	}