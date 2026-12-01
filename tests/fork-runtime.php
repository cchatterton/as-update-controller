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
$validated = asuc_catalog_registry_validate($registry);
fork_assert(!is_wp_error($validated) && count($validated['catalogs']) === 5, 'independent AlphaSys registry has five valid collections');
fork_assert(isset($validated['catalogs']['alphasys-26']['plugins']['as-update-controller']) && !isset($validated['catalogs']['techn-27']['plugins']['tn-update-controller']), 'AlphaSys is the required controller in its own registry');
fork_assert(!is_wp_error(asuc_hub_validate_tn_feed($techn, $validated['catalogs'])), 'Techn source is verified against AlphaSys-owned collection identities');
$invalid = $registry; $invalid['catalogs'][0]['plugins'][0]['author'] = 'AlphaSys';
fork_assert(is_wp_error(asuc_catalog_registry_validate($invalid)), 'a Techn identity cannot be reassigned to AlphaSys');
$invalid_feed = $techn; $invalid_feed['plugins'][0]['author'] = 'AlphaSys';
fork_assert(is_wp_error(asuc_hub_validate_tn_feed($invalid_feed, $validated['catalogs'])), 'a cross-brand release is rejected');
fork_assert(is_wp_error(asuc_save_catalog_selection(['techn-27'])), 'a site cannot remove the AS controller collection');

$saved = [];
foreach (['catalogue', 'check', 'catalog_registry', 'catalog_selection', 'tn_catalogue', 'fusion_mirror', 'hub_checked_at', 'hub_check_errors', 'hub_batch'] as $key) { $saved[$key] = asuc_get($key, null); }
$calls = [];
$intercept = static function ($pre, $args, $url) use (&$calls, $registry, $alpha, $techn, $fusion) {
    $base = strtok($url, '?');
    $calls[] = $base;
    $feeds = [ASUC_REGISTRY_URL => $registry, ASUC_CATALOGUE_URL => $alpha, ASUC_TN_FEED_URL => $techn, ASUC_FUSION_FEED_URL => $fusion];
    if (!isset($feeds[$base])) { return new WP_Error('test_http', 'Other HTTP blocked in disposable test.'); }
    return ['response' => ['code' => 200], 'headers' => [], 'body' => wp_json_encode($feeds[$base])];
};
add_filter('pre_http_request', $intercept, 10, 3);
try {
    asuc_put('catalog_selection', ['alphasys-26', 'techn-27', 'fusion-26']);
    $result = asuc_hub_check();
    fork_assert(!is_wp_error($result) && $result['status'] === 'complete', 'one explicit AlphaSys check refreshes selected collections');
    foreach ([ASUC_REGISTRY_URL, ASUC_CATALOGUE_URL, ASUC_TN_FEED_URL, ASUC_FUSION_FEED_URL] as $url) {
        fork_assert(count(array_filter($calls, static function ($called) use ($url) { return $called === $url; })) === 1, 'one request to ' . $url);
    }
    $items = asuc_hub_items();
    fork_assert(isset($items['alphasys:as-update-controller']) && isset($items['techn:menubot']) && isset($items['fusion:disable-comments']), 'all three source collections render from separate cached feeds');
    global $submenu;
    unset($submenu['plugins.php']);
    do_action('admin_menu');
    $menu_slugs = array_column($submenu['plugins.php'] ?? [], 2);
    fork_assert(array_slice($menu_slugs, -5) === ['asuc-techn', 'asuc-alphasys', 'asuc-fusion', 'asuc-other', 'asuc'] || array_slice($menu_slugs, -5) === ['asuc-alphasys', 'asuc-techn', 'asuc-fusion', 'asuc-other', 'asuc'], 'AlphaSys owns its selected collection menus and Collections page');
    fork_assert(!isset($items['techn:tn-update-controller']), 'TN controller is not duplicated in the AlphaSys-led collection');
    fork_assert(is_wp_error(asuc_hub_start_batch(['techn:tn-update-controller'], 'install')), 'TN controller cannot be installed through an absent AS collection identity');
    if (empty($items['alphasys:as-qs-gf-relay']['match'])) {
        $batch = asuc_hub_start_batch(['alphasys:as-qs-gf-relay'], 'install');
        fork_assert(!is_wp_error($batch) && $batch['items'][0]['id'] === 'alphasys:as-qs-gf-relay', 'AlphaSys package can enter the guarded install batch');
    }
    $before = count($calls);
    $_GET['page'] = 'asuc-alphasys';
    ob_start(); asuc_hub_render_admin(); $html = ob_get_clean();
    fork_assert(strpos($html, 'AlphaSys Plugins') !== false && count($calls) === $before, 'normal AlphaSys page rendering performs zero HTTP requests');
} finally {
    remove_filter('pre_http_request', $intercept, 10);
    foreach ($saved as $key => $value) { if ($value === null) { delete_site_option('asuc_' . $key); } else { asuc_put($key, $value); } }
    unset($_GET['page']);
}
