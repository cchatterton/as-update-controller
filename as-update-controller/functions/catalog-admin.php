<?php
if (!defined('ABSPATH')) { exit; }

function asuc_hub_url(string $tab = 'health', string $screen = 'asuc'): string {
    $args = ['page' => $screen];
    if ($screen !== 'asuc') { $args['tab'] = $tab; }
    return add_query_arg($args, is_multisite() ? network_admin_url('plugins.php') : admin_url('plugins.php'));
}

function asuc_hub_screen(): array {
    $page = sanitize_key(wp_unslash($_GET['page'] ?? ''));
    if ($page === 'asuc-other') { return ['id' => 'other', 'title' => 'Other Plugins', 'name' => 'Other Plugins']; }
    $id = substr($page, 0, 5) === 'asuc-' ? substr($page, 5) : '';
    $collections = asuc_selected_collections();
    if (isset($collections[$id])) {
        return ['id' => $id, 'title' => $collections[$id] . ' Plugins', 'name' => $collections[$id]];
    }
    return [];
}

function asuc_hub_assets(string $hook): void {
    if (strpos($hook, 'plugins_page_asuc') !== 0) { return; }
    wp_enqueue_style('asuc-admin', plugins_url('styles/admin.css', ASUC_FILE), [], ASUC_VERSION);
    if ($hook === 'plugins_page_asuc') { return; }
    $screen = asuc_hub_screen();
    if (!$screen) { return; }
    wp_enqueue_script('asuc-admin', plugins_url('scripts/catalog-admin.js', ASUC_FILE), [], ASUC_VERSION, true);
    $names = [];
    foreach (asuc_hub_items() as $key => $item) { if ($item['catalog'] === $screen['id'] || ($screen['id'] === 'other' && $item['catalog'] === 'controller')) { $names[$key] = asuc_hub_card_name($item); } }
    wp_localize_script('asuc-admin', 'asucAdmin', ['url' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce('asuc_hub'), 'screen' => sanitize_key(wp_unslash($_GET['page'] ?? '')), 'names' => $names]);
}

function asuc_hub_render_registry(): void {
    if (!asuc_authorised()) { wp_die('You cannot manage plugin collections.'); }
    $catalogs = asuc_catalogs(); $selected = asuc_catalog_selection();
    $alphasys_catalogs = array_filter($catalogs, static function ($catalog) { return $catalog['collection'] === 'alphasys'; });
    $catalogs = $alphasys_catalogs + $catalogs;
    $can_select = current_user_can(is_multisite() ? 'manage_network_options' : 'manage_options');
    echo '<div class="wrap asuc-wrap"><h1>Collections Catalog</h1><p>Select the releases this site uses. Select at least one AlphaSys release. Selected releases with the same collection name share one Plugins submenu. Changing selections does not install or remove plugins.</p>';
    $notice = get_transient('asuc_notice_' . get_current_user_id());
    if (is_array($notice)) { delete_transient('asuc_notice_' . get_current_user_id()); echo '<div class="notice ' . (!empty($notice['error']) ? 'notice-error' : 'notice-success') . ' is-dismissible"><p>' . esc_html($notice['message'] ?? '') . '</p></div>'; }
    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="asuc_catalog_selection">';
    wp_nonce_field('asuc_catalog_selection');
    echo '<div class="asuc-table-scroll"><table class="widefat striped"><thead><tr><th scope="col">Select</th><th scope="col">Collection</th><th scope="col">Release</th><th scope="col">Type</th><th scope="col">Status</th><th scope="col">Last updated</th><th scope="col">Plugins</th></tr></thead><tbody>';
    foreach ($catalogs as $id => $catalog) {
        $checked = in_array($id, $selected, true);
        $disabled = !$can_select || ($catalog['status'] === 'archived' && !$checked);
        $display_name = asuc_collection_name($catalog['collection'], $catalogs);
        echo '<tr><td><input type="checkbox" id="asuc-catalog-' . esc_attr($id) . '" name="catalogs[]" value="' . esc_attr($id) . '"' . checked($checked, true, false) . ($disabled ? ' disabled' : '') . '></td><td><label for="asuc-catalog-' . esc_attr($id) . '"><strong>' . esc_html($display_name) . '</strong></label>';
        if (!empty($catalog['notice'])) { echo '<p class="description">' . esc_html($catalog['notice']) . '</p>'; }
        $listing = 'https://github.com/cchatterton/as-update-controller/blob/main/catalogs/' . rawurlencode($id) . '.md';
        $updated = $catalog['last_updated'] !== '' ? wp_date('j M Y', strtotime($catalog['last_updated'] . ' 12:00 UTC')) : '—';
        echo '</td><td>' . esc_html($catalog['release']) . '</td><td>' . esc_html(ucfirst($catalog['type'])) . '</td><td>' . esc_html(ucwords(str_replace('_', ' ', $catalog['status']))) . '</td><td>' . esc_html($updated) . '</td><td><a href="' . esc_url($listing) . '" target="_blank" rel="noopener noreferrer">View ' . esc_html(count($catalog['plugins'])) . ' plugins<span class="screen-reader-text"> in ' . esc_html($display_name . ' ' . $catalog['release']) . ' (opens in a new tab)</span></a></td></tr>';
    }
    echo '</tbody></table></div>';
    $mode = asuc_get('hide_native_plugins', false) ? 'production' : 'development';
    echo '<fieldset class="asuc-mode-setting"><legend>Native WordPress plugin screens</legend><div class="asuc-mode-options">';
    foreach (['development' => 'Dev/Staging', 'production' => 'Production'] as $value => $label) {
        echo '<label><input type="radio" name="visibility_mode" value="' . esc_attr($value) . '"' . checked($mode, $value, false) . ($can_select ? '' : ' disabled') . '><span>' . esc_html($label) . '</span></label>';
    }
    echo '</div><p class="description"><strong>In Production, hosted plugins managed by selected collections are hidden from native WordPress plugin lists and update counts.</strong> The Installed Plugins, Add Plugin and Plugin File Editor menu links are also hidden.</p></fieldset>';
    if ($can_select) { echo '<p><button type="submit" class="button button-primary">Save collections</button></p>'; }
    echo '</form>';
    echo '<form class="asuc-check-all-form" method="post" action="' . esc_url(admin_url('admin-post.php')) . '"><input type="hidden" name="action" value="asuc_check_all">';
    wp_nonce_field('asuc_check_all');
    echo '<p><button type="submit" class="button">Check for updates</button></p><p class="description">Checks all saved selected collections.</p></form>';
    echo '<p>Other Plugins is always available for installed plugins outside the selected collections.</p></div>';
}

