Attendance Map (World) — WordPress Plugin
Version: 1.0.0
Built: 2025-11-06T20:11:53.527760Z

Installation
1) Upload the 'attendance-map' folder to wp-content/plugins/
2) Activate 'Attendance Map (World)' in the WordPress Admin → Plugins
3) Go to Tools → Attendance to add/edit/delete entries.
4) Add the shortcode [attendance_map] to any page/post to show the map.

Database
- On activation, the plugin creates a custom table: wp_attendance_entries
  Columns: id, country_code (ISO-2), country_name, date_updated, attendees, created_at, updated_at

Notes
- The included world.geojson is a minimal demo (Canada, USA, Japan as rectangles) so you can test immediately.
  For full global coverage, replace assets/data/world.geojson with a simplified world countries GeoJSON
  that contains ISO_A2 properties (e.g., Natural Earth converted to GeoJSON).
- REST endpoint: /wp-json/attendance/v1/entries — returns the latest row per country.
- Shortcode options:
  [attendance_map height="600px" buckets="5,20,50,100,250" palette="#e6f5ff,#b3e0ff,#66b3ff,#1a8cff,#0059b3" max_bubble="50"]

Security
- Admin UI requires manage_options capability and nonces.
- Inputs are validated and sanitised.


Version management
- Plugin version: 1.0.4
- On activation and on each load, the plugin stores/compares 'attendance_map_version' in wp_options.
- Add migrations in Attendance_DB::maybe_upgrade($from, $to) when schema or data changes are required.


Local Leaflet (since 1.1.5)
- This plugin now loads Leaflet from local files to avoid CDN/firewall issues.
- Upload Leaflet 1.9.4 files to: wp-content/plugins/attendance-map/assets/vendor/leaflet/
  - leaflet.css
  - leaflet.js
- If files are missing, the map box will display a red notice with the path to upload.
