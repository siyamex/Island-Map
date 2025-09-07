<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../i18n.php';
if (!($_SESSION['admin'] ?? false)) { header('Location: index.php'); exit; }
$lang = current_lang();
$dir = is_rtl() ? 'rtl' : 'ltr';
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang) ?>" dir="<?= $dir ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title><?= htmlspecialchars(t('dashboard')) ?></title>
	<script src="https://cdn.tailwindcss.com"></script>
	<link rel="stylesheet" href="<?= htmlspecialchars(BASE_URL) ?>/assets/styles.css">
</head>
<body class="bg-slate-50">
	<header class="bg-white border-b border-slate-200 shadow-sm">
		<div class="container flex items-center justify-between py-4">
			<h1 class="text-2xl font-semibold text-slate-800"><?= htmlspecialchars(t('dashboard')) ?></h1>
			<nav class="flex items-center gap-4">
				<a href="<?= htmlspecialchars(BASE_URL) ?>/index.php" class="text-blue-600 hover:underline">View Site</a>
				<a class="btn btn-danger" href="logout.php"><?= htmlspecialchars(t('logout')) ?></a>
			</nav>
		</div>
	</header>
	
	<main class="container py-6">
		<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
			<div class="card hover:shadow-lg transition-shadow">
				<div class="flex items-center mb-3">
					<div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
						<svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
							<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
							<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
						</svg>
					</div>
					<h3 class="text-lg font-semibold text-slate-800"><?= htmlspecialchars(t('places')) ?></h3>
				</div>
				<p class="text-slate-600 mb-4">Manage houses, guesthouses, and government offices across all islands.</p>
				<a class="btn btn-primary w-full" href="places.php">Manage <?= htmlspecialchars(t('places')) ?></a>
			</div>

			<div class="card hover:shadow-lg transition-shadow">
				<div class="flex items-center mb-3">
					<div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center mr-3">
						<svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
							<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
						</svg>
					</div>
					<h3 class="text-lg font-semibold text-slate-800"><?= htmlspecialchars(t('islands')) ?></h3>
				</div>
				<p class="text-slate-600 mb-4">Add and manage islands with their atoll information and coordinates.</p>
				<a class="btn btn-primary w-full" href="islands.php">Manage <?= htmlspecialchars(t('islands')) ?></a>
			</div>

			<div class="card hover:shadow-lg transition-shadow">
				<div class="flex items-center mb-3">
					<div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center mr-3">
						<svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
							<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
						</svg>
					</div>
					<h3 class="text-lg font-semibold text-slate-800">Bulk Upload</h3>
				</div>
				<p class="text-slate-600 mb-4">Import islands and places in bulk using CSV files for faster data entry.</p>
				<a class="btn btn-primary w-full" href="bulk_upload.php">Import Data</a>
			</div>

			<div class="card hover:shadow-lg transition-shadow">
				<div class="flex items-center mb-3">
					<div class="w-10 h-10 bg-indigo-100 rounded-lg flex items-center justify-center mr-3">
						<svg class="w-6 h-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
							<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path>
						</svg>
					</div>
					<h3 class="text-lg font-semibold text-slate-800">Telegram Bot</h3>
				</div>
				<p class="text-slate-600 mb-4">Configure Telegram bot integration for search functionality and notifications.</p>
				<a class="btn btn-primary w-full" href="telegram.php">Configure Bot</a>
			</div>

			<div class="card hover:shadow-lg transition-shadow">
				<div class="flex items-center mb-3">
					<div class="w-10 h-10 bg-yellow-100 rounded-lg flex items-center justify-center mr-3">
						<svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
							<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
						</svg>
					</div>
					<h3 class="text-lg font-semibold text-slate-800">Statistics</h3>
				</div>
				<p class="text-slate-600 mb-4">View system statistics and usage analytics.</p>
				<div class="space-y-2 text-sm">
					<?php
					try {
						$stats = [
							'islands' => db_one("SELECT COUNT(*) as count FROM islands")['count'] ?? 0,
							'places' => db_one("SELECT COUNT(*) as count FROM places")['count'] ?? 0,
							'categories' => db_one("SELECT COUNT(*) as count FROM categories")['count'] ?? 0,
							'atolls' => db_one("SELECT COUNT(DISTINCT atoll) as count FROM islands WHERE atoll IS NOT NULL")['count'] ?? 0
						];
					} catch (Exception $e) {
						$stats = ['islands' => 0, 'places' => 0, 'categories' => 0, 'atolls' => 0];
					}
					?>
					<div class="flex justify-between">
						<span class="text-slate-600">Islands:</span>
						<span class="font-medium"><?= $stats['islands'] ?></span>
					</div>
					<div class="flex justify-between">
						<span class="text-slate-600">Places:</span>
						<span class="font-medium"><?= $stats['places'] ?></span>
					</div>
					<div class="flex justify-between">
						<span class="text-slate-600">Categories:</span>
						<span class="font-medium"><?= $stats['categories'] ?></span>
					</div>
					<div class="flex justify-between">
						<span class="text-slate-600">Atolls:</span>
						<span class="font-medium"><?= $stats['atolls'] ?></span>
					</div>
				</div>
			</div>

			<div class="card hover:shadow-lg transition-shadow">
				<div class="flex items-center mb-3">
					<div class="w-10 h-10 bg-red-100 rounded-lg flex items-center justify-center mr-3">
						<svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
							<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
							<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
						</svg>
					</div>
					<h3 class="text-lg font-semibold text-slate-800">Settings</h3>
				</div>
				<p class="text-slate-600 mb-4">Configure system settings and preferences.</p>
				<div class="space-y-2">
					<a class="btn w-full text-sm" href="categories.php">Manage Categories</a>
					<a class="btn w-full text-sm" href="<?= htmlspecialchars(BASE_URL) ?>/index.php?lang=<?= $lang === 'en' ? 'dv' : 'en' ?>">Switch to <?= $lang === 'en' ? 'ދިވެހި' : 'English' ?></a>
				</div>
			</div>
		</div>
	</main>
</body>
</html>
