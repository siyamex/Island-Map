<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

echo "<h2>Database Connection Test</h2>";

try {
    $pdo = db();
    echo "✓ Database connection successful<br>";
    
    // Test categories
    echo "<h3>Categories Test</h3>";
    $categories = db_all("SELECT id, slug, name_en, name_dv FROM categories ORDER BY sort_order, id");
    echo "Found " . count($categories) . " categories:<br>";
    foreach ($categories as $cat) {
        echo "- ID: {$cat['id']}, Slug: {$cat['slug']}, Name EN: {$cat['name_en']}, Name DV: {$cat['name_dv']}<br>";
    }
    
    // Test islands
    echo "<h3>Islands Test</h3>";
    $islands = db_all("SELECT id, name_en, atoll FROM islands ORDER BY name_en");
    echo "Found " . count($islands) . " islands:<br>";
    foreach ($islands as $island) {
        echo "- ID: {$island['id']}, Name: {$island['name_en']}, Atoll: {$island['atoll']}<br>";
    }
    
    // Test places
    echo "<h3>Places Test</h3>";
    $places = db_all("SELECT id, name_en, category_id, island_id FROM places");
    echo "Found " . count($places) . " places:<br>";
    foreach ($places as $place) {
        echo "- ID: {$place['id']}, Name: {$place['name_en']}, Category ID: {$place['category_id']}, Island ID: {$place['island_id']}<br>";
    }
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage();
}
?>
