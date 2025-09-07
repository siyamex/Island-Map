<?php
require_once __DIR__ . '/../db.php';

function get_setting(string $k, ?string $default = null): ?string {
	$row = db_one("SELECT v FROM settings WHERE k = ?", [$k]);
	return $row['v'] ?? $default;
}

function set_setting(string $k, ?string $v): void {
	$stmt = db()->prepare("INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)");
	$stmt->execute([$k, $v]);
}
