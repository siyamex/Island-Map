<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>API Test</h2>";

try {
	require_once __DIR__ . '/config.php';
	echo "✓ Config loaded<br>";
	
	require_once __DIR__ . '/db.php';
	echo "✓ DB functions loaded<br>";
	
	$pdo = db();
	echo "✓ Database connection successful<br>";
	
	// Test categories query
	$categories = db_all("SELECT id, slug, name_en AS name FROM categories ORDER BY sort_order, id");
	echo "✓ Categories query successful. Found " . count($categories) . " categories:<br>";
	foreach ($categories as $cat) {
		echo "&nbsp;&nbsp;- {$cat['id']}: {$cat['slug']} ({$cat['name']})<br>";
	}
	
	echo "<br><strong>Direct API test:</strong><br>";
	echo "<a href='api.php?resource=categories&lang=en' target='_blank'>Test Categories API</a><br>";
	echo "<a href='api.php?resource=islands&lang=en' target='_blank'>Test Islands API</a><br>";
	echo "<a href='api.php?resource=atolls&lang=en' target='_blank'>Test Atolls API</a><br>";
	
} catch (Exception $e) {
	echo "✗ Error: " . $e->getMessage() . "<br>";
	echo "Stack trace:<br><pre>" . $e->getTraceAsString() . "</pre>";
}
?>
