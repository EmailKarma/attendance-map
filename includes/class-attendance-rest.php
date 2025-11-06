<?php
if (!defined('ABSPATH')) exit;

class Attendance_REST {
    public static function init() {
        add_action('rest_api_init', function () {
            register_rest_route('attendance/v1', '/entries', [
                'methods'  => 'GET',
                'callback' => [__CLASS__, 'get_entries'],
                'permission_callback' => '__return_true',
            ]);
        });
    }

    public static function get_entries(WP_REST_Request $req) {
        $rows = Attendance_DB::latest_per_country();
        $updated_at = gmdate('c');
        return new WP_REST_Response(['data' => array_values($rows), 'updated_at' => $updated_at], 200);
    }
}