function asuc_hub_check_all_form(): void {
    if (!asuc_authorised() || !check_admin_referer('asuc_check_all')) { wp_die('You cannot check plugin updates.'); }
    $result = asuc_hub_check();
    $error = is_wp_error($result) || ($result['status'] ?? '') !== 'complete';
    $message = is_wp_error($result) ? $result->get_error_message() : ($result['message'] ?? 'Check complete.');
    set_transient('asuc_notice_' . get_current_user_id(), ['error' => $error, 'message' => $message], 60);
    wp_safe_redirect(asuc_hub_url()); exit;
}

function asuc_hub_save_subscriptions_form(): void {
    if (!asuc_authorised() || !check_admin_referer('asuc_catalog_selection')) { wp_die('You cannot change plugin collections.'); }
    $raw_mode = $_POST['visibility_mode'] ?? (!empty($_POST['hide_native_plugins']) ? 'production' : 'development');
    $mode = is_string($raw_mode) ? sanitize_key(wp_unslash($raw_mode)) : '';
    if (!in_array($mode, ['development', 'production'], true)) { wp_die('Choose a valid native plugin screen mode.'); }
    $input = isset($_POST['catalogs']) && is_array($_POST['catalogs']) ? array_filter(array_map('sanitize_key', wp_unslash($_POST['catalogs']))) : [];
    $result = asuc_save_catalog_selection($input);
    if (!is_wp_error($result)) { asuc_put('hide_native_plugins', $mode === 'production'); }
    set_transient('asuc_notice_' . get_current_user_id(), ['error' => is_wp_error($result), 'message' => is_wp_error($result) ? $result->get_error_message() : $result['message']], 60);
    wp_safe_redirect(asuc_hub_url()); exit;
}

