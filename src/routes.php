<?php
	router()->group("admin/roles-and-permissions", function($g) {
		router()->group("roles", function($g) {
			$g->get("/", "RolesAndPermissions@admin_roles")->name("roles_and_permissions.admin.roles");
			$g->get("/get/{id:[0-9]+}", "RolesAndPermissions@admin_role_get")->name("roles_and_permissions.admin.roles.get");
			$g->post("/new", "RolesAndPermissions@admin_role_store")->name("roles_and_permissions.admin.roles.store");
			$g->patch("/edit/{id:[0-9]+}", "RolesAndPermissions@admin_role_update")->name("roles_and_permissions.admin.roles.update");
			$g->delete("/{id:[0-9]+}", "RolesAndPermissions@admin_role_delete")->name("roles_and_permissions.admin.roles.delete");
			$g->get("/{id:[0-9]+}/permissions", "RolesAndPermissions@admin_role_form")->name("roles_and_permissions.admin.roles.permissions");
			$g->get("/{id:[0-9]+}/permissions/ids", "RolesAndPermissions@admin_role_permission_ids")->name("roles_and_permissions.admin.roles.permissions.ids");
			$g->patch("/{id:[0-9]+}/permissions", "RolesAndPermissions@admin_role_permissions_update")->name("roles_and_permissions.admin.roles.permissions.update");
		})->middleware(\App\Modules\RolesAndPermissions\Middlewares\Can::class, "roles.manage");
		router()->group("permissions", function($g) {
			$g->get("/", "RolesAndPermissions@admin_permissions")->name("roles_and_permissions.admin.permissions");
			$g->get("/get/{id:[0-9]+}", "RolesAndPermissions@admin_permission_get")->name("roles_and_permissions.admin.permissions.get");
			$g->post("/new", "RolesAndPermissions@admin_permission_store")->name("roles_and_permissions.admin.permissions.store");
			$g->patch("/edit/{id:[0-9]+}", "RolesAndPermissions@admin_permission_update")->name("roles_and_permissions.admin.permissions.update");
			$g->delete("/{id:[0-9]+}", "RolesAndPermissions@admin_permission_delete")->name("roles_and_permissions.admin.permissions.delete");
		})->middleware(\App\Modules\RolesAndPermissions\Middlewares\Can::class, "permissions.manage");
	})
	->namespace("\App\Modules\RolesAndPermissions")
	->middleware(\App\Modules\Users\Middlewares\IsLogged::class)
	->middleware(\App\Modules\Admin\Middlewares\AdminMiddleware::class);
