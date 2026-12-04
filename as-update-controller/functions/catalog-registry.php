<?php
if (!defined('ABSPATH')) { exit; }

define('ASUC_REGISTRY_URL', 'https://raw.githubusercontent.com/cchatterton/as-update-controller/main/catalogue-registry.json');

function asuc_techn_registry(): array {
    static $registry;
    if ($registry === null) { $registry = json_decode((string) file_get_contents(ASUC_DIR . 'data/techn-registry.json'), true) ?: []; }
    return $registry;
}

function asuc_catalog_registry(): array {
    $stored = asuc_get('catalog_registry');
    $bundled = json_decode((string) file_get_contents(ASUC_DIR . 'data/catalogue-registry.json'), true);
    if (is_array($stored) && ($stored['schema'] ?? null) === 1 && (int) ($stored['revision'] ?? 0) >= (int) ($bundled['revision'] ?? 0)) { return $stored; }
    return is_array($bundled) ? $bundled : ['schema' => 1, 'catalogs' => []];
}

function asuc_catalog_selection(): array {
    $selected = asuc_get('catalog_selection', null);
    if ($selected === null) { return asuc_default_catalog_selection(); }
    $selected = is_array($selected) ? array_values($selected) : [];
    $catalogs = asuc_catalogs();
    foreach ($selected as $id) { if (($catalogs[$id]['collection'] ?? '') === 'alphasys' && isset($catalogs[$id]['plugins']['as-update-controller'])) { return $selected; } }
    return array_values(array_unique(array_merge(asuc_default_catalog_selection(), $selected)));
}

function asuc_selected_catalogs(string $collection = ''): array {
    $catalogs = asuc_catalogs(); $selected = [];
    foreach (asuc_catalog_selection() as $id) {
        if (isset($catalogs[$id]) && ($collection === '' || $catalogs[$id]['collection'] === $collection)) { $selected[$id] = $catalogs[$id]; }
    }
    return $selected;
}

function asuc_collection_name(string $collection, array $catalogs = []): string {
    if (!$catalogs) { $catalogs = asuc_catalogs(); }
    foreach ($catalogs as $catalog) {
        if ($catalog['collection'] === $collection) {
            return preg_replace('/\s+' . preg_quote((string) $catalog['release'], '/') . '(?:\s+Plugins)?$/D', '', $catalog['name']);
        }
    }
    return ucfirst($collection);
}

function asuc_catalog_display_name(array $catalog, array $catalogs = []): string {
    return $catalog['collection'] === 'techn' ? $catalog['name'] : asuc_collection_name($catalog['collection'], $catalogs);
}

function asuc_selected_collections(): array {
    $catalogs = asuc_catalogs(); $selected = asuc_catalog_selection(); $collections = []; $latest_release = [];
    foreach ($catalogs as $id => $catalog) {
        if (!in_array($id, $selected, true)) { continue; }
        $collection = $catalog['collection'];
        if ($collection === 'techn') {
            if (!isset($latest_release[$collection]) || (int) $catalog['release'] > $latest_release[$collection]) {
                $latest_release[$collection] = (int) $catalog['release'];
                $collections[$collection] = asuc_catalog_display_name($catalog, $catalogs);
            }
        } else { $collections[$collection] = asuc_collection_name($collection, $catalogs); }
    }
    return $collections;
}

function asuc_default_catalog_selection(): array {
    $latest = null;
    foreach (asuc_catalogs() as $catalog) {
        if ($catalog['collection'] !== 'alphasys' || $catalog['status'] !== 'current') { continue; }
        if ($latest === null || (int) $catalog['release'] > (int) $latest['release']) { $latest = $catalog; }
    }
    return $latest ? [$latest['id']] : [];
}

function asuc_migrate_catalog_selection(): void {
    if (!asuc_get('catalog_list_migrated', false)) {
        $stored = asuc_get('catalog_selection', null);
        if ($stored === null || ($stored === [] && !asuc_get('catalog_menu_migrated', false))) { $stored = asuc_default_catalog_selection(); }
        asuc_put('catalog_selection', is_array($stored) ? array_values($stored) : []);
        asuc_put('catalog_list_migrated', true);
    }
    if (!asuc_get('collection_alphasys_required', false)) {
        asuc_put('catalog_selection', asuc_catalog_selection());
        asuc_put('collection_alphasys_required', true);
    }
}

