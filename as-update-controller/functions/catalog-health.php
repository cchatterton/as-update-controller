<?php
if (!defined('ABSPATH')) { exit; }

define('ASUC_ACTIVITY_URL', 'https://raw.githubusercontent.com/cchatterton/as-update-controller/main/collection-activity.json');

function asuc_hub_card_name(array $item): string {
    $name = (string) ($item['entry']['name'] ?? '');
    if (!in_array($item['catalog'], ['alphasys', 'techn'], true)) { return $name; }
    $short = preg_replace('/^(?:AlphaSys|Techn|TN|AS)[\s:_-]+/i', '', $name);
    return $short !== '' ? $short : $name;
}

function asuc_hub_activity_validate($candidate) {
    if (!is_array($candidate) || ($candidate['schema'] ?? null) !== 1 || !is_array($candidate['repositories'] ?? null) || count($candidate['repositories']) > 250) {
        return new WP_Error('activity_format', 'The collection activity feed is invalid. Previous activity is retained.');
    }
    $published = strtotime((string) ($candidate['published_at'] ?? ''));
    if (!$published || $published > time() + DAY_IN_SECONDS) { return new WP_Error('activity_date', 'The collection activity date is invalid.'); }
    $known = ['cchatterton/fusion-controller' => true];
    foreach (asuc_catalogs() as $catalog) {
        foreach ($catalog['plugins'] as $entry) {
            if (($entry['source'] ?? '') === 'github') { $known[$entry['owner'] . '/' . $entry['repo']] = true; }
        }
    }
    $repositories = [];
    foreach ($candidate['repositories'] as $repo => $events) {
        if (!isset($known[$repo]) || !is_array($events) || count($events) > 500) { return new WP_Error('activity_repo', 'The collection activity feed contains an unknown repository.'); }
        $rows = [];
        foreach ($events as $event) {
            if (!is_array($event) || !is_string($event['tag'] ?? null) || strlen($event['tag']) > 150 || !is_string($event['published_at'] ?? null)) { return new WP_Error('activity_event', 'A collection release event is invalid.'); }
            $when = strtotime($event['published_at']);
            if (!$when || $when > time() + DAY_IN_SECONDS || $when < $published - 370 * DAY_IN_SECONDS) { return new WP_Error('activity_event', 'A collection release date is invalid.'); }
            $rows[] = ['tag' => $event['tag'], 'time' => $when];
        }
        $repositories[$repo] = $rows;
    }
    return ['published_at' => $published, 'repositories' => $repositories];
}

function asuc_hub_activity_refresh() {
    $candidate = asuc_hub_download_json(ASUC_ACTIVITY_URL);
    if (is_wp_error($candidate)) { return $candidate; }
    $validated = asuc_hub_activity_validate($candidate);
    if (!is_wp_error($validated)) { asuc_put('hub_activity', $validated); }
    return $validated;
}

function asuc_hub_activity_times(array $items, array $activity): array {
    $seen = []; $times = [];
    foreach ($items as $item) {
        $entry = $item['entry']; $source = $entry['source'] ?? '';
        if ($source === 'github') { $repo = $entry['owner'] . '/' . $entry['repo']; $prefix = ''; }
        elseif ($source === 'mirror') { $repo = 'cchatterton/fusion-controller'; $prefix = 'mirror-' . ($entry['slug'] ?? $entry['id']) . '-v'; }
        else { continue; }
        foreach ($activity['repositories'][$repo] ?? [] as $event) {
            if ($prefix !== '' && strpos($event['tag'], $prefix) !== 0) { continue; }
            $key = $repo . ':' . $event['tag'];
            if (isset($seen[$key])) { continue; }
            $seen[$key] = true; $times[] = $event['time'];
        }
    }
    sort($times, SORT_NUMERIC);
    return $times;
}

function asuc_hub_days_since_update(string $date): string {
    $updated = $date !== '' ? strtotime($date) : false;
    if (!$updated || $updated > time()) { return 'Not available'; }
    $days = (int) floor((time() - $updated) / DAY_IN_SECONDS);
    return $days . ' ' . ($days === 1 ? 'day' : 'days');
}

