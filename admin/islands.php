<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../i18n.php';
if (!($_SESSION['admin'] ?? false)) { header('Location: index.php'); exit; }
$lang = current_lang();
$dir = is_rtl() ? 'rtl' : 'ltr';

$error = '';
$success = '';

$action = $_POST['action'] ?? $_GET['action'] ?? '';
if ($action === 'create') {
	try {
		db_exec("INSERT INTO islands (name_en, name_dv, atoll, lat, lng, zoom) VALUES (?,?,?,?,?,?)", [
			$_POST['name_en'] ?? '', 
			$_POST['name_dv'] ?? '', 
			$_POST['atoll'] ?? '', 
			!empty($_POST['lat']) ? $_POST['lat'] : null, 
			!empty($_POST['lng']) ? $_POST['lng'] : null, 
			!empty($_POST['zoom']) ? (int)$_POST['zoom'] : 12
		]);
		$success = 'Island created successfully';
		header('Location: islands.php?success=' . urlencode($success)); exit;
	} catch (Exception $e) {
		$error = 'Failed to create island: ' . $e->getMessage();
	}
}
if ($action === 'update') {
	try {
		db()->prepare("UPDATE islands SET name_en=?, name_dv=?, atoll=?, lat=?, lng=?, zoom=? WHERE id=?")
			->execute([
				$_POST['name_en'], 
				$_POST['name_dv'], 
				$_POST['atoll'], 
				!empty($_POST['lat']) ? $_POST['lat'] : null, 
				!empty($_POST['lng']) ? $_POST['lng'] : null, 
				!empty($_POST['zoom']) ? (int)$_POST['zoom'] : 12, 
				$_POST['id']
			]);
		$success = 'Island updated successfully';
		header('Location: islands.php?success=' . urlencode($success)); exit;
	} catch (Exception $e) {
		$error = 'Failed to update island: ' . $e->getMessage();
	}
}
if ($action === 'delete') {
	try {
		db()->prepare("DELETE FROM islands WHERE id=?")->execute([$_GET['id'] ?? 0]);
		$success = 'Island deleted successfully';
		header('Location: islands.php?success=' . urlencode($success)); exit;
	} catch (Exception $e) {
		$error = 'Failed to delete island: ' . $e->getMessage();
	}
}

if (isset($_GET['success'])) {
	$success = $_GET['success'];
}

// Add filter handling
$filterAtoll = $_GET['filter_atoll'] ?? '';
$filterSearch = $_GET['filter_search'] ?? '';

// Update islands query with filters
$whereConditions = [];
$params = [];

if ($filterAtoll !== '') {
    $whereConditions[] = 'atoll = ?';
    $params[] = $filterAtoll;
}

if ($filterSearch !== '') {
    $whereConditions[] = '(name_en LIKE ? OR name_dv LIKE ?)';
    $params[] = '%' . $filterSearch . '%';
    $params[] = '%' . $filterSearch . '%';
}

$whereClause = '';
if (!empty($whereConditions)) {
    $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
}

$islands = db_all("SELECT * FROM islands $whereClause ORDER BY name_en", $params);
$atolls = db_all("SELECT DISTINCT atoll FROM islands WHERE atoll IS NOT NULL AND atoll <> '' ORDER BY atoll");
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang) ?>" dir="<?= $dir ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title><?= htmlspecialchars(t('islands')) ?></title>
	<script src="https://cdn.tailwindcss.com"></script>
	<link rel="stylesheet" href="<?= htmlspecialchars(BASE_URL) ?>/assets/styles.css">
</head>
<body class="bg-slate-50">
	<div class="container">
		<div class="mb-4"><a href="dashboard.php" class="btn">&larr; <?= htmlspecialchars(t('dashboard')) ?></a></div>
		<h2 class="m-0 mb-4"><?= htmlspecialchars(t('islands')) ?></h2>

		<?php if ($error): ?>
			<div class="mb-4 p-3 bg-red-50 border border-red-200 rounded text-red-700">
				<?= htmlspecialchars($error) ?>
			</div>
		<?php endif; ?>

		<?php if ($success): ?>
			<div class="mb-4 p-3 bg-green-50 border border-green-200 rounded text-green-700">
				<?= htmlspecialchars($success) ?>
			</div>
		<?php endif; ?>

		<!-- Add filters section -->
		<div class="card mb-6">
			<h3 class="m-0 mb-3">Filters</h3>
			<form method="get" class="flex flex-wrap gap-4 items-end">
				<div class="flex-1 min-w-48">
					<label class="block text-sm font-medium text-slate-700 mb-1">Search</label>
					<input name="filter_search" value="<?= htmlspecialchars($filterSearch) ?>" 
						   placeholder="Search by name..." class="input w-full">
				</div>
				<div class="flex-1 min-w-32">
					<label class="block text-sm font-medium text-slate-700 mb-1">Atoll</label>
					<select name="filter_atoll" class="select w-full">
						<option value="">All atolls</option>
						<?php foreach ($atolls as $atoll): ?>
							<option value="<?= htmlspecialchars($atoll['atoll']) ?>" 
								<?= $filterAtoll === $atoll['atoll'] ? 'selected' : '' ?>>
								<?= htmlspecialchars($atoll['atoll']) ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="flex gap-2">
					<button type="submit" class="btn btn-primary">Filter</button>
					<a href="islands.php" class="btn">Clear</a>
				</div>
			</form>
		</div>

		<div class="card">
			<h3 class="m-0 mb-3">List (<?= count($islands) ?> islands)</h3>
			<div class="overflow-x-auto">
				<table class="table w-full">
					<thead>
						<tr>
							<th>ID</th>
							<th><?= htmlspecialchars(t('name_en')) ?></th>
							<th><?= htmlspecialchars(t('name_dv')) ?></th>
							<th><?= htmlspecialchars(t('atoll')) ?></th>
							<th><?= htmlspecialchars(t('latitude')) ?></th>
							<th><?= htmlspecialchars(t('longitude')) ?></th>
							<th>Zoom</th>
							<th></th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($islands as $i): ?>
						<tr>
							<form method="post" class="contents">
								<input type="hidden" name="action" value="update">
								<input type="hidden" name="id" value="<?= (int)$i['id'] ?>">
								<td><?= (int)$i['id'] ?></td>
								<td><input name="name_en" class="input w-full min-w-0" value="<?= htmlspecialchars($i['name_en']) ?>"></td>
								<td><input name="name_dv" class="input w-full min-w-0" value="<?= htmlspecialchars($i['name_dv']) ?>"></td>
								<td><input name="atoll" class="input w-full min-w-0" value="<?= htmlspecialchars($i['atoll']) ?>"></td>
								<td><input name="lat" class="input w-full min-w-0" type="number" step="any" value="<?= htmlspecialchars($i['lat']) ?>"></td>
								<td><input name="lng" class="input w-full min-w-0" type="number" step="any" value="<?= htmlspecialchars($i['lng']) ?>"></td>
								<td><input name="zoom" class="input w-full min-w-0" type="number" min="1" max="19" value="<?= htmlspecialchars($i['zoom']) ?>"></td>
								<td class="whitespace-nowrap">
									<div class="flex gap-1">
										<button class="btn btn-primary text-xs px-2 py-1"><?= htmlspecialchars(t('save')) ?></button>
										<a class="btn btn-danger text-xs px-2 py-1" href="islands.php?action=delete&id=<?= (int)$i['id'] ?>" onclick="return confirm('Delete this island?')"><?= htmlspecialchars(t('delete')) ?></a>
									</div>
								</td>
							</form>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
	</div>
</body>
</html>
