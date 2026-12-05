<?php
/** Run only on a disposable WordPress installation: wp eval-file tests/fork-runtime.php */
if (!defined('ABSPATH') || !defined('ASUC_VERSION')) { throw new RuntimeException('Activate the AlphaSys controller first.'); }
function fork_assert($condition, string $message): void {
    if (!$condition) { throw new RuntimeException($message); }
    echo "PASS: $message\n";
}

if (defined('TNUC_VERSION') && tnuc_available()) {
    fork_assert(!has_action('admin_menu', 'asuc_menu') && !has_filter('site_transient_update_plugins', 'asuc_project_updates'), 'AlphaSys yields menus and update hooks during TN crossover');
    fork_assert(has_action('init', 'asuc_suppress_legacy') !== false, 'AlphaSys legacy updater suppression remains active during crossover');
    fork_assert(has_action('admin_menu', 'tnuc_menu') !== false, 'TN remains active during crossover');
    return;
}

wp_set_current_user(1);
$root = dirname(__DIR__);
$techn_repo = getenv('TNUC_TEST_REPO');
if (!$techn_repo || !is_file($techn_repo . '/catalogue.json')) { throw new RuntimeException('Set TNUC_TEST_REPO to a TN controller checkout.'); }
$registry = json_decode((string) file_get_contents($root . '/catalogue-registry.json'), true);
$alpha = json_decode((string) file_get_contents($root . '/catalogue.json'), true);
$techn = json_decode((string) file_get_contents($techn_repo . '/catalogue.json'), true);
$fusion = json_decode((string) file_get_contents($root . '/tests/fixtures/fusion-index-v3.json'), true);
$activity = json_decode((string) file_get_contents($root . '/collection-activity.json'), true);
$validated = asuc_catalog_registry_validate($registry);
fork_assert(!is_wp_error($validated) && count($validated['catalogs']) === 8, 'independent AlphaSys registry has eight valid collection releases');
fork_assert($validated['catalogs']['alphasys-27']['status'] === 'current' && $validated['catalogs']['alphasys-26']['status'] === 'supported', 'AlphaSys 27 is current and AlphaSys 26 remains supported');
foreach (['as-ms-reporting', 'as-transcript-themes', 'as-shopify-catalog-link', 'as-qs-relay', 'fsanz-undeclared-allergen-json'] as $removed_id) {
    fork_assert(isset($validated['catalogs']['alphasys-26']['plugins'][$removed_id]) && !isset($validated['catalogs']['alphasys-27']['plugins'][$removed_id]), 'AlphaSys 27 omits ' . $removed_id . ' while AlphaSys 26 retains it');
}
fork_assert($validated['catalogs']['techn-27']['name'] === 'Partner' && $validated['catalogs']['techn-26']['name'] === 'Partner' && $validated['catalogs']['techn-25']['name'] === 'Partner', 'Techn editions share the Partner collection name in the AlphaSys registry');
fork_assert($validated['catalogs']['alphasys-26']['name'] === 'AlphaSys' && $validated['catalogs']['fusion-27']['name'] === 'Fusion', 'AlphaSys and Fusion collection names stay unchanged');
$premium_ids = ['admin-columns-pro', 'advanced-custom-fields-pro', 'font-awesome', 'gravityforms', 'independent-analytics-pro', 'relevanssi-premium', 'wp-all-import'];
$addon_ids = ['gravityformsadvancedpostcreation', 'gravityformssalesforce', 'gravityformsstripe', 'gravityformssurvey', 'gravityformswebhooks'];
fork_assert(array_keys($validated['catalogs']['premium-27']['plugins']) === $premium_ids && array_keys($validated['catalogs']['gf-addon-27']['plugins']) === $addon_ids, 'Premium and GF Addon contain the requested mirror plugins');
$mirror_ids = [];
foreach (['fusion-27', 'premium-27', 'gf-addon-27'] as $catalog_id) { foreach ($validated['catalogs'][$catalog_id]['plugins'] as $entry) { $mirror_ids[] = $entry['id']; } }
fork_assert(count($mirror_ids) === 30 && count(array_unique($mirror_ids)) === 30, 'all mirror plugins belong to exactly one release 27 collection');
foreach (['all-in-one-seo-pack', 'index-wp-mysql-for-speed', 'google-site-kit', 'wp-optimize', 'duplicate-post'] as $id) { fork_assert(isset($validated['catalogs']['fusion-27']['plugins'][$id]), 'Fusion 27 includes ' . $id); }
fork_assert(isset($validated['catalogs']['alphasys-26']['plugins']['as-update-controller']) && !isset($validated['catalogs']['techn-27']['plugins']['tn-update-controller']), 'AlphaSys is the required controller in its own registry');
fork_assert(!is_wp_error(asuc_hub_validate_tn_feed($techn, $validated['catalogs'])), 'Techn source is verified against AlphaSys-owned collection identities');
$invalid = $registry; $invalid['catalogs'][0]['plugins'][0]['author'] = 'AlphaSys';
fork_assert(is_wp_error(asuc_catalog_registry_validate($invalid)), 'a Techn identity cannot be reassigned to AlphaSys');
$invalid_feed = $techn; $invalid_feed['plugins'][0]['author'] = 'AlphaSys';
fork_assert(is_wp_error(asuc_hub_validate_tn_feed($invalid_feed, $validated['catalogs'])), 'a cross-brand release is rejected');
fork_assert(is_wp_error(asuc_save_catalog_selection(['techn-27'])), 'a site cannot remove the AS controller collection');