function asuc_hub_render_health(array $screen, array $items): void {
    if ($screen['id'] === 'other') {
        echo '<section class="asuc-health"><h2>Publisher activity</h2><p>Other plugins come from separate publishers, so there is no combined release pace.</p><div class="asuc-table-scroll"><table class="widefat striped"><thead><tr><th scope="col">Plugin</th><th scope="col">Days since last update</th></tr></thead><tbody>';
        $found = false;
        foreach ($items as $item) {
            if ($item['catalog'] !== 'other' || !$item['match']) { continue; }
            $details = ((array) asuc_get('hub_other_details'))[$item['match']['file']] ?? [];
            echo '<tr><td>' . esc_html($item['entry']['name']) . '</td><td>' . esc_html(asuc_hub_days_since_update((string) ($details['last_updated'] ?? ''))) . '</td></tr>';
            $found = true;
        }
        if (!$found) { echo '<tr><td colspan="2">No other plugins are installed.</td></tr>'; }
        echo '</tbody></table></div></section>';
        return;
    }
    $activity = (array) asuc_get('hub_activity');
    echo '<section class="asuc-health"><h2>Collection activity</h2>';
    if (empty($activity['published_at']) || !is_array($activity['repositories'] ?? null)) {
        echo '<p>Click Check for updates to load release history for this collection.</p></section>'; return;
    }
    $supported = 0; $covered = 0;
    foreach ($items as $item) {
        $entry = $item['entry']; $source = $entry['source'] ?? '';
        if (!in_array($source, ['github', 'mirror'], true)) { continue; }
        $supported++;
        $repo = $source === 'mirror' ? 'cchatterton/fusion-controller' : $entry['owner'] . '/' . $entry['repo'];
        if (isset($activity['repositories'][$repo])) { $covered++; }
    }
    $now = time(); $anchor = min($now, (int) $activity['published_at']);
    $times = array_values(array_filter(asuc_hub_activity_times($items, $activity), static function ($time) use ($anchor) { return $time <= $anchor; }));
    $last = $times ? end($times) : 0;
    $timezone = wp_timezone();
    $local = (new DateTimeImmutable('@' . $anchor))->setTimezone($timezone);
    $start_day = (int) get_option('start_of_week', 1);
    $days_back = ((int) $local->format('w') - $start_day + 7) % 7;
    $week_start = $local->setTime(0, 0)->modify('-' . $days_back . ' days');
    $window_start = $week_start->modify('-12 weeks');
    $weeks = array_fill(0, 12, 0); $labels = [];
    foreach ($weeks as $index => $_) {
        $begin = $window_start->modify('+' . $index . ' weeks')->getTimestamp();
        $end = $window_start->modify('+' . ($index + 1) . ' weeks');
        $labels[$index] = wp_date('j M', $end->modify('-1 day')->getTimestamp());
        foreach ($times as $time) { if ($time >= $begin && $time < $end->getTimestamp()) { $weeks[$index]++; } }
    }
    $count = array_sum($weeks); $pace = number_format_i18n($count / 12, 1);
    $this_week = count(array_filter($times, static function ($time) use ($week_start) { return $time >= $week_start->getTimestamp(); }));
    $current_local = (new DateTimeImmutable('@' . $now))->setTimezone($timezone);
    $current_days_back = ((int) $current_local->format('w') - $start_day + 7) % 7;
    $current_week_start = $current_local->setTime(0, 0)->modify('-' . $current_days_back . ' days');
    $current_week = $current_week_start->getTimestamp() === $week_start->getTimestamp();
    $kind = in_array($screen['id'], ['fusion', 'premium', 'gf-addon'], true) ? 'Published mirror packages' : 'Published stable releases';
    echo '<p class="description">' . esc_html($kind) . ' · ' . esc_html($covered) . ' of ' . esc_html($supported) . ' source-backed plugins covered · activity snapshot ' . esc_html(wp_date('j M Y, H:i', $activity['published_at'])) . '</p>';
    if ($covered < $supported) { echo '<p class="asuc-warning">Some plugin sources are missing from this activity snapshot; counts may be incomplete.</p>'; }
    $latest_label = $last ? ($current_week ? human_time_diff($last, $now) . ' ago' : wp_date('j M Y', $last)) : 'Not available';
    echo '<div class="asuc-health-stats"><div><span>Last 12 completed weeks</span><strong>' . esc_html($count) . ' releases</strong></div><div><span>Average per week</span><strong>' . esc_html($pace) . ' releases</strong></div><div><span>' . esc_html($current_week ? 'This week so far' : 'Week at snapshot') . '</span><strong>' . esc_html($this_week) . ' releases</strong></div><div><span>Latest release</span><strong>' . esc_html($latest_label) . '</strong></div></div>';
    $max = max(1, max($weeks));
    $weekly_summary = [];
    foreach ($weeks as $index => $value) { $weekly_summary[] = $labels[$index] . ': ' . $value; }
    echo '<h3>Last 12 completed weeks</h3><div class="asuc-health-chart" role="img" aria-label="' . esc_attr('Published releases by week ending: ' . implode(', ', $weekly_summary)) . '">';
    foreach ($weeks as $index => $value) {
        $label = $labels[$index];
        echo '<div class="asuc-health-week" aria-label="Week ending ' . esc_attr($label . ': ' . $value . ' releases') . '"><span class="asuc-health-count">' . esc_html($value) . '</span><span class="asuc-health-bar" style="height:' . esc_attr((string) max(2, (int) round(100 * $value / $max))) . '%"></span><span class="asuc-health-label">' . esc_html($label) . '</span></div>';
    }
    echo '</div>';
    $stale = $activity['published_at'] < $now - 14 * DAY_IN_SECONDS;
    if ($stale) { echo '<p class="asuc-warning">This activity snapshot is over two weeks old. The source publisher needs to refresh it.</p>'; }
    $gaps = [];
    $window = array_values(array_filter($times, static function ($time) use ($now) { return $time >= $now - 90 * DAY_IN_SECONDS && $time <= $now; }));
    for ($i = 1; $i < count($window); $i++) { if ($window[$i] > $window[$i - 1]) { $gaps[] = ($window[$i] - $window[$i - 1]) / DAY_IN_SECONDS; } }
    if (!$stale && count($gaps) >= 7 && $last) {
        sort($gaps, SORT_NUMERIC);
        $low = $gaps[(int) floor((count($gaps) - 1) * .25)];
        $high = $gaps[(int) ceil((count($gaps) - 1) * .75)];
        $age = ($now - $last) / DAY_IN_SECONDS;
        if ($high > $age && $high <= max(1, $low) * 4) {
            $from = max(0, (int) floor($low - $age)); $to = max(1, (int) ceil($high - $age));
            echo '<p class="asuc-health-estimate">Historical next-release window: about ' . esc_html($from) . '–' . esc_html($to) . ' days from now.</p>';
        }
    }
    echo '</section>';
}