function asuc_hub_render_admin(): void {
    if (!asuc_authorised()) { wp_die('You cannot manage plugin updates.'); }
    $screen = asuc_hub_screen();
    if (!$screen) { wp_safe_redirect(asuc_hub_url()); return; }
    $tab = sanitize_key(wp_unslash($_GET['tab'] ?? 'health'));
    if ($tab === 'catalogue') { $tab = 'catalog'; }
    if (!in_array($tab, ['health', 'installed', 'catalog'], true)) { $tab = 'health'; }
    $catalogs = asuc_catalogs();
    $items = array_filter(asuc_hub_items(), static function ($item) use ($screen) { return $item['catalog'] === $screen['id'] || ($screen['id'] === 'other' && $item['catalog'] === 'controller'); });
    $available = asuc_hub_available_updates($items);
    $count = count(array_filter($items, static function ($item) { return !empty($item['match']); }));
    $checked = (int) asuc_get('hub_checked_at', 0);
    $batch = asuc_hub_batch();
    echo '<div class="wrap asuc-wrap"><h1 class="screen-reader-text">' . esc_html($screen['name']) . '</h1><div id="asuc-view">';
    $notice = get_transient('asuc_notice_' . get_current_user_id());
    if (is_array($notice)) {
        delete_transient('asuc_notice_' . get_current_user_id());
        echo '<div class="notice ' . (!empty($notice['error']) ? 'notice-error' : 'notice-success') . ' is-dismissible"><p>' . esc_html($notice['message'] ?? '') . '</p></div>';
    }
    $declaration = in_array($screen['id'], ['alphasys', 'techn'], true);
    $header_title = $declaration ? 'Built in the open. Maintained with care.' : 'Selected plugins. Simple updates.';
    $header_copy = $declaration ? 'Plugins in this collection are designed, developed and maintained by AlphaSys and its partners. They are open source and may be copied, cloned or forked under their respective licences. Each includes release notes and documentation covering its use, functions and features.' : (in_array($screen['id'], ['fusion', 'premium', 'gf-addon'], true) ? 'Manage mirrored packages from their respective publishers. Availability and licensing vary by plugin.' : 'Manage installed plugins outside your selected collections.');
    $releases = array_unique(array_map(static function ($catalog) { return (int) $catalog['release']; }, asuc_selected_catalogs($screen['id'])));
    rsort($releases, SORT_NUMERIC);
    $collection_label = $screen['name'] . ($releases ? ' · ' . (count($releases) === 1 ? 'Release ' : 'Releases ') . implode(', ', $releases) : '');
    echo '<header class="asuc-header"><h2>' . esc_html($header_title) . '</h2><p>' . esc_html($header_copy) . '</p><div class="asuc-header-bottom"><div class="asuc-header-summary"><div>' . esc_html($count) . ' installed · ' . esc_html(count($available)) . ' updates available</div><div>' . esc_html($collection_label) . '</div></div><button type="button" class="button asuc-primary" data-check>Check for updates</button></div></header>';
    $errors = (array) asuc_get('hub_check_errors');
    echo '<div class="asuc-status"><span>' . ($checked ? 'Last checked ' . esc_html(wp_date('j M Y, H:i', $checked)) : 'Never checked. Check for updates to load current releases.') . ($errors ? ' · Some sources could not be checked.' : '') . '</span></div>';
    echo '<nav class="nav-tab-wrapper" aria-label="' . esc_attr($screen['title']) . '">';
    foreach (['health' => 'Collection Health', 'installed' => 'Updates available', 'catalog' => 'Plugins'] as $key => $label) {
        $has_badge = $key === 'installed' && $available;
        $badge = $has_badge ? ' <span class="asuc-update-badge" aria-hidden="true">' . esc_html(count($available)) . '</span>' : '';
        echo '<a class="nav-tab ' . ($tab === $key ? 'nav-tab-active' : '') . '" href="' . esc_url(asuc_hub_url($key, sanitize_key(wp_unslash($_GET['page'])))) . '"' . ($has_badge ? ' aria-label="Updates available: ' . esc_attr(count($available)) . '"' : '') . '>' . esc_html($label) . $badge . '</a>';
    }
    echo '</nav><div id="asuc-feedback" role="status" aria-live="polite"></div>';
    if (($batch['status'] ?? '') === 'running') { echo '<p class="asuc-resume"><button type="button" class="button" data-resume="' . esc_attr($batch['id']) . '">Resume updates</button></p>'; }
    elseif (($batch['status'] ?? '') === 'partial') { echo '<p class="asuc-resume">Some plugins could not be updated. <button type="button" class="button-link" data-results>View results</button></p>'; }
    if ($tab === 'catalog') { asuc_hub_render_catalogue($screen, $catalogs, $items); }
    elseif ($tab === 'health') { asuc_hub_render_health($screen, $items); }
    else { asuc_hub_render_updates($available, $catalogs); }
    echo '</div>';
    asuc_render_dialog();
    echo '</div>';
}

