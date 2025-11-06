<?php
if (!defined('ABSPATH')) exit;

class Attendance_Admin {
    public static function init() {
        add_action('admin_menu', [__CLASS__, 'menu']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'assets']);
        add_action('wp_ajax_attendance_save', [__CLASS__, 'ajax_save']);
        add_action('wp_ajax_attendance_delete', [__CLASS__, 'ajax_delete']);
        add_action('wp_ajax_attendance_save_countries', [__CLASS__, 'ajax_save_countries']);
    }

    public static function menu() {
        add_management_page(
            __('Attendance Map', 'attendance-map'),
            __('Attendance Map', 'attendance-map'),
            'manage_options',
            'attendance-map',
            [__CLASS__, 'render_page']
        );
    }

    private static function get_countries_list() {
        $opt = get_option('attendance_map_countries');
        if ($opt && is_array($opt)) return $opt;
        $path = ATTENDANCE_MAP_DIR . 'assets/data/countries.json';
        if (file_exists($path)) {
            $json = file_get_contents($path);
            $arr = json_decode($json, true);
            if (is_array($arr)) return $arr;
        }
        return [];
    }

    public static function assets($hook) {
        if ($hook !== 'tools_page_attendance-map') return;
        wp_enqueue_style('attendance-admin', ATTENDANCE_MAP_URL . 'assets/css/admin.css', [], ATTENDANCE_MAP_VERSION);
        wp_enqueue_script('attendance-admin', ATTENDANCE_MAP_URL . 'assets/js/admin.js', ['jquery'], ATTENDANCE_MAP_VERSION, true);
        wp_localize_script('attendance-admin', 'AttendanceAdmin', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce'   => wp_create_nonce('attendance-admin'),
            'list'    => Attendance_DB::list(1000, 0),
            'geoJsonUrl' => ATTENDANCE_MAP_URL . 'assets/data/world.geojson',
            'countries'  => self::get_countries_list(),
            'saveCountriesAction' => 'attendance_save_countries'
        ));
    }

    public static function render_page() {
        if (!current_user_can('manage_options')) wp_die(__('Insufficient permissions.'));
        echo '<div class="wrap"><h1>Attendance Map</h1><div id="attendance-admin-app"></div></div>';
    }

    public static function ajax_save() {
        check_ajax_referer('attendance-admin', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error('forbidden', 403);

        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $country_code = sanitize_text_field($_POST['country_code'] ?? '');
        $country_name = sanitize_text_field($_POST['country_name'] ?? '');
        $date_updated = sanitize_text_field($_POST['date_updated'] ?? '');
        $attendees    = intval($_POST['attendees'] ?? 0);

        if (!preg_match('/^[A-Za-z]{2}$/', $country_code)) wp_send_json_error('Invalid country code (ISO alpha-2).');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_updated)) wp_send_json_error('Invalid date (YYYY-MM-DD).');
        if ($attendees < 0) wp_send_json_error('Attendees must be >= 0.');
        if ($country_name === '') wp_send_json_error('Country name required.');

        $payload = array(
            'country_code' => strtoupper($country_code),
            'country_name' => $country_name,
            'date_updated' => $date_updated,
            'attendees'    => $attendees
        );

        if ($id) {
            $ok = Attendance_DB::update($id, $payload);
            if ($ok === false) wp_send_json_error('Update failed.');
            wp_send_json_success(array('id' => $id));
        } else {
            $new_id = Attendance_DB::insert($payload);
            if (!$new_id) wp_send_json_error('Insert failed.');
            wp_send_json_success(array('id' => $new_id));
        }
    }

    public static function ajax_delete() {
        check_ajax_referer('attendance-admin', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error('forbidden', 403);
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        if (!$id) wp_send_json_error('Missing id.');
        $ok = Attendance_DB::delete($id);
        if (!$ok) wp_send_json_error('Delete failed.');
        wp_send_json_success(array('id' => $id));
    }

    public static function ajax_save_countries() {
        check_ajax_referer('attendance-admin', 'nonce');
        if (!current_user_can('manage_options')) wp_send_json_error('forbidden', 403);
        $payload = isset($_POST['countries']) ? wp_unslash($_POST['countries']) : '';
        $arr = json_decode($payload, true);
        if (!is_array($arr)) wp_send_json_error('Invalid JSON.');
        $clean = array();
        foreach ($arr as $row) {
            $code = isset($row['code']) ? strtoupper(sanitize_text_field($row['code'])) : '';
            $name = isset($row['name']) ? sanitize_text_field($row['name']) : '';
            if (!preg_match('/^[A-Z]{2}$/', $code) || $name === '') continue;
            $clean[] = array('code' => $code, 'name' => $name);
        }
        update_option('attendance_map_countries', $clean, false);
        wp_send_json_success(array('count' => count($clean)));
    }
}
