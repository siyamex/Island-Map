<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../i18n.php';

if (isset($_SESSION['admin']) && $_SESSION['admin'] === true) {
	header('Location: dashboard.php'); exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$user = $_POST['username'] ?? '';
	$pass = $_POST['password'] ?? '';
	if ($user === ADMIN_USER && $pass === ADMIN_PASS) {
		$_SESSION['admin'] = true;
		header('Location: dashboard.php'); exit;
	} else {
		$error = 'Invalid credentials';
	}
}
$lang = current_lang();
$dir = is_rtl() ? 'rtl' : 'ltr';
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang) ?>" dir="<?= $dir ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title><?= htmlspecialchars(t('login')) ?></title>
	<script src="https://cdn.tailwindcss.com"></script>
	<link rel="stylesheet" href="<?= htmlspecialchars(BASE_URL) ?>/assets/styles.css">
</head>
<body class="bg-slate-50 min-h-screen flex items-center justify-center">
	<div class="w-full max-w-md">
		<form method="post" class="card">
			<h3 class="m-0 mb-3 text-center"><?= htmlspecialchars(t('login')) ?></h3>
			<?php if ($error): ?><div class="mb-3 p-3 bg-red-50 border border-red-200 rounded text-red-700"><?= htmlspecialchars($error) ?></div><?php endif; ?>
			<div class="mb-3">
				<label for="username" class="block text-sm font-medium text-slate-700 mb-1"><?= htmlspecialchars(t('username')) ?></label>
				<input id="username" name="username" class="input w-full" autocomplete="username" required>
			</div>
			<div class="mb-4">
				<label for="password" class="block text-sm font-medium text-slate-700 mb-1"><?= htmlspecialchars(t('password')) ?></label>
				<input id="password" type="password" name="password" class="input w-full" autocomplete="current-password" required>
			</div>
			<button type="submit" class="btn btn-primary w-full mb-3"><?= htmlspecialchars(t('sign_in')) ?></button>
			<div class="text-center">
				<a class="text-blue-600 hover:underline" href="<?= htmlspecialchars(BASE_URL) ?>/index.php?lang=<?= urlencode($lang) ?>">&larr; <?= htmlspecialchars(t('app_title')) ?></a>
			</div>
		</form>
	</div>
</body>
</html>
</html>
