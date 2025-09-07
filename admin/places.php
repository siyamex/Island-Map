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

$filterSearch = $_GET['filter_search'] ?? '';
$filterCategory = $_GET['filter_category'] ?? '';
$filterIsland = $_GET['filter_island'] ?? '';
$filterAtoll = $_GET['filter_atoll'] ?? '';

$cats = db_all("SELECT id, name_en, name_dv FROM categories ORDER BY sort_order, id");
$islands = db_all("SELECT id, name_en, name_dv, atoll FROM islands ORDER BY name_en");
$atolls = db_all("SELECT DISTINCT atoll FROM islands WHERE atoll IS NOT NULL AND atoll <> '' ORDER BY atoll");

$action = $_POST['action'] ?? $_GET['action'] ?? '';
if ($action === 'create') {
	try {
		db_exec("INSERT INTO places (name_en, name_dv, category_id, island_id, lat, lng, address, phone, description) VALUES (?,?,?,?,?,?,?,?,?)", [
			$_POST['name_en'] ?? '', $_POST['name_dv'] ?? '', $_POST['category_id'] ?? null, $_POST['island_id'] ?? null,
			$_POST['lat'] ?? null, $_POST['lng'] ?? null, $_POST['address'] ?? '', $_POST['phone'] ?? '', $_POST['description'] ?? ''
		]);
		$success = 'Place created successfully';
		header('Location: places.php?success=' . urlencode($success)); exit;
	} catch (Exception $e) {
		$error = 'Failed to create place: ' . $e->getMessage();
	}
}
if ($action === 'update') {
	try {
		db()->prepare("UPDATE places SET name_en=?, name_dv=?, category_id=?, island_id=?, lat=?, lng=?, address=?, phone=?, description=? WHERE id=?")->execute([
			$_POST['name_en'], $_POST['name_dv'], $_POST['category_id'], $_POST['island_id'],
			$_POST['lat'], $_POST['lng'], $_POST['address'], $_POST['phone'], $_POST['description'], $_POST['id']
		]);
		$success = 'Place updated successfully';
		header('Location: places.php?success=' . urlencode($success)); exit;
	} catch (Exception $e) {
		$error = 'Failed to update place: ' . $e->getMessage();
	}
}
if ($action === 'delete') {
	try {
		db()->prepare("DELETE FROM places WHERE id=?")->execute([$_GET['id'] ?? 0]);
		$success = 'Place deleted successfully';
		header('Location: places.php?success=' . urlencode($success)); exit;
	} catch (Exception $e) {
		$error = 'Failed to delete place: ' . $e->getMessage();
	}
}

if (isset($_GET['success'])) {
	$success = $_GET['success'];
}

// Update places query with filters
$whereConditions = ['1=1'];
$params = [];

if ($filterSearch !== '') {
    $whereConditions[] = '(p.name_en LIKE ? OR p.name_dv LIKE ? OR p.address LIKE ? OR p.phone LIKE ?)';
    $searchTerm = '%' . $filterSearch . '%';
    $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
}

if ($filterCategory !== '' && is_numeric($filterCategory)) {
    $whereConditions[] = 'p.category_id = ?';
    $params[] = (int)$filterCategory;
}

if ($filterIsland !== '' && is_numeric($filterIsland)) {
    $whereConditions[] = 'p.island_id = ?';
    $params[] = (int)$filterIsland;
}

if ($filterAtoll !== '') {
    $whereConditions[] = 'i.atoll = ?';
    $params[] = $filterAtoll;
}

$whereClause = 'WHERE ' . implode(' AND ', $whereConditions);

$rows = db_all("
	SELECT p.*, i.name_en AS island_en, i.name_dv AS island_dv, i.atoll, 
	       c.name_en AS cat_en, c.name_dv AS cat_dv
	FROM places p
	JOIN islands i ON i.id = p.island_id
	JOIN categories c ON c.id = p.category_id
	$whereClause
	ORDER BY p.name_en
	LIMIT 1000
", $params);
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang) ?>" dir="<?= $dir ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title><?= htmlspecialchars(t('places')) ?></title>
	<script src="https://cdn.tailwindcss.com"></script>
	<link rel="stylesheet" href="<?= htmlspecialchars(BASE_URL) ?>/assets/styles.css">
