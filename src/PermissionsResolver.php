<?php
	namespace App\Modules\RolesAndPermissions;

	/**
	 * Gets the permissions that a model has through its roles, for the Authorizer.
	 * They are kept in the cache for the seconds of "permissions_cache_ttl" in config/roles_and_permissions.php.
	 */
	class PermissionsResolver {

		/**
		 * Prefix of the cache keys
		 */
		private const string KEY_PREFIX = "roles_and_permissions.permissions.";

		/**
		 * Lifetime in seconds of an entry when the config doesn't set it
		 */
		private const int DEFAULT_TTL = 3600;

		/**
		 * Lifetime in seconds of an entry, null to use the one of the cache store.
		 *
		 * @return     int|null
		 */
		private static function ttl(): ?int {
			$seconds = (int)config("roles_and_permissions.permissions_cache_ttl", self::DEFAULT_TTL);
			return $seconds > 0 ? $seconds : null;
		}

		/**
		 * Entries already read during the request
		 *
		 * @var array
		 */
		private static array $memory = [];

		/**
		 * Removes the cached permissions of every model, to be called when roles or permissions change.
		 *
		 * @return     void
		 */
		public static function invalidate(): void {
			\App\System\Cache::deleteByPrefix(self::KEY_PREFIX);
			self::$memory = [];
		}

		/**
		 * Cache key of the model entry. The backslashes of the class name become dots (PSR-16).
		 *
		 * @param      \Illuminate\Database\Eloquent\Model  $model
		 *
		 * @return     string
		 */
		private static function key(\Illuminate\Database\Eloquent\Model $model): string {
			$class_name = \App\Classes\Str::sanitize_string($model::class, "", ["\\" => "."]);
			return self::KEY_PREFIX . $class_name . "." . $model->getKey();
		}

		/**
		 * Loads the permissions of the model roles from the database.
		 *
		 * @param      \Illuminate\Database\Eloquent\Model  $model
		 *
		 * @return     array  Permission name by permission id
		 */
		private static function load(\Illuminate\Database\Eloquent\Model $model): array {
			return Permission::whereIn("id", function($query) use ($model) {
				$query->select("permission_id")
				->from("roles_permissions")
				->whereIn("role_id", function($roles_query) use ($model) {
					$roles_query->select("role_id")
					->from("models_roles")
					->where("model_type", $model->getMorphClass())
					->where("model_id", $model->getKey());
				});
			})->pluck("name", "id")->toArray();
		}

		/**
		 * Permissions of the model.
		 *
		 * @param      \Illuminate\Database\Eloquent\Model  $model
		 *
		 * @return     array  Permission name by permission id
		 */
		public static function get(\Illuminate\Database\Eloquent\Model $model): array {
			if(!$model->exists) {
				return [];
			}
			$key = self::key($model);
			if(!isset(self::$memory[$key])) {
				$permissions = \App\System\Cache::get($key);
				if($permissions === null) {
					$permissions = self::load($model);
					\App\System\Cache::set($key, $permissions, self::ttl());
				}
				self::$memory[$key] = $permissions;
			}
			return self::$memory[$key];
		}

		/**
		 * Whether the model has the permission.
		 *
		 * @param      \Illuminate\Database\Eloquent\Model  $model
		 * @param      mixed                                $permission  The permission id, name or Permission instance
		 *
		 * @return     bool
		 */
		public static function has(\Illuminate\Database\Eloquent\Model $model, mixed $permission): bool {
			if(!($permission instanceof Permission) && !is_int($permission) && !is_string($permission)) {
				return false;
			}
			$permissions = self::get($model);
			if($permission instanceof Permission) {
				return isset($permissions[$permission->id]);
			}
			if(is_int($permission) || ctype_digit((string) $permission)) {
				return isset($permissions[(int) $permission]);
			}
			return in_array($permission, $permissions, true);
		}
	}
