<?php
require_once __DIR__ . '/config.php';

function db(): PDO {
	static $pdo = null;
	if ($pdo) return $pdo;
	
	try {
		$dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
		$pdo = new PDO($dsn, DB_USER, DB_PASS, [
			PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
			PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
		]);
		return $pdo;
	} catch (PDOException $e) {
		error_log('Database connection failed: ' . $e->getMessage());
		throw new Exception('Database connection failed');
	}
}

function db_all(string $sql, array $params = []): array {
	try {
		$stmt = db()->prepare($sql);
		$stmt->execute($params);
		return $stmt->fetchAll();
	} catch (PDOException $e) {
		error_log('Database query failed: ' . $e->getMessage() . ' SQL: ' . $sql);
		throw new Exception('Database query failed: ' . $e->getMessage());
	}
}

function db_one(string $sql, array $params = []): ?array {
	try {
		$stmt = db()->prepare($sql);
		$stmt->execute($params);
		$row = $stmt->fetch();
		return $row ?: null;
	} catch (PDOException $e) {
		error_log('Database query failed: ' . $e->getMessage() . ' SQL: ' . $sql);
		throw new Exception('Database query failed: ' . $e->getMessage());
	}
}

function db_exec(string $sql, array $params = []): int {
	try {
		$stmt = db()->prepare($sql);
		$stmt->execute($params);
		return (int)db()->lastInsertId();
	} catch (PDOException $e) {
		error_log('Database exec failed: ' . $e->getMessage() . ' SQL: ' . $sql);
		throw new Exception('Database exec failed: ' . $e->getMessage());
	}
}
