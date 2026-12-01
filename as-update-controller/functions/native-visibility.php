<?php
if (!defined('ABSPATH')) { exit; }

/** Hide only exact, trusted hosted members. Mirrored, Other and the controller stay visible. */
function asuc_native_hidden_files(): array {
    if (!asuc_get('hide_native_plugins', false)) { return []; }
    $installed = asuc_plugins(); $hidden = [];
    foreach (asuc_selected_catalogs() as $catalog) {
        if (($catalog['type'] ?? '') !== 'hosted') { continue; }
        foreach ($catalog['plugins'] as $entry) {
            if (($entry['source'] ?? '') !== 'github') { continue; }
            if (($entry['file'] ?? '') === plugin_basename(ASUC_FILE)) { continue; }
            $match = asuc_hub_match($entry, $installed);
            if (!$match || !asuc_hub_match_trusted($entry, $match, $catalog['collection'])) { continue; }
            $file = $match['file'];
            if (isset($entry['file']) && $entry['file'] !== $file) { continue; }
            $hidden[$file] = true;
        }
    }
    return $hidden;
}

function asuc_hide_native_plugin_rows(array $plugins): array {
    if (!asuc_get('hide_native_plugins', false)) { return $plugins; }
    foreach (asuc_native_hidden_files() as $file => $_) { unset($plugins[$file]); }
    return $plugins;
}

/** Suppress display counts in admin only; leave cron, CLI and update storage intact. */
function asuc_hide_native_update_notices($transient) {
    if (!is_admin() || !asuc_get('hide_native_plugins', false) || !is_object($transient)) { return $transient; }
    global $pagenow;
    if (wp_doing_ajax() || in_array($pagenow, ['update.php', 'admin-post.php'], true)) { return $transient; }
    $action = isset($_REQUEST['action']) && is_string($_REQUEST['action']) ? sanitize_key(wp_unslash($_REQUEST['action'])) : '';
    if (!empty($GLOBALS['asuc_reading_native_updates']) || in_array($action, ['asuc_hub', 'asuc_action'], true)) { return $transient; }
    $visible = clone $transient;
    foreach (['response', 'no_update'] as $field) {
        if (!isset($visible->$field) || !is_array($visible->$field)) { continue; }
        foreach (asuc_native_hidden_files() as $file => $_) { unset($visible->{$field}[$file]); }
    }
    return $visible;
}
