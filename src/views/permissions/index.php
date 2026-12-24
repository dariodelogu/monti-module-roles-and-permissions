<?php
	\Document::get()->title = __("Permissions");
	$this->parent(module_view("Admin::template"));
?>

<?php $this->start_section("admin_content") ?>
	<div class="row">
		<div class="col-md-8 order-md-2">
			<?= view("HTMLelements/table", [
				"advanced" => true,
				"columns" => [__("Group code"), __("Display name"), __("Name"), ""],
				"var_name" => "permissionsDT",
				"rows" => $permissions->map(function($item) {
					return [
						htmlspecialchars($item->group_code),
						htmlspecialchars($item->name_display)
							. ($item->description ? '<div class="small text-muted">' . nl2br(htmlspecialchars($item->description)) . '</div>' : ""),
						htmlspecialchars($item->name),
						'
							<a href="#" class="text-primary btn-edit" data-model="' . $item->id . '">' . __("Edit") . '</a>
							<a href="#" class="text-danger btn-delete ml-2" data-model="' . $item->id . '">' . __("Delete") . '</a>
						'
					];
				})
			]) ?>
		</div>
		<div class="col-md-4 order-md-1">
			<div class="card mb-3">
				<div class="card-body">
					<?php if(\Session::get_message("permissions_error")): ?>
						<div class="text-danger mb-3"><i class="bi bi-exclamation-circle me-2"></i><?=\Session::get_message("permissions_error")?></div>
					<?php endif; ?>
					<form action="<?=url("roles_and_permissions.admin.permissions.store")?>" method="POST">
						<?=csrf_input()?>
						<?= module_view("RolesAndPermissions::permissions/form", [ "id_prefix" => "new-permission", "groups" => $groups ]) ?>
						<div class="text-end mt-3">
							<button type="submit" class="btn btn-primary btn-save btn-main-save-action" id="permissions-form-send"><?=__("Save")?></button>
						</div>
					</form>
				</div>
			</div>
		</div>
	</div>
<?php $this->stop_section(); ?>
<?php $this->start_script(); ?>
	<script>
		var Permission = function() {
			var _this = this;
			this.id = undefined;
			this.save = function(data, cb) {
				var url = "<?=url('roles_and_permissions.admin.permissions.update', ["id" => "__REPLACE__"])?>".replace("__REPLACE__", this.id);
				sjs.ajax({
					url: url,
					type: "PATCH",
					//a plain object is sent urlencoded: PHP does not parse multipart bodies of PATCH requests
					data: {
						permission_name: data.name,
						permission_name_display: data.nameDisplay,
						permission_description: data.description,
						permission_group_code: data.groupCode
					},
					success: function(r) {
						cb(r);
					}
				});
			}
			this.fetch = function(cb) {
				sjs.ajax({
					url: "<?=url('roles_and_permissions.admin.permissions.get', ["id" => "__REPLACE__"])?>".replace("__REPLACE__", this.id),
					success: function(r) {
						r = JSON.parse(r);
						if(!r.name) {
							notify.error();
							return false;
						}
						var m = modal.confirm({
							text: `<div id="edit-form"><?= module_view("RolesAndPermissions::permissions/form", [ "id_prefix" => "edit-permission", "groups" => $groups ]) ?></div>`,
							confirm: function() {
								_this.save({
									name: document.querySelector("#edit-form [name='permission_name']").value,
									nameDisplay: document.querySelector("#edit-form [name='permission_name_display']").value,
									description: document.querySelector("#edit-form [name='permission_description']").value,
									groupCode: document.querySelector("#edit-form [name='permission_group_code']").value
								}, function(r) {
									if(r == 1) {
										notify.success();
										location.reload();
									}
									else {
										notify.error();
									}
								});
							}
						});
						cb(r, m);
					}
				});
			}
		}

		sjs.documentReady(function() {
			permissionsDT.onRender = function() {
				sjs(".btn-edit").clearListeners().bind("click", function(e) {
					e.preventDefault();
					var permission = new Permission();
					permission.id = this.getAttribute("data-model");
					permission.fetch(function(r) {
						document.querySelector("#edit-form [name='permission_name']").value = r.name;
						document.querySelector("#edit-form [name='permission_name_display']").value = r.name_display;
						document.querySelector("#edit-form [name='permission_description']").value = r.description || "";
						document.querySelector("#edit-form [name='permission_group_code']").value = r.group_code;
					});
				});

				sjs(".btn-delete").clearListeners().bind("click", function(e) {
					e.preventDefault();
					var model = this.getAttribute("data-model");
					var row = this.closest("tr");
					modal.confirm({
						confirm: function() {
							sjs.ajax({
								url: "<?=url("roles_and_permissions.admin.permissions.delete", ["id" => "__REPLACE__"])?>".replace("__REPLACE__", model),
								type: "delete",
								dataType: "json",
								success: function(r) {
									if(r == 1) {
										notify.success();
										permissionsDT.table.rows.remove(row);
										permissionsDT.render();
									}
									else {
										notify.error();
									}
								},
								error: function() {
									notify.error();
								}
							});
						}
					});
				});
			}
			permissionsDT.render();
		});
	</script>
<?php $this->stop_script(); ?>
