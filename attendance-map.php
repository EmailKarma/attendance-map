<?php
/**
 * Plugin Name: Attendance Map (World)
 * Description: Admin UI + Map to visualise event attendance by country. Adds DB table, REST, and shortcode [attendance_map].
 * Version: 1.1.6
 * Author: Matthew Vernhout / RISE Information Security Foundation
 * Author URI: https://github.com/EmailKarma
 * Text Domain: attendance-map
* License: GPLv2 or later
 */

if (!defined('ABSPATH')) exit;

define('ATTENDANCE_MAP_VERSION', '1.1.5');
define('ATTENDANCE_MAP_DIR', plugin_dir_path(__FILE__));
define('ATTENDANCE_MAP_URL', plugin_dir_url(__FILE__));

require_once ATTENDANCE_MAP_DIR . 'includes/class-attendance-db.php';
require_once ATTENDANCE_MAP_DIR . 'includes/class-attendance-admin.php';
require_once ATTENDANCE_MAP_DIR . 'includes/class-attendance-rest.php';
require_once ATTENDANCE_MAP_DIR . 'public/class-attendance-frontend.php';

/**
 * Activation: create/update DB and store version.
 */
register_activation_hook(__FILE__, function () {
    Attendance_DB::activate();
    update_option('attendance_map_version', ATTENDANCE_MAP_VERSION);
});

/**
 * Bootstrap + version check (migrations).
 */
add_action('plugins_loaded', function () {
    Attendance_DB::init();
    $stored = get_option('attendance_map_version');
    if ($stored !== ATTENDANCE_MAP_VERSION) {
        if (method_exists('Attendance_DB', 'maybe_upgrade')) {
            Attendance_DB::maybe_upgrade($stored, ATTENDANCE_MAP_VERSION);
        }
        update_option('attendance_map_version', ATTENDANCE_MAP_VERSION);
    }
    Attendance_Admin::init();
    Attendance_REST::init();
    Attendance_Frontend::init();
});

add_shortcode('attendance_map_debug', function(){
    $rest = esc_url_raw(get_rest_url(null, 'attendance/v1/entries'));
    $geo  = ATTENDANCE_MAP_URL . 'assets/data/world.geojson';
    $cen  = ATTENDANCE_MAP_URL . 'assets/data/centroids.json';
    $ver  = constant('ATTENDANCE_MAP_VERSION');
    $html = '<div class="wrap"><h2>Attendance Map Debug</h2><ul>';
    $html .= '<li>Plugin version: ' . esc_html($ver) . '</li>';
    $html .= '<li>Leaflet enqueued: ' . (wp_script_is('leaflet', 'registered') ? 'yes' : 'no') . '</li>';
    $html .= '<li>Map script enqueued: ' . (wp_script_is('attendance-map', 'registered') ? 'yes' : 'no') . '</li>';
    $html .= '<li>REST URL: <code>' . esc_html($rest) . '</code></li>';
    $html .= '<li>GeoJSON URL: <code>' . esc_html($geo) . '</code></li>';
    $html .= '<li>Centroids URL: <code>' . esc_html($cen) . '</code></li>';
    $html .= '</ul><p>Open the browser console to see if <code>AttendanceMap</code> is localized and whether Leaflet loaded.</p></div>';
    return $html;
});
