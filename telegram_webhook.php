<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/lib/settings.php';

$secret = get_setting('telegram_webhook_secret', '');
if ($secret && ($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '') !== $secret) {
	http_response_code(403);
	echo 'Forbidden';
	exit;
}

$update = json_decode(file_get_contents('php://input'), true);
if (!$update) { echo 'ok'; exit; }

$botToken = get_setting('telegram_bot_token', '');
if (!$botToken) { echo 'ok'; exit; }

if (!empty($update['message'])) {
	$chatId = $update['message']['chat']['id'];
	$text = trim($update['message']['text'] ?? '');

	if ($text === '/start') {
		sendMsg($chatId, "Welcome! Send a place or island name to search.");
		echo 'ok'; exit;
	}

	if (mb_strlen($text) >= 2) {
		// Simple search in places (top 10)
		$q = '%' . $text . '%';
		$sql = "
			SELECT p.name_en AS name, p.lat, p.lng, i.name_en AS island_name, c.name_en AS category_name, p.address
			FROM places p
			JOIN islands i ON i.id = p.island_id
			JOIN categories c ON c.id = p.category_id
			WHERE p.name_en LIKE :q OR p.name_dv LIKE :q
			ORDER BY p.name_en
			LIMIT 10
		";
		$rows = db_all($sql, [':q' => $q]);
		if (!$rows) {
			sendMsg($chatId, "No results.");
		} else {
			$lines = array_map(function($r) {
				$l = $r['name'] . ' • ' . $r['category_name'] . ' • ' . $r['island_name'];
				if (!empty($r['address'])) $l .= ' • ' . $r['address'];
				return $l;
			}, $rows);
			sendMsg($chatId, implode("\n", $lines));
		}
		echo 'ok'; exit;
	}
}

echo 'ok';

function sendMsg($chatId, $text) {
	$token = get_setting('telegram_bot_token', '');
	$ch = curl_init("https://api.telegram.org/bot{$token}/sendMessage");
	curl_setopt_array($ch, [
		CURLOPT_RETURNTRANSFER => true,
		CURLOPT_POST => true,
		CURLOPT_POSTFIELDS => ['chat_id' => $chatId, 'text' => $text]
	]);
	curl_exec($ch);
}
