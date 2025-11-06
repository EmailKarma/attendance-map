<?php
if (!defined('ABSPATH')) exit;

class Attendance_Frontend {
    public static function init() {
        add_shortcode('attendance_map', [__CLASS__, 'shortcode']);
        add_action('wp_enqueue_scripts', [__CLASS__, 'register_assets']);
    }

    public static function register_assets() {
        // Leaflet core
        wp_register_style('leaflet', ATTENDANCE_MAP_URL . 'assets/vendor/leaflet/leaflet.css', [], '1.9.4');
        wp_register_script('leaflet', ATTENDANCE_MAP_URL . 'assets/vendor/leaflet/leaflet.js', [], '1.9.4', true);
        // Our map script
        wp_register_script('attendance-map', ATTENDANCE_MAP_URL . 'assets/js/map.js', ['leaflet'], ATTENDANCE_MAP_VERSION, true);
        wp_register_style('attendance-map', ATTENDANCE_MAP_URL . 'assets/css/map.css', [], ATTENDANCE_MAP_VERSION);
    }

    public static function shortcode($atts) {
        $atts = shortcode_atts(array(
            'height'     => '520px',
            'max_bubble' => 20,
            'buckets'    => '5,20,50,100,250',
            'palette'    => '#f0f9e8,#bae4bc,#7bccc4,#43a2ca,#0868ac',
            'polygons'   => 'off'
        ), $atts, 'attendance_map');

        wp_enqueue_style('leaflet');
        wp_enqueue_style('attendance-map');
        wp_enqueue_script('leaflet');
        wp_enqueue_script('attendance-map');

        $palette  = array_map('trim', explode(',', $atts['palette']));
        wp_add_inline_script('attendance-map', '(function(){try{console.log("AttendanceMap localized:", typeof AttendanceMap);}catch(e){} if(!window.L){var el=document.querySelector(".attendance-map"); if(el){el.innerHTML = "<div style=\\"padding:12px;border:1px solid #ddd;border-radius:8px;background:#fff0f0;color:#900\\"><strong>Leaflet not found.</strong><br>Upload <code>leaflet.css</code> and <code>leaflet.js</code> to <code>wp-content/plugins/attendance-map/assets/vendor/leaflet/</code>.</div>";} console.error("Leaflet missing - local files not present.");}})();');
        $buckets  = array_map('intval', explode(',', $atts['buckets']));
        wp_add_inline_script('attendance-map', '(function(){try{console.log("AttendanceMap localized:", typeof AttendanceMap);}catch(e){} if(!window.L){var el=document.querySelector(".attendance-map"); if(el){el.innerHTML = "<div style=\\"padding:12px;border:1px solid #ddd;border-radius:8px;background:#fff0f0;color:#900\\"><strong>Leaflet not found.</strong><br>Upload <code>leaflet.css</code> and <code>leaflet.js</code> to <code>wp-content/plugins/attendance-map/assets/vendor/leaflet/</code>.</div>";} console.error("Leaflet missing - local files not present.");}})();');
        $maxBubble = intval($atts['max_bubble']);
        $showPolygons = ($atts['polygons'] === 'on');

        wp_localize_script('attendance-map', 'AttendanceMap', array(
            'restUrl'     => esc_url_raw(get_rest_url(null, 'attendance/v1/entries')),
            'geoJsonUrl'  => ATTENDANCE_MAP_URL . 'assets/data/world.geojson',
            'centroidsUrl'=> ATTENDANCE_MAP_URL . 'assets/data/centroids.json',
            'palette'     => $palette,
            'buckets'     => $buckets,
            'maxBubble'   => $maxBubble,
            'polygons'    => $showPolygons
        ));

        wp_add_inline_script(
            'attendance-map',
            'try{console.log("AttendanceMap localized:", typeof AttendanceMap);}catch(e){} if(!window.L){console.error("Leaflet missing");}'
        );

        $id = 'attendance-map-' . wp_generate_password(6, false, false);
        $height = esc_attr($atts['height']);
        return '<div class="attendance-map-wrap"><div id="'.esc_attr($id).'" class="attendance-map" style="height:'.$height.'"></div></div>';
    }
}
