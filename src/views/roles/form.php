<?php
	\Document::get()->title = __("Role permissions") . ": " . $role->name;
	$this->parent(module_view("Admin::template"));
?>

<?php $this->start_section("admin_content") ?>
	<form method="POST" action="<?=$action?>">
		<?=csrf_input()?>
		<?=method_input("PATCH")?>
		<h3><?=__("Permissions")?> <small class="text-muted">&middot; <?=htmlspecialchars($role->name)?></small></h3>
		<?php if($permissions->isEmpty()): ?>
			<p class="text-muted">
				<?=__("No permissions yet")?>.
				<a href="<?=url("roles_and_permissions.admin.permissions")?>"><?=__("Create the first one")?></a>
			</p>
		<?php endif; ?>
		<?php if($permissions->isNotEmpty()): ?>
			<div class="d-flex flex-wrap align-items-center gap-2 mb-2">
				<button type="button" class="btn btn-primary btn-sm" id="select-all-permissions"><?=__("Select all")?></button>
				<button type="button" class="btn btn-outline-danger btn-sm" id="deselect-all-permissions"><?=__("Deselect all")?></button>
				<button type="button" class="btn btn-outline-secondary btn-sm ms-md-auto" id="import-permissions" <?=$other_roles->isEmpty() ? "disabled" : ""?>><?=__("Import from another role")?></button>
			</div>
		<?php endif; ?>
		<div class="row">
			<?php foreach($permissions->groupBy("group_code") as $group_code => $group_permissions): ?>
				<div class="col-md-4 mb-3">
					<div class="card h-100">
						<div class="card-body">
							<h2 class="h6 text-uppercase text-muted pb-2 border-bottom"><?=htmlspecialchars($group_code)?></h2>
							<?php foreach($group_permissions as $permission): ?>
								<div class="mb-2">
									<?= view("HTMLelements/checkbox", [
										"id" => "permission-" . $permission->id,
										"name" => "role_permissions[]",
										"value" => $permission->id,
										"checked" => in_array($permission->id, $assigned),
										"text" => htmlspecialchars($permission->description ?: $permission->name_display)
									]) ?>
								</div>
							<?php endforeach; ?>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
		<div class="text-end">
			<button type="submit" class="btn btn-primary btn-save btn-main-save-action"><?=__("Save")?></button>
		</div>
	</form>
<?php $this->stop_section() ?>
<?php $this->start_script() ?>
	<script>
		sjs.documentReady(function() {
			var setAll = function(checked) {
				document.querySelectorAll("input[name='role_permissions[]']").forEach(function(checkbox) {
					checkbox.checked = checked;
				});
			}

			var selectAllButton = document.getElementById("select-all-permissions");
			var deselectAllButton = document.getElementById("deselect-all-permissions");
			var importButton = document.getElementById("import-permissions");

			if(selectAllButton) {
				selectAllButton.addEventListener("click", function() {
					setAll(true);
				});
			}
			if(deselectAllButton) {
				deselectAllButton.addEventListener("click", function() {
					setAll(false);
				});
			}

			//import only selects the permissions of the chosen role: nothing is saved until the form is submitted
			if(importButton) {
				importButton.addEventListener("click", function() {
					modal.confirm({
						title: "<?=__("Import permissions from another role")?>",
						text: `<label for="import-permissions-role"><?=__("Role")?></label>
							<?= view("HTMLelements/select", [
								"empty" => false,
								"options" => $other_roles->map(function($other) {
									return [
										"value" => $other->id,
										"text" => htmlspecialchars($other->name)
									];
								}),
								"attributes" => [
									"id" => "import-permissions-role",
									"class" => "form-select"
								]
							]) ?>
							<small class="text-muted"><?=__("The permissions of the chosen role will be selected. Save to apply them.")?></small>`,
						confirm: function() {
							var roleId = document.getElementById("import-permissions-role").value;
							sjs.ajax({
								url: "<?=url('roles_and_permissions.admin.roles.permissions.ids', ["id" => "__REPLACE__"])?>".replace("__REPLACE__", roleId),
								success: function(r) {
									var permissionIds = typeof r === "string" ? JSON.parse(r) : r;
									permissionIds.forEach(function(permissionId) {
										var checkbox = document.getElementById("permission-" + permissionId);
										if(checkbox) {
											checkbox.checked = true;
										}
									});
								},
								error: function() {
									notify.error();
								}
							});
						}
					});
				});
			}
		});
	</script>
<?php $this->stop_script() ?>