$saved = [];
foreach (['catalogue', 'check', 'catalog_registry', 'catalog_selection', 'tn_catalogue', 'fusion_mirror', 'hub_activity', 'hub_other_details', 'hide_native_plugins', 'hub_checked_at', 'hub_check_errors', 'hub_batch'] as $key) { $saved[$key] = asuc_get($key, null); }
$older_registry = $registry; $older_registry['revision'] = 2;
foreach ($older_registry['catalogs'] as &$older_catalog) { if ($older_catalog['collection'] === 'techn') { $older_catalog['name'] = 'Partner ' . $older_catalog['release'] . ' Plugins'; } }
unset($older_catalog);
asuc_put('catalog_registry', $older_registry);
fork_assert(asuc_catalogs()['techn-27']['name'] === 'Partner', 'bundled revision supersedes older saved labels on upgrade');
$calls = [];
$intercept = static function ($pre, $args, $url) use (&$calls, $registry, $alpha, $techn, $fusion, $activity) {
    $base = strtok($url, '?');
    $calls[] = $base;
    $feeds = [ASUC_REGISTRY_URL => $registry, ASUC_CATALOGUE_URL => $alpha, ASUC_TN_FEED_URL => $techn, ASUC_FUSION_FEED_URL => $fusion, ASUC_ACTIVITY_URL => $activity];
    if (!isset($feeds[$base])) { return new WP_Error('test_http', 'Other HTTP blocked in disposable test.'); }
    return ['response' => ['code' => 200], 'headers' => [], 'body' => wp_json_encode($feeds[$base])];
};
add_filter('pre_http_request', $intercept, 10, 3);
try {
    asuc_put('catalog_selection', ['alphasys-26', 'techn-27', 'fusion-26']);
    fork_assert(in_array('fusion-27', asuc_catalog_selection(), true) && !in_array('fusion-26', asuc_catalog_selection(), true), 'saved Fusion 26 selection maps to Fusion 27');
    $selected_names = asuc_selected_collections();
    fork_assert(array_key_first($selected_names) === 'alphasys' && ($selected_names['techn'] ?? '') === 'Partner' && ($selected_names['alphasys'] ?? '') === 'AlphaSys' && ($selected_names['fusion'] ?? '') === 'Fusion', 'AlphaSys is first and other selected collection labels stay intact');
    asuc_put('catalog_selection', ['alphasys-26', 'techn-26']);
    fork_assert((asuc_selected_collections()['techn'] ?? '') === 'Partner', 'collection name stays Partner when release 26 is selected');
    asuc_put('catalog_selection', ['alphasys-26', 'techn-27', 'fusion-27', 'premium-27', 'gf-addon-27']);
    $result = asuc_hub_check();
    fork_assert(!is_wp_error($result) && $result['status'] === 'complete', 'one explicit AlphaSys check refreshes selected collections');
    foreach ([ASUC_REGISTRY_URL, ASUC_CATALOGUE_URL, ASUC_TN_FEED_URL, ASUC_FUSION_FEED_URL, ASUC_ACTIVITY_URL] as $url) {
        fork_assert(count(array_filter($calls, static function ($called) use ($url) { return $called === $url; })) === 1, 'one request to ' . $url);
    }
    $items = asuc_hub_items();
    fork_assert(isset($items['alphasys:as-update-controller']) && isset($items['techn:menubot']) && isset($items['fusion:disable-comments']) && isset($items['premium:gravityforms']) && isset($items['premium:font-awesome']) && isset($items['premium:wp-all-import']) && isset($items['fusion:google-site-kit']) && !isset($items['fusion:font-awesome']) && isset($items['gf-addon:gravityformsstripe']) && !isset($items['fusion:gravityforms']), 'all five selected collections render without duplicate mirrors');
    global $submenu;
    unset($submenu['plugins.php']);
    do_action('admin_menu');
    $menu_slugs = array_column($submenu['plugins.php'] ?? [], 2);
    fork_assert(array_slice($menu_slugs, -7) === ['asuc-alphasys', 'asuc-techn', 'asuc-fusion', 'asuc-premium', 'asuc-gf-addon', 'asuc-other', 'asuc'], 'AlphaSys owns its selected collection menus and Collections page');
    $menu_labels = array_column($submenu['plugins.php'] ?? [], 0, 2);
    fork_assert(($menu_labels['asuc-techn'] ?? '') === 'Partner Plugins' && ($menu_labels['asuc-alphasys'] ?? '') === 'AlphaSys Plugins' && ($menu_labels['asuc-fusion'] ?? '') === 'Fusion Plugins' && ($menu_labels['asuc-premium'] ?? '') === 'Premium Plugins' && ($menu_labels['asuc-gf-addon'] ?? '') === 'GF Addon Plugins', 'submenus show each collection name once');
    $native_menu = [['Installed Plugins', 'activate_plugins', 'plugins.php'], ['Add Plugin', 'install_plugins', 'plugin-install.php'], ['Plugin File Editor', 'edit_plugins', 'plugin-editor.php']];
    asuc_put('hide_native_plugins', false);
    $submenu['plugins.php'] = array_merge($native_menu, $submenu['plugins.php']);
    asuc_finalize_plugin_menus();
    $development_slugs = array_column($submenu['plugins.php'], 2);
    fork_assert(!array_diff(['plugins.php', 'plugin-install.php', 'plugin-editor.php'], $development_slugs), 'Dev/Staging keeps all three native Plugins menu links');
    $_GET['page'] = 'asuc-techn'; $_GET['tab'] = 'health';
    ob_start(); asuc_hub_render_admin(); $partner_html = ob_get_clean();
    fork_assert(strpos($partner_html, '<h1 class="screen-reader-text">Partner</h1>') !== false && strpos($partner_html, '<div>Partner · Release 27</div>') !== false && strpos($partner_html, '<h1>Partner</h1>') === false, 'Partner name and release sit below the count without a visible heading');
    asuc_put('catalog_selection', ['alphasys-26', 'techn-27', 'techn-26', 'fusion-27', 'premium-27', 'gf-addon-27']);
    ob_start(); asuc_hub_render_admin(); $multi_release_html = ob_get_clean();
    fork_assert(strpos($multi_release_html, '<div>Partner · Releases 27, 26</div>') !== false, 'banner lists multiple selected releases on one line');
    asuc_put('catalog_selection', ['alphasys-26', 'techn-27', 'fusion-27', 'premium-27', 'gf-addon-27']);
    fork_assert(!isset($items['techn:tn-update-controller']), 'TN controller is not duplicated in the AlphaSys-led collection');
    fork_assert(is_wp_error(asuc_hub_start_batch(['techn:tn-update-controller'], 'install')), 'TN controller cannot be installed through an absent AS collection identity');
    if (empty($items['alphasys:as-qs-gf-relay']['match'])) {
        $batch = asuc_hub_start_batch(['alphasys:as-qs-gf-relay'], 'install');
        fork_assert(!is_wp_error($batch) && $batch['items'][0]['id'] === 'alphasys:as-qs-gf-relay', 'AlphaSys package can enter the guarded install batch');
    }
    $before = count($calls);
    $_GET['page'] = 'asuc-alphasys';
    ob_start(); asuc_hub_render_admin(); $html = ob_get_clean();
    fork_assert(strpos($html, 'Collection Health') !== false && strpos($html, 'Collection activity') !== false && count($calls) === $before, 'default health page renders without HTTP requests');
    fork_assert(strpos($html, '<div>AlphaSys · Release 26</div>') !== false && strpos($html, '<h1>AlphaSys</h1>') === false, 'AlphaSys name and release appear below the banner count');
    $_GET['tab'] = 'catalog';
    ob_start(); asuc_hub_render_admin(); $catalog_html = ob_get_clean();
    fork_assert(strpos($catalog_html, 'name="visibility_mode"') === false, 'collection Plugins tab has no duplicate visibility setting');
    fork_assert(strpos($catalog_html, '>Plugins</a>') !== false && strpos($catalog_html, '>Catalog</a>') === false, 'collection tab is labelled Plugins');
    fork_assert(strpos($catalog_html, '>Collection Health</a>') !== false && strpos($catalog_html, '>Health check</a>') === false, 'first collection tab is labelled Collection Health');
    foreach (['asuc-alphasys', 'asuc-techn', 'asuc-fusion', 'asuc-premium', 'asuc-gf-addon', 'asuc-other'] as $page) {
        $_GET['page'] = $page; $_GET['tab'] = 'installed';
        ob_start(); asuc_hub_render_admin(); $updates_html = ob_get_clean();
        fork_assert(strpos($updates_html, 'href="' . esc_url(self_admin_url('plugins.php')) . '">Installed Plugins</a>') !== false && strpos($updates_html, 'href="' . esc_url(self_admin_url('plugin-install.php')) . '">Add Plugins</a>') !== false, $page . ' updates tab links to native WordPress plugin pages');
    }
    ob_start(); asuc_hub_render_registry(); $collections_html = ob_get_clean();
    $alpha_row = strpos($collections_html, 'id="asuc-catalog-alphasys-26"');
    $partner_row = strpos($collections_html, 'id="asuc-catalog-techn-27"');
    fork_assert($alpha_row !== false && $partner_row !== false && $alpha_row < $partner_row, 'AlphaSys appears above Partner in Collections');
    fork_assert(strpos($collections_html, '<legend>Controller Mode</legend>') !== false && strpos($collections_html, 'name="visibility_mode" value="development"') !== false && strpos($collections_html, 'name="visibility_mode" value="production"') !== false && strpos($collections_html, 'Saved mode:') === false, 'Controller Mode shows the two-way selector below the Collections table');
    $save_button = strpos($collections_html, 'Save collections');
    $check_form = strpos($collections_html, 'name="action" value="asuc_check_all"');
    fork_assert($save_button !== false && $check_form !== false && $save_button < $check_form && strpos($collections_html, 'class="asuc-collection-actions"') !== false && strpos($collections_html, 'form="asuc-catalog-selection-form"') !== false && has_action('admin_post_asuc_check_all', 'asuc_hub_check_all_form') !== false, 'Save collections and Check for updates are adjacent separate actions');
    fork_assert(strpos($collections_html, 'Checks all saved selected collections.') === false && strpos($collections_html, 'Other Plugins is always available') === false && strpos($collections_html, 'In Production, hosted plugins managed by selected collections') === false, 'Collections omits the requested redundant explanations');
    fork_assert(substr_count($collections_html, '<strong>Partner</strong>') === 3 && strpos($collections_html, '</td><td>27</td>') !== false && strpos($collections_html, '</td><td>26</td>') !== false && strpos($collections_html, '</td><td>25</td>') !== false, 'Partner appears for all three releases with separate release numbers');
    $_GET['tab'] = 'health';
    $real_activity = asuc_get('hub_activity');
    $local = (new DateTimeImmutable('@' . time()))->setTimezone(wp_timezone());
    $days_back = ((int) $local->format('w') - (int) get_option('start_of_week', 1) + 7) % 7;
    $week_start = $local->setTime(0, 0)->modify('-' . $days_back . ' days');
    $events = [];
    for ($i = 1; $i <= 12; $i++) { $events[] = ['tag' => 'week-' . $i, 'time' => $week_start->modify('-' . $i . ' weeks')->modify('+1 day')->getTimestamp()]; }
    $events[] = ['tag' => 'this-week-1', 'time' => $week_start->getTimestamp() + 1];
    $events[] = ['tag' => 'this-week-2', 'time' => $week_start->getTimestamp() + 2];
    asuc_put('hub_activity', ['published_at' => time(), 'repositories' => ['cchatterton/as-update-controller' => $events]]);
    ob_start(); asuc_hub_render_health(['id' => 'alphasys'], [['entry' => ['source' => 'github', 'owner' => 'cchatterton', 'repo' => 'as-update-controller']]]); $health_html = ob_get_clean();
    fork_assert(strpos($health_html, '12 releases') !== false && strpos($health_html, '1.0 releases') !== false && strpos($health_html, 'This week so far') !== false && strpos($health_html, '2 releases') !== false, 'health tiles align with twelve completed chart weeks and the current partial week');
    fork_assert(strpos($health_html, 'No reliable next-release window') === false && strpos($health_html, 'Estimates describe past release timing') === false, 'health view omits unsupported forecast copy');
    asuc_put('hub_activity', $real_activity);
    $other_date = gmdate('Y-m-d H:i:s', time() - 2 * DAY_IN_SECONDS - HOUR_IN_SECONDS) . ' UTC';
    asuc_put('hub_other_details', ['other-fixture/plugin.php' => ['last_updated' => $other_date]]);
    ob_start(); asuc_hub_render_health(['id' => 'other'], [['catalog' => 'other', 'entry' => ['name' => 'Other Fixture'], 'match' => ['file' => 'other-fixture/plugin.php']]]); $other_html = ob_get_clean();
    fork_assert(strpos($other_html, 'Days since last update') !== false && strpos($other_html, '>2 days</td>') !== false && strpos($other_html, $other_date) === false, 'Other table shows elapsed days rather than a date');
    fork_assert(asuc_hub_card_name(['catalog' => 'techn', 'entry' => ['name' => 'TN Authenticator']]) === 'Authenticator', 'collection cards show feature names without internal prefixes');
    $fixture_dir = WP_PLUGIN_DIR . '/menubot'; $fixture_file = $fixture_dir . '/menubot.php';
    $mirror_dir = WP_PLUGIN_DIR . '/disable-comments'; $mirror_file = $mirror_dir . '/disable-comments.php';
    $other_dir = WP_PLUGIN_DIR . '/asuc-test-other'; $other_file = $other_dir . '/asuc-test-other.php';
    if (file_exists($fixture_file)) { throw new RuntimeException('Disposable menubot fixture path is already occupied.'); }
    if (file_exists($mirror_file) || file_exists($other_file)) { throw new RuntimeException('Disposable visibility fixture path is already occupied.'); }
    wp_mkdir_p($fixture_dir);
    wp_mkdir_p($mirror_dir); wp_mkdir_p($other_dir);
    file_put_contents($fixture_file, "<?php\n/*\nPlugin Name: Menubot\nVersion: 1.0.0\nAuthor: Techn\nUpdate URI: https://github.com/cchatterton/menubot\n*/\n");
    file_put_contents($mirror_file, "<?php\n/*\nPlugin Name: Disable Comments\nVersion: 1.0.0\n*/\n");
    file_put_contents($other_file, "<?php\n/*\nPlugin Name: Other Test Plugin\nVersion: 1.0.0\n*/\n");
    wp_clean_plugins_cache(true);
    set_current_screen('plugins');
    asuc_put('hide_native_plugins', true);
    $submenu['plugins.php'] = array_merge($native_menu, $submenu['plugins.php']);
    asuc_finalize_plugin_menus();
    $production_slugs = array_column($submenu['plugins.php'], 2);
    fork_assert(!array_intersect(['plugins.php', 'plugin-install.php', 'plugin-editor.php'], $production_slugs) && in_array('asuc-alphasys', $production_slugs, true) && in_array('asuc', $production_slugs, true), 'Production hides native Plugins menu links and keeps collection navigation');
    ob_start(); asuc_hub_render_registry(); $production_html = ob_get_clean();
    fork_assert(strpos($production_html, 'name="visibility_mode" value="production" checked') !== false && strpos($production_html, 'Saved mode:') === false, 'Production is selected without a redundant saved-mode label');
    $hidden = asuc_native_hidden_files();
    fork_assert(isset($hidden['menubot/menubot.php']), 'trusted hosted collection plugin is hidden from native lists');
    fork_assert(!isset($hidden['disable-comments/disable-comments.php']) && !isset($hidden['asuc-test-other/asuc-test-other.php']), 'mirrored and Other plugins stay visible in Production');
    fork_assert(!isset($hidden[plugin_basename(ASUC_FILE)]), 'controller remains visible in native WordPress lists');
    $listed = apply_filters('all_plugins', get_plugins());
    fork_assert(!isset($listed['menubot/menubot.php']) && isset($listed['disable-comments/disable-comments.php'], $listed['asuc-test-other/asuc-test-other.php'], $listed[plugin_basename(ASUC_FILE)]), 'native installed list and counts exclude only hosted plugins');
    $notice = (object) ['response' => array_fill_keys(['menubot/menubot.php', 'disable-comments/disable-comments.php', 'asuc-test-other/asuc-test-other.php'], (object) ['new_version' => '9.9.9'])];
    $visible = asuc_hide_native_update_notices($notice);
    fork_assert(!isset($visible->response['menubot/menubot.php']) && isset($visible->response['disable-comments/disable-comments.php'], $visible->response['asuc-test-other/asuc-test-other.php']) && count($notice->response) === 3, 'native update counts hide only hosted plugins without mutating stored notices');
    $_GET['page'] = 'asuc-techn'; $_GET['tab'] = 'health';
    ob_start(); asuc_hub_render_admin(); $techn_html = ob_get_clean();
    fork_assert(strpos($techn_html, 'asuc-update-badge') !== false && strpos($techn_html, '1</span>') !== false, 'Updates available tab shows a count badge when a collection update exists');
    fork_assert(strpos(asuc_menu_label('Partner Plugins', 2), 'update-plugins count-2') !== false && strpos(asuc_menu_label('Partner Plugins', 2), '2 updates available') !== false, 'submenu badge renders a numbered red update count');
    $before_menu = count($calls);
    unset($submenu['plugins.php']);
    do_action('admin_menu');
    $updated_menu_labels = array_column($submenu['plugins.php'] ?? [], 0, 2);
    fork_assert(strpos($updated_menu_labels['asuc-techn'] ?? '', 'update-plugins count-1') !== false && strpos($updated_menu_labels['asuc-alphasys'] ?? '', 'asuc-menu-badge') === false, 'only the collection with an available update has a submenu badge');
    $view = asuc_hub_dispatch('view', ['screen' => 'asuc-techn', 'tab' => 'health']);
    fork_assert(($view['menu_counts']['techn'] ?? 0) === 1 && count($calls) === $before_menu, 'menu counts refresh with the page without new HTTP requests');
} finally {
    remove_filter('pre_http_request', $intercept, 10);
    if (isset($fixture_file) && is_file($fixture_file)) { unlink($fixture_file); rmdir($fixture_dir); wp_clean_plugins_cache(true); }
    if (isset($mirror_file) && is_file($mirror_file)) { unlink($mirror_file); rmdir($mirror_dir); wp_clean_plugins_cache(true); }
    if (isset($other_file) && is_file($other_file)) { unlink($other_file); rmdir($other_dir); wp_clean_plugins_cache(true); }
    foreach ($saved as $key => $value) { if ($value === null) { delete_site_option('asuc_' . $key); } else { asuc_put($key, $value); } }
    unset($_GET['page']);
}