</head>
<body class="bg-slate-50">
	<div class="container">
		<div class="mb-4"><a href="dashboard.php" class="btn">&larr; <?= htmlspecialchars(t('dashboard')) ?></a></div>
		<h2 class="m-0 mb-4"><?= htmlspecialchars(t('places')) ?></h2>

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

		<!-- Add comprehensive filters section -->
		<div class="card mb-6">
			<h3 class="m-0 mb-3">Filters</h3>
			<form method="get">
				<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
					<div>
						<label class="block text-sm font-medium text-slate-700 mb-1">Search</label>
						<input name="filter_search" value="<?= htmlspecialchars($filterSearch) ?>" 
							   placeholder="Name, address, phone..." class="input w-full">
					</div>
					<div>
						<label class="block text-sm font-medium text-slate-700 mb-1"><?= htmlspecialchars(t('category')) ?></label>
						<select name="filter_category" class="select w-full">
							<option value="">All categories</option>
							<?php foreach ($cats as $c): ?>
								<option value="<?= (int)$c['id'] ?>" 
									<?= $filterCategory == $c['id'] ? 'selected' : '' ?>>
									<?= htmlspecialchars($lang==='dv'?$c['name_dv']?:$c['name_en']:$c['name_en']) ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
					<div>
						<label class="block text-sm font-medium text-slate-700 mb-1">Atoll</label>
						<select name="filter_atoll" class="select w-full" onchange="filterIslandsByAtoll(this.value)">
							<option value="">All atolls</option>
							<?php foreach ($atolls as $atoll): ?>
								<option value="<?= htmlspecialchars($atoll['atoll']) ?>" 
									<?= $filterAtoll === $atoll['atoll'] ? 'selected' : '' ?>>
									<?= htmlspecialchars($atoll['atoll']) ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
					<div>
						<label class="block text-sm font-medium text-slate-700 mb-1"><?= htmlspecialchars(t('island')) ?></label>
						<select name="filter_island" id="islandFilter" class="select w-full">
							<option value="">All islands</option>
							<?php foreach ($islands as $i): ?>
								<option value="<?= (int)$i['id'] ?>" 
									data-atoll="<?= htmlspecialchars($i['atoll']) ?>"
									<?= $filterIsland == $i['id'] ? 'selected' : '' ?>>
									<?= htmlspecialchars($lang==='dv'?$i['name_dv']?:$i['name_en']:$i['name_en']) ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>
				</div>
				<div class="flex gap-2">
					<button type="submit" class="btn btn-primary">Apply Filters</button>
					<a href="places.php" class="btn">Clear All</a>
					<span class="text-sm text-slate-600 self-center ml-4">
						Showing <?= count($rows) ?> places
					</span>
				</div>
			</form>
		</div>

		<div class="card mb-6">
			<h3 class="m-0 mb-3"><?= htmlspecialchars(t('add_new')) ?></h3>
			<form method="post">
				<input type="hidden" name="action" value="create">
				<div class="form-grid">
					<div>
						<label class="block text-sm font-medium text-slate-700 mb-1"><?= htmlspecialchars(t('name_en')) ?></label>
						<input name="name_en" class="input w-full" required>
					</div>
					<div>
						<label class="block text-sm font-medium text-slate-700 mb-1"><?= htmlspecialchars(t('name_dv')) ?></label>
						<input name="name_dv" class="input w-full">
					</div>
					<div>
						<label class="block text-sm font-medium text-slate-700 mb-1"><?= htmlspecialchars(t('category')) ?></label>
						<select name="category_id" class="select w-full" required>
							<option value=""><?= htmlspecialchars(t('category')) ?></option>
							<?php foreach ($cats as $c): ?>
								<option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($lang==='dv'?$c['name_dv']?:$c['name_en']:$c['name_en']) ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div>
						<label class="block text-sm font-medium text-slate-700 mb-1"><?= htmlspecialchars(t('island')) ?></label>
						<select name="island_id" class="select w-full" required>
							<option value=""><?= htmlspecialchars(t('island')) ?></option>
							<?php foreach ($islands as $i): ?>
								<option value="<?= (int)$i['id'] ?>"><?= htmlspecialchars($lang==='dv'?$i['name_dv']?:$i['name_en']:$i['name_en']) ?></option>
							<?php endforeach; ?>
						</select>
					</div>
					<div>
						<label class="block text-sm font-medium text-slate-700 mb-1"><?= htmlspecialchars(t('latitude')) ?></label>
						<input name="lat" class="input w-full" type="number" step="any" required>
					</div>
					<div>
						<label class="block text-sm font-medium text-slate-700 mb-1"><?= htmlspecialchars(t('longitude')) ?></label>
						<input name="lng" class="input w-full" type="number" step="any" required>
					</div>
					<div>
						<label class="block text-sm font-medium text-slate-700 mb-1"><?= htmlspecialchars(t('address')) ?></label>
						<input name="address" class="input w-full">
					</div>
					<div>
						<label class="block text-sm font-medium text-slate-700 mb-1"><?= htmlspecialchars(t('phone')) ?></label>
						<input name="phone" class="input w-full">
					</div>
					<div class="lg:col-span-2">
						<label class="block text-sm font-medium text-slate-700 mb-1"><?= htmlspecialchars(t('description')) ?></label>
						<textarea name="description" class="input w-full" rows="3"></textarea>
					</div>
				</div>
				<div class="mt-4"><button class="btn btn-primary"><?= htmlspecialchars(t('save')) ?></button></div>
			</form>
		</div>

		<div class="card">
			<h3 class="m-0 mb-3">List (<?= count($rows) ?> places)</h3>
			<div class="overflow-x-auto">
				<table class="table w-full text-sm">
					<thead>
						<tr>
							<th>ID</th>
							<th><?= htmlspecialchars(t('name_en')) ?><div class="small"><?= htmlspecialchars(t('name_dv')) ?></div></th>
							<th><?= htmlspecialchars(t('category')) ?></th>
							<th><?= htmlspecialchars(t('island')) ?></th>
							<th><?= htmlspecialchars(t('latitude')) ?></th>
							<th><?= htmlspecialchars(t('longitude')) ?></th>
							<th><?= htmlspecialchars(t('address')) ?></th>
							<th><?= htmlspecialchars(t('phone')) ?></th>
							<th><?= htmlspecialchars(t('description')) ?></th>
							<th></th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($rows as $r): ?>
						<tr>
							<form method="post" class="contents">
								<input type="hidden" name="action" value="update">
								<input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
								<td><?= (int)$r['id'] ?></td>
								<td class="min-w-0">
									<input name="name_en" class="input w-full mb-1 text-xs" value="<?= htmlspecialchars($r['name_en']) ?>">
									<input name="name_dv" class="input w-full text-xs" value="<?= htmlspecialchars($r['name_dv']) ?>">
								</td>
								<td>
									<select name="category_id" class="select w-full text-xs">
										<?php foreach ($cats as $c): ?>
											<option value="<?= (int)$c['id'] ?>" <?= $c['id']==$r['category_id']?'selected':'' ?>>
												<?= htmlspecialchars($lang==='dv'?$c['name_dv']?:$c['name_en']:$c['name_en']) ?>
											</option>
										<?php endforeach; ?>
									</select>
								</td>
								<td>
									<select name="island_id" class="select w-full text-xs">
										<?php foreach ($islands as $i): ?>
											<option value="<?= (int)$i['id'] ?>" <?= $i['id']==$r['island_id']?'selected':'' ?>>
												<?= htmlspecialchars($lang==='dv'?$i['name_dv']?:$i['name_en']:$i['name_en']) ?>
											</option>
										<?php endforeach; ?>
									</select>
								</td>
								<td><input name="lat" class="input w-full text-xs" type="number" step="any" value="<?= htmlspecialchars($r['lat']) ?>"></td>
								<td><input name="lng" class="input w-full text-xs" type="number" step="any" value="<?= htmlspecialchars($r['lng']) ?>"></td>
								<td><input name="address" class="input w-full text-xs" value="<?= htmlspecialchars($r['address']) ?>"></td>
								<td><input name="phone" class="input w-full text-xs" value="<?= htmlspecialchars($r['phone']) ?>"></td>
								<td><textarea name="description" class="input w-full text-xs" rows="2"><?= htmlspecialchars($r['description']) ?></textarea></td>
								<td class="whitespace-nowrap">
									<div class="flex gap-1">
										<button class="btn btn-primary text-xs px-2 py-1"><?= htmlspecialchars(t('save')) ?></button>
										<a class="btn btn-danger text-xs px-2 py-1" href="places.php?action=delete&id=<?= (int)$r['id'] ?>" onclick="return confirm('Delete this place?')"><?= htmlspecialchars(t('delete')) ?></a>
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

	<script>
		function filterIslandsByAtoll(selectedAtoll) {
			const islandSelect = document.getElementById('islandFilter');
			const options = islandSelect.querySelectorAll('option');
			
			options.forEach(option => {
				if (option.value === '') {
					option.style.display = 'block';
					return;
				}
				
				const optionAtoll = option.getAttribute('data-atoll');
				if (selectedAtoll === '' || optionAtoll === selectedAtoll) {
					option.style.display = 'block';
				} else {
					option.style.display = 'none';
				}
			});
			
			// Reset island selection if current selection is not visible
			if (selectedAtoll !== '') {
				const currentSelection = islandSelect.querySelector('option:checked');
				if (currentSelection && currentSelection.getAttribute('data-atoll') !== selectedAtoll) {
					islandSelect.value = '';
				}
			}
		}

		// Initialize island filter on page load
		document.addEventListener('DOMContentLoaded', function() {
			const atollSelect = document.querySelector('select[name="filter_atoll"]');
			if (atollSelect.value) {
				filterIslandsByAtoll(atollSelect.value);
			}
		});
	</script>
</body>
</html>