function asuc_catalog_registry_validate($candidate) {
    if (!is_array($candidate) || ($candidate['schema'] ?? null) !== 1 || !is_array($candidate['catalogs'] ?? null) || count($candidate['catalogs']) > 30) {
        return new WP_Error('registry_schema', 'The catalog registry is invalid.');
    }
    $revision = $candidate['revision'] ?? 0;
    if (!is_int($revision) || $revision < 0) { return new WP_Error('registry_revision', 'The catalog registry revision is invalid.'); }
    $catalogs = []; $ids = [];
    foreach ($candidate['catalogs'] as $catalog) {
        if (!is_array($catalog)) { return new WP_Error('registry_catalog', 'A catalog entry is invalid.'); }
        $id = $catalog['id'] ?? ''; $collection = $catalog['collection'] ?? ''; $release = $catalog['release'] ?? ($catalog['year'] ?? '');
        if (!is_string($id) || !is_string($collection) || !preg_match('/^[a-z][a-z0-9-]*$/D', $collection) || !preg_match('/^[a-z][a-z0-9-]*-\d{2}$/D', $id) || !preg_match('/^\d{2}$/D', (string) $release) || (isset($catalog['year']) && $catalog['year'] !== $release) || $id !== $collection . '-' . $release || isset($catalogs[$id]) || !in_array($catalog['status'] ?? '', ['current', 'supported', 'archive_planned', 'archived'], true) || !is_array($catalog['plugins'] ?? null) || count($catalog['plugins']) > 200) {
            return new WP_Error('registry_catalog', 'A catalog entry is invalid.');
        }
        $catalog['release'] = $release;
        unset($catalog['year']);
        $catalog['name'] = sanitize_text_field((string) ($catalog['name'] ?? ucfirst($collection)));
        $catalog['notice'] = sanitize_textarea_field((string) ($catalog['notice'] ?? ''));
        $date = (string) ($catalog['last_updated'] ?? '');
        if ($date !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date) || !checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4)))) {
            return new WP_Error('registry_date', 'A catalog last updated date is invalid.');
        }
        $catalog['last_updated'] = $date;
        if (!isset($catalog['type'])) {
            $catalog['type'] = in_array('mirror', array_column($catalog['plugins'], 'source'), true) ? 'mirrored' : 'hosted';
        }
        if (!in_array($catalog['type'], ['hosted', 'mirrored'], true)) { return new WP_Error('registry_type', 'A catalog type is invalid.'); }
        $plugins = []; $files = [];
        foreach ($catalog['plugins'] as $plugin) {
            if (!is_array($plugin) || !is_string($plugin['id'] ?? null) || !preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]*$/D', $plugin['id']) || isset($plugins[$plugin['id']])) {
                return new WP_Error('registry_plugin', 'A catalog contains an invalid or duplicate plugin.');
            }
            $source = $plugin['source'] ?? '';
            if ($source === 'github') {
                $feed = $plugin['feed'] ?? $collection;
                $reviewed = $feed === 'alphasys' ? (asuc_bundled_registry()[$plugin['id']] ?? []) : (asuc_techn_registry()[$plugin['id']] ?? []);
                $regular = is_string($plugin['slug'] ?? null) && preg_match('/^[a-z0-9][a-z0-9-]*$/D', $plugin['slug']) && ($plugin['asset'] ?? '') === $plugin['slug'] . '.zip' && ($plugin['file'] ?? '') === $plugin['slug'] . '/' . $plugin['slug'] . '.php';
                $exception = $reviewed && ($plugin['slug'] ?? '') === ($reviewed['slug'] ?? null) && ($plugin['file'] ?? '') === ($reviewed['file'] ?? null) && ($plugin['asset'] ?? '') === ($reviewed['asset'] ?? null);
                if (!in_array($feed, ['alphasys', 'techn'], true) || ($collection === 'fusion' && !isset($plugin['feed'])) || ($plugin['owner'] ?? '') !== 'cchatterton' || ($plugin['author'] ?? '') !== ($feed === 'alphasys' ? 'AlphaSys' : 'Techn') || !is_string($plugin['repo'] ?? null) || !preg_match('/^[A-Za-z0-9][A-Za-z0-9_.-]*$/D', $plugin['repo']) || (!$regular && !$exception)) {
                    return new WP_Error('registry_identity', 'A GitHub plugin identity is invalid.');
                }
            } elseif ($source === 'mirror' || $source === 'native') {
                if (!in_array($plugin['native_source'] ?? '', ['wordpress.org', 'vendor', 'github'], true) || !is_string($plugin['name'] ?? null)) {
                    return new WP_Error('registry_identity', 'A catalog plugin identity is invalid.');
                }
                if (isset($plugin['slug']) && !preg_match('/^[a-z0-9][a-z0-9-]*$/D', (string) $plugin['slug'])) {
                    return new WP_Error('registry_identity', 'A Fusion plugin slug is invalid.');
                }
            } else { return new WP_Error('registry_source', 'A catalog package source is not supported.'); }
            $file = (string) ($plugin['file'] ?? $plugin['slug'] ?? strtolower($plugin['name'] ?? ''));
            if ($file === '' || isset($files[$file])) { return new WP_Error('registry_identity', 'A catalog has conflicting plugin identities.'); }
            $files[$file] = true;
            $plugin['name'] = sanitize_text_field((string) ($plugin['name'] ?? $plugin['id']));
            $plugin['description'] = sanitize_text_field((string) ($plugin['description'] ?? ''));
            $plugin['role'] = sanitize_text_field((string) ($plugin['role'] ?? ''));
            $plugins[$plugin['id']] = $plugin;
        }
        $catalog['plugins'] = $plugins;
        $catalogs[$id] = $catalog;
        $ids[$collection][] = $id;
    }
    if (!$catalogs) { return new WP_Error('registry_empty', 'No catalogs were published.'); }
    return ['schema' => 1, 'revision' => $revision, 'catalogs' => $catalogs];
}