function asuc_hub_render_updates(array $updates, array $catalogs): void {
    echo '<div class="asuc-toolbar"><h2>Updates available</h2><button type="button" class="button button-primary" id="asuc-update-selected" disabled>Update selected plugins</button></div>';
    echo '<div class="asuc-table-scroll"><table class="widefat striped"><thead><tr><td class="check-column"><input type="checkbox" id="asuc-select-all" aria-label="Select all eligible updates"></td><th scope="col">Plugin</th><th scope="col">Installed</th><th scope="col">Available</th><th scope="col">Action</th></tr></thead><tbody>';
    foreach ($updates as $key => $item) {
        $release = $item['update']; $eligible = asuc_hub_eligible($item, 'update') && asuc_hub_compatibility($release) === '' && wp_is_file_mod_allowed('asuc');
        $name = $item['entry']['name']; $current = $item['match']['data']['Version'] ?? '';
        echo '<tr><th class="check-column">';
        if ($eligible) { echo '<input type="checkbox" name="asuc-selected" value="' . esc_attr($key) . '" aria-label="Update ' . esc_attr($name) . '">'; }
        echo '</th><td><strong>' . esc_html($name) . '</strong></td><td>' . esc_html($current) . '</td><td>';
        if (!empty($release['notes'])) { echo '<a href="' . esc_url($release['notes']) . '" target="_blank" rel="noopener noreferrer">' . esc_html($release['version']) . '<span class="screen-reader-text"> release notes (opens in a new tab)</span></a>'; }
        else { echo esc_html($release['version']); }
        $issue = $item['issue'] ?: asuc_hub_compatibility($release);
        if ($issue) { echo '<p class="asuc-warning">' . esc_html($issue) . '</p>'; }
        echo '</td><td>';
        if (!$eligible && ($release['source'] ?? '') === 'native') { echo '<a href="' . esc_url(self_admin_url('plugins.php')) . '">Update in WordPress Plugins</a>'; }
        else { echo esc_html($release['source'] === 'native' ? 'WordPress' : ($release['source'] === 'mirror' ? 'GitHub mirror' : 'GitHub release')); }
        echo '</td></tr>';
    }
    if (!$updates) { echo '<tr><td colspan="5">No updates are available here.</td></tr>'; }
    echo '</tbody></table></div><nav class="asuc-native-shortcuts" aria-label="Native WordPress plugin pages"><a href="' . esc_url(self_admin_url('plugins.php')) . '">Installed Plugins</a><span aria-hidden="true"> | </span><a href="' . esc_url(self_admin_url('plugin-install.php')) . '">Add Plugins</a></nav>';
}

function asuc_hub_render_catalogue(array $screen, array $catalogs, array $items): void {
    $catalog_id = $screen['id'];
    $groups = ['active' => [], 'installed' => [], 'available' => [], 'beta' => [], 'licensed' => []];
    foreach ($items as $key => $item) {
        if ($item['catalog'] !== $catalog_id && !($catalog_id === 'other' && $item['catalog'] === 'controller')) { continue; }
        $match = $item['match']; $entry = $item['entry'];
        $active = $match && (is_multisite() ? is_plugin_active_for_network($match['file']) : is_plugin_active($match['file']));
        $group = $active ? 'active' : ($match ? 'installed' : (!empty($entry['beta']) ? 'beta' : (($entry['native_source'] ?? '') === 'vendor' && !$item['release'] ? 'licensed' : 'available')));
        $groups[$group][$key] = $item;
    }
    foreach (['active' => 'Active', 'installed' => 'Installed', 'available' => 'Available', 'beta' => 'Beta', 'licensed' => 'Licensed'] as $group => $label) {
        if (!$groups[$group]) { continue; }
        echo '<section class="asuc-catalogue-group"><h2>' . esc_html($label) . '</h2><div class="asuc-grid">';
        foreach ($groups[$group] as $item) { asuc_hub_render_card($item); }
        echo '</div></section>';
    }
    if (!array_filter($groups)) { echo '<p>No plugins to show here.</p>'; }
}

