<?php
session_start();
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/i18n.php';
$lang = current_lang();
$dir = is_rtl() ? 'rtl' : 'ltr';
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang) ?>" dir="<?= $dir ?>">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width,initial-scale=1">
	<title><?= htmlspecialchars(t('app_title')) ?></title>
	<script src="https://cdn.tailwindcss.com"></script>
	<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="<?= htmlspecialchars(BASE_URL) ?>/assets/styles.css">
</head>
<body class="bg-slate-50 font-inter">
	<div id="app" class="h-screen flex flex-col lg:flex-row">
		<!-- Sidebar -->
		<aside class="w-full lg:w-80 bg-white border-r border-slate-200 flex flex-col shadow-lg lg:shadow-none">
			<!-- Header -->
			<header class="p-4 border-b border-slate-200 bg-gradient-to-r from-blue-50 to-indigo-50">
				<h1 class="text-xl font-semibold text-slate-800 mb-1"><?= htmlspecialchars(t('app_title')) ?></h1>
				<p class="text-sm text-slate-600">Search places across Maldivian islands</p>
			</header>

			<!-- Filters -->
			<div class="p-4 space-y-4 flex-1 overflow-y-auto">
				<div class="space-y-4">
					<!-- Atoll and Island in same row -->
					<div class="grid grid-cols-2 gap-3">
						<div>
							<label class="block text-sm font-semibold text-slate-800 mb-2">Atoll</label>
							<div class="relative">
								<select id="atoll" class="modern-select searchable-select">
									<option value="">All atolls</option>
								</select>
								<div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
									<svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
										<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
									</svg>
								</div>
							</div>
						</div>
						
						<div>
							<label class="block text-sm font-semibold text-indigo-700 mb-2"><?= htmlspecialchars(t('island')) ?></label>
							<div class="relative">
								<select id="island" class="modern-select searchable-select">
									<option value="">All <?= htmlspecialchars(t('island')) ?></option>
								</select>
								<div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
									<svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
										<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
									</svg>
								</div>
							</div>
						</div>
					</div>
					
					<!-- Category with icons in a row -->
					<div>
						<label class="block text-xs font-medium text-emerald-700 mb-2 uppercase tracking-wide">Categories</label>
						<div id="categoryRow" class="flex flex-wrap gap-2 mb-2"></div>
						<!-- Hidden select for compatibility -->
						<select id="category" class="hidden">
							<option value="">All categories</option>
							<!-- Pre-populated fixed categories so chips work even if API fails -->
							<option value="1" data-slug="house">House</option>
							<option value="2" data-slug="guesthouse">Guesthouse</option>
							<option value="3" data-slug="government_office">Government Office</option>
							<option value="4" data-slug="restaurant">Restaurant</option>
						</select>
					</div>
					
					<div>
						<label class="block text-sm font-semibold text-blue-700 mb-2">Search Places</label>
						<div class="flex gap-2">
							<input id="q" type="search" placeholder="<?= htmlspecialchars(t('search_placeholder')) ?>" class="modern-input flex-1 border-blue-200 focus:border-blue-500">
							<button id="searchBtn" class="modern-btn modern-btn-primary px-4">
								<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
									<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
								</svg>
							</button>
						</div>
					</div>
				</div>

				<!-- Results Section -->
				<div class="border-t border-slate-200 pt-4">
					<div class="flex items-center justify-between mb-3">
						<h3 class="text-sm font-semibold text-slate-800">Search Results</h3>
						<div class="flex items-center gap-2">
							<span id="resultCount" class="text-xs font-medium text-slate-600 bg-slate-100 px-2 py-1 rounded-full">0 places</span>
							<button id="clearFilters" class="text-xs text-blue-600 hover:text-blue-700 font-medium">Clear all</button>
						</div>
					</div>
					<div id="results" class="space-y-2 max-h-64 overflow-y-auto">
						<div id="resultList" class="space-y-2"></div>
						<button id="showMore" class="hidden w-full text-xs text-blue-600 hover:text-blue-700 py-2 font-medium">Show more results</button>
					</div>
				</div>
			</div>

			<!-- Footer -->
			<footer class="p-4 border-t border-slate-200 bg-slate-50">
				<div class="flex items-center justify-between mb-2">
					<select id="lang" class="text-xs border border-slate-300 rounded px-2 py-1">
						<option value="en" <?= $lang==='en'?'selected':'' ?>>English</option>
						<option value="dv" <?= $lang==='dv'?'selected':'' ?>>ދިވެހި</option>
					</select>
					<a href="<?= htmlspecialchars(BASE_URL) ?>/admin/" class="text-xs text-slate-500 hover:text-slate-700">Admin</a>
				</div>
				<p class="text-xs text-slate-500">OpenStreetMap • Leaflet.js</p>
			</footer>
		</aside>

		<!-- Map Container -->
		<main class="flex-1 relative">
			<div id="map" class="absolute inset-0"></div>
			
			<!-- Map Corner Controls -->
			<div class="absolute top-4 right-4 z-10 flex flex-col gap-2">
				<button id="locate" class="map-control-btn">
					<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
						<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
						<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
					</svg>
				</button>
				<button id="reset" class="map-control-btn">
					<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
						<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
					</svg>
				</button>
			</div>
			
			<!-- Mobile Toggle Button -->
			<button id="toggleSidebar" class="lg:hidden absolute top-4 left-4 z-10 bg-white rounded-lg shadow-lg p-2 border border-slate-200">
				<svg class="w-5 h-5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
					<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
				</svg>
			</button>
		</main>
	</div>

	<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
	<script>
		window.APP_CONFIG = {
			baseUrl: "<?= rtrim(BASE_URL, '/') ?>",
			lang: "<?= htmlspecialchars($lang) ?>",
			strings: {
				category: "<?= addslashes(t('category')) ?>",
				island: "<?= addslashes(t('island')) ?>",
			}
		};
	</script>
	<script src="<?= htmlspecialchars(BASE_URL) ?>/assets/app.js"></script>
	<!-- Category chips (multi-select) bootstrap: small heading + row of icons -->
	<script>
		(function () {
			const $ = (s) => document.querySelector(s);

			// Fixed category slugs and inline SVG icons (small)
			const FIXED_CATS = [
				{ slug: 'house', label: 'House', svg: '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2 7-7 7 7 2 2v8a2 2 0 01-2 2h-3v-5a2 2 0 00-2-2h-4a2 2 0 00-2 2v5H5a2 2 0 01-2-2v-8z"/></svg>' },
				{ slug: 'government_office', label: 'Office', svg: '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3l9 7v10a1 1 0 01-1 1h-5v-4a2 2 0 00-2-2H11a2 2 0 00-2 2v4H4a1 1 0 01-1-1V10l9-7z"/></svg>' },
				{ slug: 'guesthouse', label: 'Guesthouse', svg: '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h8m-6 4h6M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2h-3.5l-1-2h-5l-1 2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>' },
				{ slug: 'restaurant', label: 'Restaurant', svg: '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 3h3v8a2 2 0 01-2 2H4V3zm6 0h3v5a2 2 0 002 2v11h-5V3zM19 7h1v14h-4V7a2 2 0 002-2z"/></svg>' }
			];

			const selected = new Set(); // holds selected category IDs
			const row = $('#categoryRow');
			const sel = $('#category');

			// Build chips row (small, in one row, multi-select)
			function renderChips() {
				if (!row) return;
				if (row.childElementCount) return; // prevent double init if app.js already rendered

				// Add "All" chip
				const all = document.createElement('button');
				all.type = 'button';
				all.className = 'category-icon-chip active';
				all.dataset.slug = 'all';
				all.innerHTML = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h6v6H4V6zm10 0h6v6h-6V6zM4 16h6v6H4v-6zm10 0h6v6h-6v-6z"/></svg><span class="category-label">All</span>';
				row.appendChild(all);

				FIXED_CATS.forEach(c => {
					const btn = document.createElement('button');
					btn.type = 'button';
					btn.className = 'category-icon-chip';
					btn.dataset.slug = c.slug;
					btn.innerHTML = c.svg + '<span class="category-label">' + c.label + '</span>';
					row.appendChild(btn);
				});

				// Map slug -> id using the hidden select options (which app.js fills with data-slug)
				function slugToId(slug) {
					if (!sel) return null;
					const opt = sel.querySelector('option[data-slug="' + slug + '"]');
					if (opt) return opt.value || null;
					// Fallback to common order if options not yet filled
					switch (slug) {
						case 'house': return '1';
						case 'guesthouse': return '2';
						case 'government_office': return '3';
						case 'restaurant': return '4';
						default: return null;
					}
				}

				function updateHiddenSelectAndNotify() {
					if (!sel) return;
					if (selected.size === 0) {
						sel.value = '';
					} else if (selected.size === 1) {
						sel.value = Array.from(selected)[0];
					} else {
						// comma-separated for multi
						sel.value = Array.from(selected).join(',');
					}
					// Trigger change so external JS reloads
					const evt = new Event('change', { bubbles: true });
					sel.dispatchEvent(evt);
				}

				row.addEventListener('click', (e) => {
					const btn = e.target.closest('.category-icon-chip');
					if (!btn) return;

					const slug = btn.dataset.slug;
					if (!slug) return;

					// Handle "All"
					if (slug === 'all') {
						// Clear all selections
						selected.clear();
						row.querySelectorAll('.category-icon-chip').forEach(b => b.classList.remove('active'));
						btn.classList.add('active');
						updateHiddenSelectAndNotify();
						return;
					}

					// Deselect "All"
					const allBtn = row.querySelector('.category-icon-chip[data-slug="all"]');
					if (allBtn) allBtn.classList.remove('active');

					// Toggle this one
					const id = slugToId(slug);
					if (!id) return;

					if (selected.has(id)) {
						selected.delete(id);
						btn.classList.remove('active');
					} else {
						selected.add(id);
						btn.classList.add('active');
					}

					// If none selected, revert to "All"
					if (selected.size === 0 && allBtn) {
						allBtn.classList.add('active');
					}

					updateHiddenSelectAndNotify();
				});
			}

			// Initialize chips once DOM is ready
			if (document.readyState === 'loading') {
				document.addEventListener('DOMContentLoaded', renderChips);
			} else {
				renderChips();
			}
		})();
	</script>
</body>
</html>
