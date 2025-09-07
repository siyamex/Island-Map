<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

$lang = $_GET['lang'] ?? 'en';
if (!in_array($lang, ['en', 'dv'])) $lang = 'en';

$name_col_place = $lang === 'dv' ? 'COALESCE(p.name_dv, p.name_en)' : 'p.name_en';
$name_col_island = $lang === 'dv' ? 'COALESCE(i.name_dv, i.name_en)' : 'i.name_en';
$name_col_cat = $lang === 'dv' ? 'COALESCE(c.name_dv, c.name_en)' : 'c.name_en';

$res = $_GET['resource'] ?? '';
try {
	switch ($res) {
		case 'places':
			$q = trim($_GET['q'] ?? '');
			$category_id = $_GET['category_id'] ?? '';
			$category_ids = $_GET['category_ids'] ?? '';
			$island_id = $_GET['island_id'] ?? '';
			$atoll = trim($_GET['atoll'] ?? '');
			$limit = max(1, min(500, (int)($_GET['limit'] ?? 100)));
			$where = ['1=1'];
			$params = [];
			
			if ($q !== '') {
				$where[] = "($name_col_place LIKE ? OR p.address LIKE ? OR p.phone LIKE ?)";
				$params[] = '%' . $q . '%';
				$params[] = '%' . $q . '%';
				$params[] = '%' . $q . '%';
			}
			
			// Handle single category
			if ($category_id !== '' && is_numeric($category_id)) { 
				$where[] = 'p.category_id = ?'; 
				$params[] = (int)$category_id; 
			}
			
			// Handle multiple categories
			if ($category_ids !== '') {
				$ids = array_filter(array_map('intval', explode(',', $category_ids)));
				if (!empty($ids)) {
					$placeholders = str_repeat('?,', count($ids) - 1) . '?';
					$where[] = "p.category_id IN ($placeholders)";
					$params = array_merge($params, $ids);
				}
			}
			
			if ($island_id !== '' && is_numeric($island_id)) { 
				$where[] = 'p.island_id = ?'; 
				$params[] = (int)$island_id; 
			}
			if ($atoll !== '') { 
				$where[] = 'i.atoll = ?'; 
				$params[] = $atoll; 
			}

			$sql = "
				SELECT p.id, $name_col_place AS name, p.lat, p.lng, p.address, p.phone,
				       $name_col_island AS island_name, $name_col_cat AS category_name
				FROM places p
				JOIN islands i ON i.id = p.island_id
				JOIN categories c ON c.id = p.category_id
				WHERE " . implode(' AND ', $where) . " 
				ORDER BY $name_col_place ASC
				LIMIT " . (int)$limit;
			echo json_encode(db_all($sql, $params));
			break;

		case 'islands':
			$atoll = trim($_GET['atoll'] ?? '');
			$params = [];
			$where = '';
			if ($atoll !== '') {
				$where = 'WHERE atoll = ?';
				$params[] = $atoll;
			}
			$rows = db_all("SELECT id, $name_col_island AS name FROM islands $where ORDER BY name", $params);
			echo json_encode($rows);
			break;

		case 'categories':
			$rows = db_all("SELECT id, slug, $name_col_cat AS name FROM categories ORDER BY sort_order, id");
			echo json_encode($rows);
			break;

		case 'atolls':
			$rows = db_all("SELECT DISTINCT atoll FROM islands WHERE atoll IS NOT NULL AND atoll <> '' ORDER BY atoll");
			echo json_encode(array_map(fn($r) => $r['atoll'], $rows));
			break;

		default:
			http_response_code(400);
			echo json_encode(['error' => 'Unknown resource']);
	}
} catch (Throwable $e) {
	error_log('API Error: ' . $e->getMessage() . ' in ' . $e->getFile() . ' on line ' . $e->getLine());
	http_response_code(500);
	echo json_encode(['error' => 'Server error: ' . $e->getMessage(), 'trace' => $e->getTraceAsString()]);
}