function asuc_hub_render_card(array $item): void {
    $entry = $item['entry']; $match = $item['match']; $release = $item['release']; $update = $item['update']; $key = $item['key'];
    echo '<article class="asuc-card"><div class="asuc-card-content">';
    if (!empty($entry['role'])) { echo '<p class="asuc-role">' . esc_html($entry['role']) . '</p>'; }
    echo '<h3>' . esc_html(asuc_hub_card_name($item)) . '</h3><p class="asuc-card-description">' . esc_html($entry['description']) . '</p>';
    $latest = $release['version'] ?? ($update['version'] ?? ($match['data']['Version'] ?? ''));
    $details = ($match ? 'Installed ' . ($match['data']['Version'] ?? '') : 'Not installed') . ($latest !== '' ? ' · Latest ' . $latest : '');
    echo '<p class="description">' . esc_html($details) . '</p>';
    if ($match && !$release) {
        $requirements = [];
        if (!empty($match['data']['RequiresWP'])) { $requirements[] = 'WordPress ' . $match['data']['RequiresWP'] . '+'; }
        if (!empty($match['data']['RequiresPHP'])) { $requirements[] = 'PHP ' . $match['data']['RequiresPHP'] . '+'; }
        if ($requirements) { echo '<p class="description">' . esc_html(implode(' · ', $requirements)) . '</p>'; }
    }
    if ($item['catalog'] === 'other' && $match) {
        $info = ((array) asuc_get('hub_other_details'))[$match['file']] ?? [];
        if (!empty($info['last_updated'])) { echo '<p class="description">Last updated ' . esc_html($info['last_updated']) . '</p>'; }
        if ($info) { echo '<p class="description">' . esc_html(number_format_i18n((int) ($info['downloaded'] ?? 0))) . ' downloads · ' . esc_html(number_format_i18n((int) ($info['num_ratings'] ?? 0))) . ' ratings</p>'; }
    }
    if (!$match && !empty($item['conflict'])) { echo '<p class="asuc-warning">This plugin is listed in another selected catalog.</p>'; }
    if (!empty($item['issue'])) { echo '<p class="asuc-warning">' . esc_html($item['issue']) . '</p>'; }
    if ($release) {
        $requirements = [];
        if (!empty($release['requires'])) { $requirements[] = 'WordPress ' . $release['requires'] . '+'; }
        if (!empty($release['requires_php'])) { $requirements[] = 'PHP ' . $release['requires_php'] . '+'; }
        if ($requirements) { echo '<p class="description">' . esc_html(implode(' · ', $requirements)) . '</p>'; }
    }
    echo '<div class="asuc-card-actions">';
    if (!$match && asuc_hub_eligible($item, 'install') && asuc_hub_compatibility($release) === '') { echo '<button type="button" class="button button-primary" data-install="' . esc_attr($key) . '" data-kind="install"' . (wp_is_file_mod_allowed('asuc') ? '' : ' disabled') . '>Install</button>'; }
    if ($match && asuc_hub_eligible($item, 'update') && asuc_hub_compatibility($update) === '') { echo '<button type="button" class="button button-primary" data-install="' . esc_attr($key) . '" data-kind="update"' . (wp_is_file_mod_allowed('asuc') ? '' : ' disabled') . '>Update</button>'; }
    elseif ($match && $update && ($update['source'] ?? '') === 'native') { echo '<a href="' . esc_url(self_admin_url('plugins.php')) . '">Update in WordPress Plugins</a>'; }
    if (!$match && !$release && ($entry['native_source'] ?? '') === 'vendor') { echo '<a class="button" href="' . esc_url(self_admin_url('plugin-install.php?tab=upload')) . '">Upload licensed ZIP</a>'; }
    if (!$match && !$release && ($entry['native_source'] ?? '') === 'wordpress.org' && !empty($entry['slug'])) { echo '<a class="button" href="' . esc_url(self_admin_url('plugin-install.php?tab=plugin-information&plugin=' . rawurlencode($entry['slug']))) . '">Install from WordPress</a>'; }
    if ($match && $match['file'] !== plugin_basename(ASUC_FILE)) {
        $active = is_multisite() ? is_plugin_active_for_network($match['file']) : is_plugin_active($match['file']);
        $action = $active ? 'deactivate' : 'activate';
        echo '<button type="button" class="button" data-plugin-action="' . esc_attr($action) . '" data-plugin-id="' . esc_attr($key) . '">' . esc_html((is_multisite() ? 'Network ' : '') . ($active ? 'Deactivate' : 'Activate')) . '</button>';
        if (!$active && current_user_can('delete_plugins')) { echo '<button type="button" class="button-link-delete" data-plugin-action="delete" data-plugin-id="' . esc_attr($key) . '">Delete</button>'; }
    }
    $notes = (string) ($release['notes'] ?? '');
    if ($notes === '' && $item['catalog'] === 'other' && $match) {
        $info = ((array) asuc_get('hub_other_details'))[$match['file']] ?? [];
        $slug = (string) ($info['slug'] ?? asuc_hub_wporg_slug($match['file']));
        if ($slug !== '') { $notes = 'https://wordpress.org/plugins/' . rawurlencode($slug) . '/#developers'; }
        else {
            $native = asuc_hub_native_updates()[$match['file']] ?? null;
            $candidate = is_object($native) ? (string) ($native->url ?? '') : '';
            if (preg_match('~^https?://~i', $candidate)) { $notes = $candidate; }
        }
    }
    if ($notes !== '') { echo '<a href="' . esc_url($notes) . '" target="_blank" rel="noopener noreferrer">Release notes<span class="screen-reader-text"> (opens in a new tab)</span></a>'; }
    echo '</div>';
    if (!empty($entry['beta'])) { echo '<span class="asuc-beta">Beta</span>'; }
    echo '</div></article>';
}

