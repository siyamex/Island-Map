<?php
$translations = [
	'en' => [
		'app_title' => 'Island Places Map',
		'search_placeholder' => 'Search house, guesthouse, office...',
		'category' => 'Category',
		'island' => 'Island',
		'all' => 'All',
		'locate_me' => 'Locate me',
		'reset' => 'Reset',
		'language' => 'Language',
		'dashboard' => 'Dashboard',
		'logout' => 'Logout',
		'login' => 'Login',
		'username' => 'Username',
		'password' => 'Password',
		'sign_in' => 'Sign in',
		'places' => 'Places',
		'islands' => 'Islands',
		'add_new' => 'Add New',
		'name_en' => 'Name (English)',
		'name_dv' => 'Name (Dhivehi)',
		'atoll' => 'Atoll',
		'latitude' => 'Latitude',
		'longitude' => 'Longitude',
		'address' => 'Address',
		'phone' => 'Phone',
		'description' => 'Description',
		'save' => 'Save',
		'edit' => 'Edit',
		'delete' => 'Delete',
		'house' => 'House',
		'guesthouse' => 'Guesthouse', 
		'government_office' => 'Government Office',
		'restaurant' => 'Restaurant',
	],
	'dv' => [
		'app_title' => 'އައިލަންޑް ޕލޭސް މޫޕް',
		'search_placeholder' => 'ހައްގުލު، ގެސްޓްހާއުސް، ގަވަރްމަންޓް އޮފީސް...',
		'category' => 'ކެޓެގަރީ',
		'island' => 'ޖަމާއަތު',
		'all' => 'ހުރިހާ',
		'locate_me' => 'މި ތަނަށް',
		'reset' => 'ރީސެޓް',
		'language' => 'ބަސް',
		'dashboard' => 'ޑޭޝްބޯޑް',
		'logout' => 'ލޮގްއާއިޓް',
		'login' => 'ލޮގްއިން',
		'username' => 'ޔޫޒަނޭމް',
		'password' => 'ޕާސްވޯޑް',
		'sign_in' => 'ލޮގްއިން',
		'places' => 'ޕލޭސްސް',
		'islands' => 'ޖަމާއަތު',
		'add_new' => 'އައު އިންސާފު',
		'name_en' => 'ނަން (English)',
		'name_dv' => 'ނަން (ދިވެހި)',
		'atoll' => 'އަތޮޅު',
		'latitude' => 'ލެޓިޓިއޮޑު',
		'longitude' => 'ލޮންގިޓިއޮޑު',
		'address' => 'ގަވާއިދު',
		'phone' => 'ފޯން',
		'description' => 'ތަފްސީލް',
		'save' => 'ސޭވް',
		'edit' => 'އެޑިޓް',
		'delete' => 'ޑިލީޓް',
		'house' => 'ހައްގު',
		'guesthouse' => 'ގެސްޓްހާއުސް',
		'government_office' => 'ސަރުކާރީ އޮފީސް',
		'restaurant' => 'ރެސްޓޯރެންޓް',
	],
];

function current_lang(): string {
	$lang = $_GET['lang'] ?? $_SESSION['lang'] ?? DEFAULT_LANG;
	if (!in_array($lang, ['en', 'dv'], true)) $lang = DEFAULT_LANG;
	$_SESSION['lang'] = $lang;
	return $lang;
}

function t(string $key): string {
	global $translations;
	$lang = current_lang();
	return $translations[$lang][$key] ?? $key;
}

function is_rtl(): bool {
	return current_lang() === 'dv';
}