function asuc_catalogs(): array {
    $validated = asuc_catalog_registry_validate(asuc_catalog_registry());
    return is_wp_error($validated) ? [] : $validated['catalogs'];
}

function asuc_save_catalog_selection(array $input) {
    if (!asuc_authorised() || !current_user_can(is_multisite() ? 'manage_network_options' : 'manage_options')) { return new WP_Error('permission', 'You cannot change catalog subscriptions.'); }
    $catalogs = asuc_catalogs(); $selected = [];
    foreach ($input as $id) {
        if (!is_string($id) || !isset($catalogs[$id])) { return new WP_Error('selection', 'An unknown catalog was selected.'); }
        if (in_array($id, $selected, true)) { return new WP_Error('selection', 'A catalog was selected twice.'); }
        if ($catalogs[$id]['status'] === 'archived' && !in_array($id, asuc_catalog_selection(), true)) { return new WP_Error('selection', 'Archived catalogs cannot be newly selected.'); }
        $selected[] = $id;
    }
    $has_alphasys = false;
    foreach ($selected as $id) { if ($catalogs[$id]['collection'] === 'alphasys' && isset($catalogs[$id]['plugins']['as-update-controller'])) { $has_alphasys = true; break; } }
    if (!$has_alphasys) { return new WP_Error('selection', 'Select at least one AlphaSys release to keep the controller available for updates.'); }
    asuc_put('catalog_selection', $selected);
    return ['message' => 'Collection releases saved. Check for updates to refresh the selected collections.'];
}

function asuc_catalog_registry_refresh() {
    $url = add_query_arg('check', wp_generate_uuid4(), ASUC_REGISTRY_URL);
    $response = wp_safe_remote_get($url, ['timeout' => 10, 'redirection' => 0, 'limit_response_size' => 1048576, 'headers' => ['Accept' => 'application/json', 'Cache-Control' => 'no-cache']]);
    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) { return new WP_Error('registry_download', 'The catalog registry could not be checked. Previous subscriptions are retained.'); }
    $validated = asuc_catalog_registry_validate(json_decode((string) wp_remote_retrieve_body($response), true));
    if (is_wp_error($validated)) { return $validated; }
    asuc_put('catalog_registry', $validated);
    return $validated;
}
