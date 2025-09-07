<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../i18n.php';
if (!($_SESSION['admin'] ?? false)) { header('Location: index.php'); exit; }

// Create settings helper functions if not exists
if (!function_exists('get_setting')) {
	function get_setting(string $k, ?string $default = null): ?string {
		try {
			$row = db_one("SELECT v FROM settings WHERE k = ?", [$k]);
			return $row['v'] ?? $default;
		} catch (Exception $e) {
			return $default;
		}
	}
}

if (!function_exists('set_setting')) {
	function set_setting(string $k, ?string $v): void {
		$stmt = db()->prepare("INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)");
		$stmt->execute([$k, $v]);
	}
}

$botToken = get_setting('telegram_bot_token', '');
$defaultChatId = get_setting('telegram_default_chat_id', '');
$secret = get_setting('telegram_webhook_secret', '');
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	if (isset($_POST['save'])) {
		$botToken = trim($_POST['bot_token'] ?? '');
		$defaultChatId = trim($_POST['default_chat_id'] ?? '');
		if ($secret === '') { $secret = bin2hex(random_bytes(16)); set_setting('telegram_webhook_secret', $secret); }
		set_setting('telegram_bot_token', $botToken);
		set_setting('telegram_default_chat_id', $defaultChatId);
		$msg = 'Saved';
	}
	if (isset($_POST['set_webhook'])) {
		$botToken = get_setting('telegram_bot_token', '');
		$secret = get_setting('telegram_webhook_secret', '');
		$base = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
		$webhookUrl = $base . '/../telegram_webhook.php';
		$res = telegramApi('setWebhook', [
			'url' => $webhookUrl,
			'secret_token' => $secret,
			'drop_pending_updates' => true
		], $botToken);
		$msg = $res['ok'] ? 'Webhook set' : ('Failed: ' . ($res['description'] ?? ''));
	}
	if (isset($_POST['send_test'])) {
		$botToken = get_setting('telegram_bot_token', '');
		$defaultChatId = get_setting('telegram_default_chat_id', '');
		$res = telegramApi('sendMessage', [
			'chat_id' => $defaultChatId,
			'text' => "Test message from Maldives Map admin.\nTime: " . date('c')
		], $botToken);
		$msg = $res['ok'] ? 'Test sent' : ('Failed: ' . ($res['description'] ?? ''));
	}
}

function telegramApi(string $method, array $params, string $token) {
	if (!$token) return ['ok' => false, 'description' => 'Missing token'];
	$ch = curl_init("https://api.telegram.org/bot{$token}/{$method}");
	curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $params]);
	$out = curl_exec($ch);
	if ($out === false) return ['ok' => false, 'description' => curl_error($ch)];
	return json_decode($out, true) ?: ['ok' => false, 'description' => 'Invalid response'];
}

$lang = current_lang();
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang) ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title>Telegram Bot Configuration</title>
	<script src="https://cdn.tailwindcss.com"></script>
	<link rel="stylesheet" href="<?= htmlspecialchars(BASE_URL) ?>/assets/styles.css">
</head>
<body class="bg-slate-50">
	<div class="container">
		<div class="mb-4"><a href="dashboard.php" class="btn">&larr; Back to Dashboard</a></div>
		<h2 class="text-2xl font-semibold text-slate-800 mb-6">Telegram Bot Configuration</h2>
		
		<?php if ($msg): ?>
			<div class="mb-4 p-3 bg-blue-50 border border-blue-200 rounded text-blue-700">
				<?= htmlspecialchars($msg) ?>
			</div>
		<?php endif; ?>

		<div class="card">
			<h3 class="text-lg font-semibold mb-4">Bot Settings</h3>
			<form method="post" class="space-y-4">
				<div>
					<label class="block text-sm font-medium text-slate-700 mb-2">Bot Token</label>
					<input name="bot_token" value="<?= htmlspecialchars($botToken) ?>" 
						   placeholder="123456:ABC-DEF1234ghIkl-zyx57W2v1u123ew11" 
						   class="modern-input w-full">
				</div>
				<div>
					<label class="block text-sm font-medium text-slate-700 mb-2">Default Chat ID</label>
					<input name="default_chat_id" value="<?= htmlspecialchars($defaultChatId) ?>" 
						   placeholder="Your Telegram user or group chat ID" 
						   class="modern-input w-full">
				</div>
				<button name="save" value="1" class="btn btn-primary">Save Settings</button>
			</form>
		</div>
	</div>
</body>
</html>