function asuc_hub_dispatch(string $operation, array $input) {
    if (!asuc_authorised()) { return new WP_Error('permission', 'You cannot manage plugin updates.'); }
    if ($operation === 'view') {
        $previous_tab = $_GET['tab'] ?? null; $previous_page = $_GET['page'] ?? null;
        $_GET['tab'] = sanitize_key($input['tab'] ?? 'health');
        $requested = sanitize_key($input['screen'] ?? '');
        if ($requested === '') {
            $legacy_catalog = sanitize_key($input['catalog'] ?? '');
            $requested = $legacy_catalog === 'other' ? 'asuc-other' : ($legacy_catalog !== '' ? 'asuc-' . $legacy_catalog : asuc_legacy_catalog_target('asuc-alphasys'));
            if ($requested === 'asuc') { $requested = 'asuc-other'; }
        }
        $_GET['page'] = asuc_legacy_catalog_target($requested) ?: $requested;
        if (!asuc_hub_screen()) {
            if ($previous_tab === null) { unset($_GET['tab']); } else { $_GET['tab'] = $previous_tab; }
            if ($previous_page === null) { unset($_GET['page']); } else { $_GET['page'] = $previous_page; }
            return new WP_Error('screen', 'This collection page is unavailable. Open Collections Catalog and select a release.');
        }
        ob_start();
        try { asuc_hub_render_admin(); $html = ob_get_contents(); }
        finally { ob_end_clean(); if ($previous_tab === null) { unset($_GET['tab']); } else { $_GET['tab'] = $previous_tab; } if ($previous_page === null) { unset($_GET['page']); } else { $_GET['page'] = $previous_page; } }
        return ['html' => $html, 'screen' => asuc_legacy_catalog_target($requested) ?: $requested, 'menu_counts' => asuc_hub_update_counts()];
    }
    if ($operation === 'save_subscriptions') { return asuc_save_catalog_selection((array) ($input['catalogs'] ?? [])); }
    if ($operation === 'check') { return asuc_hub_check(); }
    if ($operation === 'start') { return asuc_hub_start_batch((array) ($input['ids'] ?? []), sanitize_key($input['kind'] ?? 'update')); }
    if ($operation === 'step') { return asuc_hub_step_batch(sanitize_text_field($input['job'] ?? '')); }
    if ($operation === 'status') { return ['batch' => asuc_hub_batch()]; }
    if ($operation === 'plugin_action') { return asuc_hub_plugin_action(sanitize_text_field($input['plugin_id'] ?? ''), sanitize_key($input['plugin_action'] ?? '')); }
    return new WP_Error('operation', 'Unknown collection action.');
}

function asuc_hub_ajax(): void {
    if (!check_ajax_referer('asuc_hub', 'nonce', false)) { wp_send_json_error(['message' => 'Your session expired. Reload the page and try again.'], 403); }
    $operation = sanitize_key(wp_unslash($_POST['operation'] ?? ''));
    $input = wp_unslash($_POST);
    $result = asuc_hub_dispatch($operation, $input);
    asuc_clean_ajax_output();
    if (is_wp_error($result)) { wp_send_json_error(['message' => $result->get_error_message()], 400); }
    wp_send_json_success($result);
}
