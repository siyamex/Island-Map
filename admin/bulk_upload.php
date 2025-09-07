<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../i18n.php';
if (!($_SESSION['admin'] ?? false)) { header('Location: index.php'); exit; }

$notice = '';
$error = '';

if (isset($_GET['sample'])) {
	header('Content-Type: text/csv; charset=utf-8');
	header('Content-Disposition: attachment; filename=sample_' . basename($_GET['sample']) . '.csv');
	if ($_GET['sample'] === 'islands') {
		echo "name_en,name_dv,atoll,lat,lng,zoom\nMale,މާލެ,K,4.175278,73.508889,14\n";
	} else {
		echo "name_en,name_dv,category_slug,island_name_en,lat,lng,address,phone,description\nSample House,ސާމްޕަލް ހައްގު,house,Male,4.1755,73.5090,Main St,0000000,Example\n";
	}
	exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['csv']) && is_uploaded_file($_FILES['csv']['tmp_name'])) {
	$type = $_POST['type'] ?? '';
	$path = $_FILES['csv']['tmp_name'];
	$fh = fopen($path, 'r');
	if (!$fh) { $error = 'Unable to open file'; }
	else {
		$headers = fgetcsv($fh);
		if (!$headers) { $error = 'Empty CSV'; }
		else {
			$rows = [];
			while (($row = fgetcsv($fh)) !== false) {
				$rows[] = array_combine($headers, $row);
			}
			try {
				$db = db();
				$db->beginTransaction();
				if ($type === 'islands') {
					$stmt = $db->prepare("INSERT INTO islands (name_en, name_dv, atoll, lat, lng, zoom) VALUES (?,?,?,?,?,?)");
					foreach ($rows as $r) {
						$stmt->execute([
							$r['name_en'] ?? '', $r['name_dv'] ?? null, $r['atoll'] ?? null,
							$r['lat'] !== '' ? $r['lat'] : null, $r['lng'] !== '' ? $r['lng'] : null, $r['zoom'] !== '' ? (int)$r['zoom'] : 12
						]);
					}
					$notice = 'Imported ' . count($rows) . ' islands';
				} elseif ($type === 'places') {
					// Preload lookups
					$cats = db_all("SELECT id, slug FROM categories"); $catBySlug = [];
					foreach ($cats as $c) $catBySlug[$c['slug']] = $c['id'];
					$islands = db_all("SELECT id, name_en FROM islands"); $islandByName = [];
					foreach ($islands as $i) $islandByName[$i['name_en']] = $i['id'];

					$stmt = $db->prepare("INSERT INTO places (name_en, name_dv, category_id, island_id, lat, lng, address, phone, description) VALUES (?,?,?,?,?,?,?,?,?)");
					$ok = 0;
					foreach ($rows as $r) {
						$catId = $catBySlug[$r['category_slug'] ?? ''] ?? null;
						$islandId = $islandByName[$r['island_name_en'] ?? ''] ?? null;
						if (!$catId || !$islandId) continue;
						$stmt->execute([
							$r['name_en'] ?? '', $r['name_dv'] ?? null, $catId, $islandId,
							$r['lat'], $r['lng'], $r['address'] ?? null, $r['phone'] ?? null, $r['description'] ?? null
						]);
						$ok++;
					}
					$notice = "Imported $ok places";
				} else {
					throw new RuntimeException('Unknown type');
				}
				$db->commit();
			} catch (Throwable $e) {
				$db->rollBack();
				$error = 'Import failed';
			}
		}
		fclose($fh);
	}
}

$lang = current_lang();
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang) ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Bulk Upload</title>
	<script src="https://cdn.tailwindcss.com"></script>
	<link rel="stylesheet" href="<?= htmlspecialchars(BASE_URL) ?>/assets/styles.css">
</head>
<body class="bg-slate-50">
	<div class="container">
		<div class="mb-4"><a href="dashboard.php" class="btn">&larr; Back to Dashboard</a></div>
		<h2 class="text-2xl font-semibold text-slate-800 mb-6">Bulk Upload (CSV)</h2>
		
		<?php if ($notice): ?>
			<div class="mb-4 p-3 bg-green-50 border border-green-200 rounded text-green-700">
				<?= htmlspecialchars($notice) ?>
			</div>
		<?php endif; ?>
		
		<?php if ($error): ?>
			<div class="mb-4 p-3 bg-red-50 border border-red-200 rounded text-red-700">
				<?= htmlspecialchars($error) ?>
			</div>
		<?php endif; ?>

		<div class="card mb-6">
			<h3 class="text-lg font-semibold mb-4">Upload CSV File</h3>
			<form method="post" enctype="multipart/form-data" class="space-y-4">
				<div>
					<label class="block text-sm font-medium text-slate-700 mb-2">Data Type</label>
					<select name="type" class="modern-select" required>
						<option value="places">Places</option>
						<option value="islands">Islands</option>
					</select>
				</div>
				<div>
					<label class="block text-sm font-medium text-slate-700 mb-2">CSV File</label>
					<input type="file" name="csv" accept=".csv" class="modern-input" required>
				</div>
				<button type="submit" class="btn btn-primary">Upload</button>
			</form>
		</div>

		<div class="card">
			<h3 class="text-lg font-semibold mb-4">CSV Formats</h3>
			<div class="space-y-3">
				<div>
					<p class="text-sm text-slate-600 mb-2">
						<strong>Islands headers:</strong> name_en,name_dv,atoll,lat,lng,zoom
					</p>
					<a href="?sample=islands" class="text-blue-600 hover:underline text-sm">Download sample islands CSV</a>
				</div>
				<div>
					<p class="text-sm text-slate-600 mb-2">
						<strong>Places headers:</strong> name_en,name_dv,category_slug,island_name_en,lat,lng,address,phone,description
					</p>
					<a href="?sample=places" class="text-blue-600 hover:underline text-sm">Download sample places CSV</a>
				</div>
			</div>
		</div>
	</div>
</body>
</html>
