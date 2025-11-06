<?php
if (!defined('ABSPATH')) exit;

class Attendance_DB {
    public static $table;

    public static function init() {
        global $wpdb;
        self::$table = $wpdb->prefix . 'attendance_entries';
    }

    public static function activate() {
        self::init();
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        global $wpdb;
        $charset = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE " . self::$table . " (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            country_code CHAR(2) NOT NULL,
            country_name VARCHAR(191) NOT NULL,
            date_updated DATE NOT NULL,
            attendees INT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY cc_du (country_code, date_updated)
        ) $charset;";
        dbDelta($sql);
    }

    public static function insert($data) {
        global $wpdb;
        $ok = $wpdb->insert(self::$table, [
            'country_code' => strtoupper($data['country_code']),
            'country_name' => $data['country_name'],
            'date_updated' => $data['date_updated'],
            'attendees'    => (int)$data['attendees'],
        ], ['%s','%s','%s','%d']);
        return $ok ? $wpdb->insert_id : false;
    }

    public static function update($id, $data) {
        global $wpdb;
        return $wpdb->update(self::$table, [
            'country_code' => strtoupper($data['country_code']),
            'country_name' => $data['country_name'],
            'date_updated' => $data['date_updated'],
            'attendees'    => (int)$data['attendees'],
        ], ['id' => (int)$id], ['%s','%s','%s','%d'], ['%d']);
    }

    public static function delete($id) {
        global $wpdb;
        return $wpdb->delete(self::$table, ['id' => (int)$id], ['%d']);
    }

    public static function list($limit = 500, $offset = 0) {
        global $wpdb;
        $sql = $wpdb->prepare("SELECT * FROM " . self::$table . " ORDER BY date_updated DESC, id DESC LIMIT %d OFFSET %d", $limit, $offset);
        return $wpdb->get_results($sql, ARRAY_A);
    }

    public static function latest_per_country() {
    global $wpdb;
    $t = self::$table;

    // Aggregate: sum attendees across all rows per country,
    // and take the latest date_updated per country.
    $sql = "
        SELECT
            UPPER(country_code)    AS country_code,
            MAX(country_name)      AS country_name,   -- any consistent name; MAX is fine
            MAX(date_updated)      AS date_updated,   -- latest date
            SUM(attendees)         AS attendees       -- total across rows
        FROM $t
        GROUP BY UPPER(country_code)
    ";

    return $wpdb->get_results($sql, ARRAY_A);
}

    // Schema/data migrations (no-op for now)
    public static function maybe_upgrade($from, $to) {
        // Example:
        // if (version_compare((string)$from, '1.1.0', '<')) {
        //     // dbDelta() with new columns / indexes...
        // }
        return true;
    }
}
