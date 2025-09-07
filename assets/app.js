(function () {
	const $ = (sel) => document.querySelector(sel);
	let resultList, btnShowMore;
	const state = { items: [], shown: 0, pageSize: 10 };

	// Track selected categories
	let selectedCategories = new Set();

	// Wait for DOM to be ready
	document.addEventListener('DOMContentLoaded', function() {
		resultList = $('#resultList');
		btnShowMore = $('#showMore');
		initializeApp();
	});

	const api = (resource, params = {}) => {
		const url = new URL((APP_CONFIG.baseUrl || '') + '/api.php', location.origin);
		url.searchParams.set('resource', resource);
		url.searchParams.set('lang', APP_CONFIG.lang || 'en');
		Object.entries(params).forEach(([k, v]) => {
			if (v !== '' && v != null) url.searchParams.set(k, v);
		});
		console.log('API call:', url.toString());
		return fetch(url).then(r => {
			console.log('API response status:', r.status);
			if (!r.ok) throw new Error(`HTTP ${r.status}: ${r.statusText}`);
			return r.json();
		}).then(data => {
			console.log('API data received:', data);
			return data;
		});
	};

	// Map initialization
	let map, markers;
	
	function initMap() {
		const mapContainer = document.getElementById('map');
		if (!mapContainer) {
			console.error('Map container not found');
			return;
		}
		
		try {
			map = L.map('map').setView([3.2, 73.2], 6);
			L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
				maxZoom: 19, 
				attribution: '&copy; OpenStreetMap contributors'
			}).addTo(map);
			markers = L.layerGroup().addTo(map);
			console.log('Map initialized successfully');
		} catch (error) {
			console.error('Map initialization failed:', error);
		}
	}

	// Updated category icons mapping
	const categoryIcons = {
		'house': `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
			<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
		</svg>`,
		'guesthouse': `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
			<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
		</svg>`,
		'government_office': `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
			<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M12 3l9 7v11a1 1 0 01-1 1H4a1 1 0 01-1-1V10l9-7z"></path>
		</svg>`,
		'restaurant': `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
			<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
		</svg>`,
		'default': `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
			<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
			<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
		</svg>`
	};

	function escapeHtml(s) {
		return ('' + (s ?? '')).replace(/[&<>"'`=\/]/g, t => ({
			'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;',
			"'": '&#39;', '/': '&#x2F;', '`': '&#x60;', '=': '&#x3D;'
		}[t]));
	}

	function renderMarkers(features) {
		if (!markers) return;
		markers.clearLayers();
		if (!features || !features.length) return;
		const bounds = [];
		features.forEach((f, i) => {
			if (!f.lat || !f.lng) return;
			const m = L.marker([f.lat, f.lng]).addTo(markers)
				.bindPopup(`<strong>${escapeHtml(f.name)}</strong><br>${escapeHtml(f.category_name || '')} • ${escapeHtml(f.island_name || '')}${f.address ? '<br>' + escapeHtml(f.address) : ''}${f.phone ? '<br>' + escapeHtml(f.phone) : ''}`);
			f._marker = m;
			bounds.push([f.lat, f.lng]);
		});
		if (bounds.length && map) map.fitBounds(bounds, { padding: [24, 24] });
	}

	function renderList(reset = false) {
		if (!resultList) return;
		
		if (reset) {
			resultList.innerHTML = '';
			state.shown = 0;
		}
		
		// Update result count
		const countEl = document.getElementById('resultCount');
		if (countEl) {
			countEl.textContent = `${state.items.length} place${state.items.length !== 1 ? 's' : ''}`;
		}
		
		const start = state.shown;
		const end = Math.min(state.items.length, state.shown + state.pageSize);
		for (let i = start; i < end; i++) {
			const f = state.items[i];
			const card = document.createElement('div');
			card.className = 'result-card';
			card.innerHTML = `
				<div class="card-header">
					<div class="place-name">${escapeHtml(f.name)}</div>
					<div class="category-badge">${escapeHtml(f.category_name || '')}</div>
				</div>
				<div class="place-location">
					<svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
						<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
						<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
					</svg>
					${escapeHtml(f.island_name || '')}
				</div>
				${f.address ? `<div class="place-details">${escapeHtml(f.address)}</div>` : ''}
				${f.phone ? `<div class="place-details">📞 ${escapeHtml(f.phone)}</div>` : ''}
			`;
			card.addEventListener('click', () => {
				if (map && f.lat && f.lng) {
					map.setView([f.lat, f.lng], 17);
					if (f._marker) f._marker.openPopup();
					// Hide sidebar on mobile after selection
					if (window.innerWidth < 1024) {
						toggleMobileSidebar(false);
					}
				}
			});
			resultList.appendChild(card);
		}
		state.shown = end;
		if (btnShowMore) btnShowMore.classList.toggle('hidden', state.shown >= state.items.length);
	}

	function makeSearchableSelect(selectElement) {
		if (!selectElement) return;
		
		const wrapper = document.createElement('div');
		wrapper.className = 'relative';
		selectElement.parentNode.insertBefore(wrapper, selectElement);
		wrapper.appendChild(selectElement);
		
		const searchInput = document.createElement('input');
		searchInput.type = 'text';
		searchInput.className = 'modern-input w-full';
		searchInput.placeholder = 'Type to search...';
		searchInput.style.display = 'none';
		wrapper.appendChild(searchInput);
		
		const originalOptions = Array.from(selectElement.options);
		
		selectElement.addEventListener('focus', () => {
			if (originalOptions.length > 10) {
				selectElement.style.display = 'none';
				searchInput.style.display = 'block';
				searchInput.focus();
				showFilteredOptions();
			}
		});
		
		searchInput.addEventListener('blur', () => {
			setTimeout(() => {
				searchInput.style.display = 'none';
				selectElement.style.display = 'block';
			}, 200);
		});
		
		searchInput.addEventListener('input', () => {
			showFilteredOptions();
		});
		
		function showFilteredOptions() {
			const searchTerm = searchInput.value.toLowerCase();
			selectElement.innerHTML = '';
			
			originalOptions.forEach(option => {
				if (option.textContent.toLowerCase().includes(searchTerm)) {
					selectElement.appendChild(option.cloneNode(true));
				}
			});
			
			if (selectElement.options.length === 0) {
				const noResults = document.createElement('option');
				noResults.textContent = 'No matches found';
				noResults.disabled = true;
				selectElement.appendChild(noResults);
			}
		}
		
		searchInput.addEventListener('keydown', (e) => {
			if (e.key === 'Enter' || e.key === 'Tab') {
				if (selectElement.options.length > 0 && !selectElement.options[0].disabled) {
					selectElement.value = selectElement.options[0].value;
					selectElement.dispatchEvent(new Event('change'));
				}
				searchInput.blur();
			}
		});
	}

	// Category loading and map initialization
	function loadCategories() {
		console.log('Loading categories...');
		return api('categories').then(rows => {
			console.log('Categories received:', rows);
			const sel = $('#category');
			const categoryRow = $('#categoryRow');
			
			if (sel && Array.isArray(rows)) {
				// Update hidden select for compatibility
				sel.innerHTML = `<option value="">All ${APP_CONFIG.strings.category || 'categories'}</option>` + 
					rows.map(r => `<option value="${r.id}" data-slug="${r.slug || ''}">${escapeHtml(r.name)}</option>`).join('');
				
				// Create category icon row
				if (categoryRow) {
					// Clear loading message
					categoryRow.innerHTML = '';
					
					// Add "All" chip
					const allCategoriesChip = `<button class="category-icon-chip active" data-category-id="" data-slug="all">
						<svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
							<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path>
						</svg>
						<span class="category-label">All</span>
					</button>`;
					
					const categoryChips = rows.map(r => {
						const icon = categoryIcons[r.slug] || categoryIcons.default;
						const categoryName = r.name || 'Unknown';
						return `<button class="category-icon-chip" data-category-id="${r.id}" data-slug="${r.slug || ''}">
							${icon}
							<span class="category-label">${escapeHtml(categoryName)}</span>
						</button>`;
					}).join('');
					
					categoryRow.innerHTML = allCategoriesChip + categoryChips;
					console.log('Category row populated with', rows.length, 'categories');
					
					// Add event listeners to category chips
					categoryRow.querySelectorAll('.category-icon-chip').forEach(chip => {
						chip.addEventListener('click', (e) => {
							e.preventDefault();
							const categoryId = chip.dataset.categoryId;
							
							if (categoryId === '') {
								// "All" selected - clear all selections
								selectedCategories.clear();
								categoryRow.querySelectorAll('.category-icon-chip').forEach(c => c.classList.remove('active'));
								chip.classList.add('active');
							} else {
								// Remove "All" if active
								const allChip = categoryRow.querySelector('[data-category-id=""]');
								if (allChip) allChip.classList.remove('active');
								
								// Toggle this category
								if (selectedCategories.has(categoryId)) {
									selectedCategories.delete(categoryId);
									chip.classList.remove('active');
									
									// If no categories selected, activate "All"
									if (selectedCategories.size === 0 && allChip) {
										allChip.classList.add('active');
									}
								} else {
									selectedCategories.add(categoryId);
									chip.classList.add('active');
								}
							}
							
							// Update hidden select for API compatibility
							if (selectedCategories.size === 0) {
								sel.value = '';
							} else if (selectedCategories.size === 1) {
								sel.value = Array.from(selectedCategories)[0];
							} else {
								// For multiple selections, we'll handle this in loadPlaces
								sel.value = Array.from(selectedCategories).join(',');
							}
							
							loadPlaces();
						});
					});
				}
			} else {
				console.error('Categories data is not an array:', rows);
				throw new Error('Invalid categories data format');
			}
		}).catch(e => {
			console.error('Failed to load categories:', e);
			const categoryRow = $('#categoryRow');
			if (categoryRow) {
				categoryRow.innerHTML = `<div class="text-xs text-red-500 py-2">Failed to load categories: ${e.message}</div>`;
			}
		});
	}

	function loadAtolls() {
		return api('atolls').then(rows => {
			console.log('Atolls received:', rows);
			const sel = $('#atoll');
			if (sel && Array.isArray(rows)) {
				sel.innerHTML = `<option value="">All atolls</option>` + 
					rows.map(a => `<option value="${escapeHtml(a)}">${escapeHtml(a)}</option>`).join('');
				makeSearchableSelect(sel);
			}
		}).catch(e => {
			console.error('Failed to load atolls:', e);
		});
	}
	
	function loadIslands() {
		const atollSel = $('#atoll');
		const atoll = atollSel ? atollSel.value : '';
		return api('islands', { atoll }).then(rows => {
			console.log('Islands received:', rows);
			const sel = $('#island');
			if (sel && Array.isArray(rows)) {
				sel.innerHTML = `<option value="">All ${APP_CONFIG.strings.island || 'islands'}</option>` + 
					rows.map(r => `<option value="${r.id}">${escapeHtml(r.name)}</option>`).join('');
				makeSearchableSelect(sel);
			}
		}).catch(e => {
			console.error('Failed to load islands:', e);
		});
	}
	
	function loadPlaces() {
		const params = {
			q: $('#q') ? $('#q').value.trim() : '',
			island_id: $('#island') ? $('#island').value : '',
			atoll: $('#atoll') ? $('#atoll').value : '',
			limit: 100
		};
		
		// Handle multiple category selection
		if (selectedCategories.size === 1) {
			params.category_id = Array.from(selectedCategories)[0];
		} else if (selectedCategories.size > 1) {
			params.category_ids = Array.from(selectedCategories).join(',');
		}
		
		console.log('Loading places with params:', params);
		return api('places', params).then(rows => {
			console.log('Places received:', rows);
			if (Array.isArray(rows)) {
				state.items = rows;
				renderMarkers(rows);
				renderList(true);
				// Ensure at least 10 items are shown if available
				if (state.shown < Math.min(10, state.items.length)) renderList(false);
			}
		}).catch(e => {
			console.error('Failed to load places:', e);
		});
	}

	function setupEventListeners() {
		const atollSel = $('#atoll');
		const islandSel = $('#island');
		const categorySel = $('#category');
		const qInput = $('#q');
		const resetBtn = $('#reset');
		const locateBtn = $('#locate');
		const langSel = $('#lang');
		const searchBtn = $('#searchBtn');

		if (atollSel) atollSel.addEventListener('change', () => { loadIslands().then(loadPlaces); });
		if (islandSel) islandSel.addEventListener('change', loadPlaces);
		if (categorySel) categorySel.addEventListener('change', loadPlaces);
		if (qInput) {
			qInput.addEventListener('input', debounce(loadPlaces, 250));
			// Also trigger search on Enter key
			qInput.addEventListener('keypress', (e) => {
				if (e.key === 'Enter') {
					loadPlaces();
				}
			});
		}
		if (searchBtn) searchBtn.addEventListener('click', loadPlaces);
		
		if (resetBtn) {
			resetBtn.addEventListener('click', () => {
				if (qInput) qInput.value = '';
				if (atollSel) atollSel.value = '';
				loadIslands().then(() => {
					if (islandSel) islandSel.value = '';
					if (categorySel) categorySel.value = '';
					loadPlaces();
				});
			});
		}
		
		if (locateBtn) {
			locateBtn.addEventListener('click', () => {
				if (!navigator.geolocation || !map) return;
				navigator.geolocation.getCurrentPosition(pos => {
					const { latitude, longitude } = pos.coords;
					map.setView([latitude, longitude], 15);
					L.circleMarker([latitude, longitude], { radius: 8, color: '#3b82f6', fillColor: '#3b82f6', fillOpacity: 0.7 }).addTo(map)
						.bindPopup('You are here').openPopup();
				}, null, { enableHighAccuracy: true, timeout: 10000 });
			});
		}
		
		if (langSel) {
			langSel.addEventListener('change', () => {
				const url = new URL(location.href);
				url.searchParams.set('lang', langSel.value);
				location.href = url.toString();
			});
		}
		
		if (btnShowMore) btnShowMore.addEventListener('click', () => renderList(false));
		
		// Mobile sidebar toggle
		const toggleBtn = document.getElementById('toggleSidebar');
		const sidebar = document.querySelector('aside');
		
		if (toggleBtn && sidebar) {
			toggleBtn.addEventListener('click', () => {
				toggleMobileSidebar();
			});
			
			// Close sidebar when clicking outside on mobile
			document.addEventListener('click', (e) => {
				if (window.innerWidth < 1024 && 
					!sidebar.contains(e.target) && 
					!toggleBtn.contains(e.target) && 
					sidebar.classList.contains('show')) {
					toggleMobileSidebar(false);
				}
			});
		}
		
		// Clear all filters button
		const clearFiltersBtn = $('#clearFilters');
		if (clearFiltersBtn) {
			clearFiltersBtn.addEventListener('click', () => {
				// Clear all form inputs
				if ($('#q')) $('#q').value = '';
				if ($('#atoll')) $('#atoll').value = '';
				if ($('#category')) $('#category').value = '';
				
				// Reset category selections
				selectedCategories.clear();
				const categoryRow = $('#categoryRow');
				if (categoryRow) {
					categoryRow.querySelectorAll('.category-icon-chip').forEach(chip => {
						chip.classList.remove('active');
						if (chip.dataset.categoryId === '') {
							chip.classList.add('active');
						}
					});
				}
				
				// Reload islands and places
				loadIslands().then(() => {
					if ($('#island')) $('#island').value = '';
					loadPlaces();
				});
			});
		}
		
		// Update category quick filters when select changes
		if ($('#category')) {
			$('#category').addEventListener('change', () => {
				const selectedValue = $('#category').value;
				const quickFilters = $('#categoryQuickFilters');
				
				if (quickFilters) {
					quickFilters.querySelectorAll('.category-filter-btn').forEach(btn => {
						if (btn.dataset.categoryId === selectedValue) {
							btn.classList.add('active');
						} else {
							btn.classList.remove('active');
						}
					});
				}
			});
		}
	}

	function toggleMobileSidebar(show = null) {
		const sidebar = document.querySelector('aside');
		if (!sidebar) return;
		
		if (show === null) {
			sidebar.classList.toggle('show');
		} else if (show) {
			sidebar.classList.add('show');
		} else {
			sidebar.classList.remove('show');
		}
	}

	function debounce(fn, ms) { 
		let t; 
		return (...args) => { 
			clearTimeout(t); 
			t = setTimeout(() => fn.apply(null, args), ms); 
		}; 
	}

	function initializeApp() {
		console.log('Initializing app...');
		
		// Initialize map first
		initMap();
		
		// Setup event listeners
		setupEventListeners();
		
		// Load initial data
		Promise.all([
			loadAtolls().catch(() => {}), 
			loadIslands().catch(() => {}), 
			loadCategories().catch(() => {})
		]).then(() => {
			loadPlaces().catch(() => {});
		});
	}

	// Fallback if DOMContentLoaded already fired
	if (document.readyState === 'loading') {
		// Already set up above
	} else {
		resultList = $('#resultList');
		btnShowMore = $('#showMore');
		initializeApp();
	}
})();
