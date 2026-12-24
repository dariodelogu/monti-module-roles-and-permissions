<?php
	\Document::get()->title = __("Roles");
	$this->parent(module_view("Admin::template"));

	$name_field = fn(string $id_prefix) => view("HTMLelements/input-text", [
		"attributes" => [
			"id" => $id_prefix . "-name",
			"name" => "role_name",
			"maxlength" => 100,
			"required"
		]
	]);
?>

<?php $this->start_section("admin_content") ?>
	<div class="row">
		<div class="col-md-8 order-md-2">
			<?= view("HTMLelements/table", [
				"advanced" => true,
				"columns" => [__("Name"), ""],
				"var_name" => "rolesDT",
				"rows" => $roles->map(function($item) {
					return [
						htmlspecialchars($item->name),
						'
							<a href="#" class="text-primary btn-edit" data-model="' . $item->id . '">' . __("Edit") . '</a>
							<a href="' . url("roles_and_permissions.admin.roles.permissions", ["id" => $item->id]) . '" class="text-primary ml-2">' . __("Permissions") . '</a>
							<a href="#" class="text-danger btn-delete ml-2" data-model="' . $item->id . '">' . __("Delete") . '</a>
						'
					];
				})
			]) ?>
		</div>
		<div class="col-md-4 order-md-1">
			<div class="card mb-3">
				<div class="card-body">
					<?php if(\Session::get_message("roles_error")): ?>
						<div class="text-danger mb-3"><i class="bi bi-exclamation-circle me-2"></i><?=\Session::get_message("roles_error")?></div>
					<?php endif; ?>
					<form action="<?=url("roles_and_permissions.admin.roles.store")?>" method="POST">
						<?=csrf_input()?>
						<div>
							<label for="new-role-name"><?=__("Name")?>*</label>
							<?= $name_field("new-role") ?>
						</div>
						<div class="text-end mt-3">
							<button type="submit" class="btn btn-primary btn-save btn-main-save-action" id="roles-form-send"><?=__("Save")?></button>
						</div>
					</form>
				</div>
			</div>
		</div>
	</div>
<?php $this->stop_section(); ?>
<?php $this->start_script(); ?>
	<script>
		var Role = function() {
			var _this = this;
			this.id = undefined;
			this.save = function(data, cb) {
				var url = "<?=url('roles_and_permissions.admin.roles.update', ["id" => "__REPLACE__"])?>".replace("__REPLACE__", this.id);
				sjs.ajax({
					url: url,
					type: "PATCH",
					data: {
						role_name: data.name
					},
					success: function(r) {
						cb(r);
					}
				});
			}
			this.fetch = function(cb) {
				sjs.ajax({
					url: "<?=url('roles_and_permissions.admin.roles.get', ["id" => "__REPLACE__"])?>".replace("__REPLACE__", this.id),
					success: function(r) {
						r = JSON.parse(r);
						if(!r.name) {
							notify.error();
							return false;
						}
						var m = modal.confirm({
							text: `<div id="edit-form"><label for="edit-role-name"><?=__("Name")?>*</label><?= $name_field("edit-role") ?></div>`,
							confirm: function() {
								_this.save({
									name: document.querySelector("#edit-form [name='role_name']").value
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
			rolesDT.onRender = function() {
				sjs(".btn-edit").clearListeners().bind("click", function(e) {
					e.preventDefault();
					var role = new Role();
					role.id = this.getAttribute("data-model");
					role.fetch(function(r) {
						document.querySelector("#edit-form [name='role_name']").value = r.name;
					});
				});

				sjs(".btn-delete").clearListeners().bind("click", function(e) {
					e.preventDefault();
					var model = this.getAttribute("data-model");
					var row = this.closest("tr");
					modal.confirm({
						confirm: function() {
							sjs.ajax({
								url: "<?=url("roles_and_permissions.admin.roles.delete", ["id" => "__REPLACE__"])?>".replace("__REPLACE__", model),
								type: "delete",
								dataType: "json",
								success: function(r) {
									if(r == 1) {
										notify.success();
										rolesDT.table.rows.remove(row);
										rolesDT.render();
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
			rolesDT.render();
		});
	</script>
<?php $this->stop_script(); ?>
