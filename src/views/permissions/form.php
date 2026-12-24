<?php
	$id_prefix = $id_prefix ?? "permission";
?>
<div>
	<div class="mb-3">
		<label for="<?=$id_prefix?>-name-display"><?=__("Display name")?>*</label>
		<?= view("HTMLelements/input-text", [
			"attributes" => [
				"id" => $id_prefix . "-name-display",
				"name" => "permission_name_display",
				"maxlength" => 150,
				"required"
			]
		]) ?>
	</div>
	<div class="mb-3">
		<label for="<?=$id_prefix?>-name"><?=__("Name")?>*</label>
		<?= view("HTMLelements/input-text", [
			"attributes" => [
				"id" => $id_prefix . "-name",
				"name" => "permission_name",
				"maxlength" => 100,
				"required"
			]
		]) ?>
		<small class="text-muted"><?=__("The name used in the code, e.g. posts.edit")?></small>
	</div>
	<div class="mb-3">
		<label for="<?=$id_prefix?>-group-code"><?=__("Group code")?>*</label>
		<?= view("HTMLelements/input-text", [
			"attributes" => [
				"id" => $id_prefix . "-group-code",
				"name" => "permission_group_code",
				"maxlength" => 100,
				"list" => $id_prefix . "-groups",
				"autocomplete" => "off",
				"required"
			]
		]) ?>
		<datalist id="<?=$id_prefix?>-groups">
			<?php foreach($groups ?? [] as $group): ?>
				<option value="<?=htmlspecialchars($group)?>">
			<?php endforeach; ?>
		</datalist>
		<small class="text-muted"><?=__("Permissions with the same code are grouped together, e.g. posts")?></small>
	</div>
	<div class="mb-3">
		<label for="<?=$id_prefix?>-description"><?=__("Description")?></label>
		<?= view("HTMLelements/textarea", [
			"attributes" => [
				"id" => $id_prefix . "-description",
				"name" => "permission_description",
				"rows" => 3
			]
		]) ?>
	</div>
</div>
