<?php
	namespace App\Modules\RolesAndPermissions;

	use App\System\Http\ServerRequest;
	use Illuminate\Database\Schema\Blueprint;

	class RolesAndPermissions extends \App\System\MVC\Controller {

		/**
		 * @return     array  List of arrays with "name" and "name_display"
		 */
		public function permissions(): array {
			return [
				[
					"name" => "roles.manage",
					"name_display" => "Manage roles"
				],
				[
					"name" => "permissions.manage",
					"name_display" => "Manage permissions"
				]
			];
		}

		public function setupDatabase(array $options = []) {
			$schema = \App\System\Database::schema();

			if(!$schema->hasTable("roles")) {
				$schema->create("roles", function(Blueprint $table) {
					$table->integer("id", true);
					$table->string("name", 100);
					$table->dateTime("created_at")->useCurrent();
					$table->dateTime("updated_at")->useCurrent()->useCurrentOnUpdate();
					$table->unique("name");
				});
			}

			if(!$schema->hasTable("permissions")) {
				$schema->create("permissions", function(Blueprint $table) {
					$table->integer("id", true);
					$table->string("name", 100);
					$table->string("name_display")->default("");
					$table->text("description")->nullable();
					$table->string("group_code", 100);
					$table->dateTime("created_at")->useCurrent();
					$table->dateTime("updated_at")->useCurrent()->useCurrentOnUpdate();
					$table->unique("name");
					$table->index("group_code");
				});
			}

			if(!$schema->hasTable("roles_permissions")) {
				$schema->create("roles_permissions", function(Blueprint $table) {
					$table->integer("role_id");
					$table->integer("permission_id");
					$table->dateTime("created_at")->useCurrent();
					$table->primary(["role_id", "permission_id"]);
				});
			}

			if(!$schema->hasTable("models_roles")) {
				$schema->create("models_roles", function(Blueprint $table) {
					$table->integer("role_id");
					$table->integer("model_id");
					$table->string("model_type");
					$table->dateTime("created_at")->useCurrent();
					$table->primary(["role_id", "model_id", "model_type"]);
				});
			}
		}

		public function setup(array $options = []) {
			$this->copyResources("RolesAndPermissions", [
				"only" => [
					"config"
				]
			]);
		}

		/**
		 * Registers the permissions declared by the modules with permissions() and creates the Admin role.
		 * A declaration is ["name" => ..., "name_display" => ..., "description" => ..., "group_code" => ...], only "name" is required.
		 * The permissions that already exist are left untouched.
		 *
		 * @param      array|null  $modules  Modules whose permissions are registered, null for all of them
		 *
		 * @throws     \Exception  If a declaration is not valid or a name is declared twice
		 *
		 * @return     \Generator  The lines to print
		 */
		public function afterSetup(?array $modules = null): \Generator {
			if(!$this->hasTables()) {
				yield "warning" => "Permissions and Admin role skipped, their tables are missing: run the setup with RolesAndPermissions included";
				return;
			}
			$modules = $modules ?? \App\System\Project::get()->getModules();
			$declared_by = [];
			foreach($modules as $module_name => $class) {
				$module = new $class();
				if(method_exists($module, "permissions")) {
					$default_group = ucfirst(new \ReflectionClass($module)->getShortName());
					$rows = [];
					foreach($module->permissions() as $permission) {
						$validation = validator($permission, [
							"name" => "required|string|max:100",
							"name_display" => "nullable|string|max:150",
							"description" => "nullable|string",
							"group_code" => "nullable|string|max:100"
						]);
						$name = trim((string)($permission["name"] ?? ""));
						if($validation->fails()) {
							throw new \Exception($module_name . ': invalid permission "' . $name . '", check: ' . implode(", ", array_keys($validation->failed())));
						}
						if(isset($declared_by[$name])) {
							throw new \Exception('Permission "' . $name . '" is declared by both ' . $declared_by[$name] . " and " . $module_name);
						}
						$declared_by[$name] = $module_name;
						$rows[] = [
							"name" => $name,
							"name_display" => $permission["name_display"] ?? $name,
							"description" => $permission["description"] ?? null,
							"group_code" => $permission["group_code"] ?? $default_group
						];
					}
					if(!empty($rows)) {
						$inserted = Permission::insertOrIgnore($rows);
						yield $module_name . " · permissions: " . $inserted . " new, " . (count($rows) - $inserted) . " already present";
					}
				}
			}
			yield from $this->setupAdminRole();
		}

		/**
		 * Whether the tables needed by afterSetup() exist: they can be missing when the setup runs
		 * on some modules only, before RolesAndPermissions has ever been installed.
		 *
		 * @return     bool
		 */
		private function hasTables(): bool {
			$table_names = [
				"roles",
				"permissions",
				"roles_permissions"
			];
			foreach($table_names as $table_name) {
				if(!\App\System\Database::schema()->hasTable($table_name)) {
					return false;
				}
			}
			return true;
		}

		/**
		 * Creates the Admin role if missing and gives it every permission. The role is not assigned to any user.
		 *
		 * @return     \Generator  The lines to print
		 */
		private function setupAdminRole(): \Generator {
			$role = Role::whereRaw("lower(name) = lower(?)", ["Admin"])->first();
			if($role === null) {
				$role = new Role();
				$role->name = "Admin";
				$role->save();
				yield "Admin role · created";
			}

			$attached = $role->permissions()->syncWithoutDetaching(Permission::pluck("id")->toArray())["attached"];
			yield "Admin role · permissions: " . count($attached) . " new";

			/*
			 * The Admin role is not assigned to any user by the setup, do it manually:
			 *
			 * $role->assignTo($user);
			 */
			PermissionsResolver::invalidate();
		}

		public function boot_admin() {
			\App\Modules\Admin\MenuComposer\MenuComposer::push([
				"title" => __("Roles and permissions"),
				"icon" => "bi bi-shield-check",
				"submenu" => [
					[
						"title" => __("Roles"),
						"link" => url("roles_and_permissions.admin.roles"),
						"can" => "roles.manage",
						//"icon" => "bi bi-shield-lock"
					],
					[
						"title" => __("Permissions"),
						"link" => url("roles_and_permissions.admin.permissions"),
						"can" => "permissions.manage",
						//"icon" => "bi bi-key"
					]
				]
			], "roles_and_permissions");
		}

		/**
		 * Whether a name is valid and not already used by another record.
		 *
		 * @param      string      $model_class  Role or Permission class
		 * @param      mixed       $name
		 * @param      int|null    $ignore_id    Record to ignore (the one being edited)
		 *
		 * @return     bool
		 */
		private function isNameAvailable(string $model_class, mixed $name, ?int $ignore_id = null): bool {
			$query = $model_class::whereRaw("lower(name) = lower(?)", [$name]);
			if($ignore_id) {
				$query->where("id", "!=", $ignore_id);
			}
			return $query->count() === 0;
		}

		/**
		 * The name must be unique.
		 * @param      ServerRequest  $request  Submitted request
		 * @param      int|null  $ignore_id  Role being edited
		 * @return     bool
		 */
		private function roleIsValid(ServerRequest $request, ?int $ignore_id = null): bool {
			$validation = validator($request->all(), [
				"role_name" => "required|string|max:100"
			]);
			return $validation->success() && $this->isNameAvailable(Role::class, $request->input("role_name"), $ignore_id);
		}

		/**
		 * The name must be unique.
		 * @param      ServerRequest  $request  Submitted request
		 * @param      int|null  $ignore_id  Permission being edited
		 * @return     bool
		 */
		private function permissionIsValid(ServerRequest $request, ?int $ignore_id = null): bool {
			$validation = validator($request->all(), [
				"permission_name" => "required|string|max:100",
				"permission_name_display" => "required|string|max:255",
				"permission_description" => "nullable|string",
				"permission_group_code" => "required|string|max:100"
			]);
			return $validation->success() && $this->isNameAvailable(Permission::class, $request->input("permission_name"), $ignore_id);
		}

		private function setPermissionValues(ServerRequest $request, Permission $permission): void {
			$permission->name = $request->input("permission_name");
			$permission->name_display = $request->input("permission_name_display");
			$permission->description = $request->input("permission_description") ?: null;
			$permission->group_code = trim($request->input("permission_group_code"));
		}

		private function saveRole(ServerRequest $request, Role $role): bool {
			$role->name = $request->input("role_name");
			return $role->save();
		}

		/**
		 * @return     mixed  Module view "RolesAndPermissions::roles/index"
		 */
		public function admin_roles() {
			return module_view("RolesAndPermissions::roles/index", [
				"roles" => Role::orderBy("name")->get()
			]);
		}

		/**
		 * @param      int|string  $id  Role id
		 * @return     array  "id" and "name"
		 */
		public function admin_role_get($id) {
			$role = Role::findOr404($id);
			return [
				"id" => $role->id,
				"name" => $role->name
			];
		}

		/**
		 * @param      int|string  $id  Role id
		 * @return     mixed  Module view "RolesAndPermissions::roles/form"
		 */
		public function admin_role_form($id) {
			$role = Role::findOr404($id);
			return module_view("RolesAndPermissions::roles/form", [
				"role" => $role,
				"permissions" => Permission::orderBy("group_code")->orderBy("name_display")->get(),
				"assigned" => $role->permissions->pluck("id")->toArray(),
				"other_roles" => Role::where("id", "!=", $role->id)->orderBy("name")->get(),
				"action" => url("roles_and_permissions.admin.roles.permissions.update", ["id" => $role->id])
			]);
		}

		/**
		 * @param      int|string  $id  Role id
		 * @return     array
		 */
		public function admin_role_permission_ids($id) {
			return Role::findOr404($id)->permissions()->pluck("permissions.id")->toArray();
		}

		/**
		 * Replaces the permissions of a role.
		 * @param      ServerRequest  $request  Submitted request
		 * @param      int|string  $id  Role id
		 * @return     \App\System\Http\RedirectResponse
		 */
		public function admin_role_permissions_update(ServerRequest $request, $id) {
			$role = Role::findOr404($id);
			$validation = validator($request->all(), [
				"role_permissions" => "nullable|array",
				"role_permissions.*" => "nullable|integer"
			]);
			if($validation->success()) {
				$role->permissions()->sync(Permission::whereIn("id", $request->input("role_permissions") ?? [])->pluck("id")->toArray());
				PermissionsResolver::invalidate();
			}
			return redirect(url("roles_and_permissions.admin.roles.permissions", ["id" => $role->id]));
		}

		/**
		 * @param      ServerRequest  $request  Submitted request
		 * @return     \App\System\Http\RedirectResponse
		 */
		public function admin_role_store(ServerRequest $request) {
			if(!$this->roleIsValid($request)) {
				return redirect(url("roles_and_permissions.admin.roles"), [
					"with_inputs" => true,
					"messages" => [
						"roles_error" => __("The role name is required and must be unique")
					]
				]);
			}
			$this->saveRole($request, new Role());
			return redirect(url("roles_and_permissions.admin.roles"));
		}

		/**
		 * @param      ServerRequest  $request  Submitted request
		 * @param      int|string  $id  Role id
		 * @return     bool  False if the validation or the save fails
		 */
		public function admin_role_update(ServerRequest $request, $id) {
			$role = Role::findOr404($id);
			if(!$this->roleIsValid($request, $role->id)) {
				return false;
			}
			return $this->saveRole($request, $role);
		}

		/**
		 * Also removes its permissions and assignments.
		 * @param      int|string  $id  Role id
		 * @return     bool|null
		 */
		public function admin_role_delete($id) {
			$role = Role::findOr404($id);
			$role->emptyPermissions();
			\App\System\Database::table("models_roles")->where("role_id", $role->id)->delete();
			PermissionsResolver::invalidate();
			return $role->delete();
		}

		/**
		 * @return     mixed  Module view "RolesAndPermissions::permissions/index"
		 */
		public function admin_permissions() {
			return module_view("RolesAndPermissions::permissions/index", [
				"permissions" => Permission::orderBy("group_code")->orderBy("name_display")->get(),
				"groups" => Permission::distinct()->orderBy("group_code")->pluck("group_code")
			]);
		}

		/**
		 * @param      int|string  $id  Permission id
		 * @return     array
		 */
		public function admin_permission_get($id) {
			$permission = Permission::findOr404($id);
			return [
				"id" => $permission->id,
				"name" => $permission->name,
				"name_display" => $permission->name_display,
				"description" => $permission->description,
				"group_code" => $permission->group_code
			];
		}

		/**
		 * @param      ServerRequest  $request  Submitted request
		 * @return     \App\System\Http\RedirectResponse
		 */
		public function admin_permission_store(ServerRequest $request) {
			if(!$this->permissionIsValid($request)) {
				return redirect(url("roles_and_permissions.admin.permissions"), [
					"with_inputs" => true,
					"messages" => [
						"permissions_error" => __("The permission name is required and must be unique")
					]
				]);
			}
			$permission = new Permission();
			$this->setPermissionValues($request, $permission);
			$permission->save();
			return redirect(url("roles_and_permissions.admin.permissions"));
		}

		/**
		 * @param      ServerRequest  $request  Submitted request
		 * @param      int|string  $id  Permission id
		 * @return     bool  False if the validation or the save fails
		 */
		public function admin_permission_update(ServerRequest $request, $id) {
			$permission = Permission::findOr404($id);
			if(!$this->permissionIsValid($request, $permission->id)) {
				return false;
			}
			$this->setPermissionValues($request, $permission);
			$saved = $permission->save();
			PermissionsResolver::invalidate();
			return $saved;
		}

		/**
		 * Also removes its assignments to the roles.
		 * @param      int|string  $id  Permission id
		 * @return     bool|null
		 */
		public function admin_permission_delete($id) {
			$permission = Permission::findOr404($id);
			\App\System\Database::table("roles_permissions")->where("permission_id", $permission->id)->delete();
			PermissionsResolver::invalidate();
			return $permission->delete();
		}
}