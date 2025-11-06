(function () {
  try {
    // Helpers
    function quantize(value, thresholds, palette) {
      for (var i = 0; i < thresholds.length; i++) {
        if (value <= thresholds[i]) return palette[i];
      }
      return palette[palette.length - 1];
    }

    function getMapEl() {
      // Supports one map per page (first .attendance-map)
      return document.querySelector('.attendance-map');
    }

    function getISO2(props) {
      var v = (props && (props.ISO_A2 || props.iso_a2)) || '';
      return String(v).toUpperCase();
    }

    var el = getMapEl();
    if (!el) return;

    if (!window.L) {
      console.error('Leaflet not loaded (window.L missing).');
      return;
    }

    // Basic map
    var map = L.map(el).setView([20, 0], 2);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '© OpenStreetMap'
    }).addTo(map);

    // Pull localized settings
    var buckets = (AttendanceMap && AttendanceMap.buckets) || [5, 20, 50, 100, 250];
    var palette = (AttendanceMap && AttendanceMap.palette) || ['#f0f9e8', '#bae4bc', '#7bccc4', '#43a2ca', '#0868ac'];
    var maxBubble = (AttendanceMap && AttendanceMap.maxBubble) || 20;
    var polygonsOn = !!(AttendanceMap && AttendanceMap.polygons);

    // Fetch data
    Promise.all([
      fetch(AttendanceMap.geoJsonUrl).then(function (r) { return r.json(); }).catch(function () { return { type: 'FeatureCollection', features: [] }; }),
      fetch(AttendanceMap.restUrl).then(function (r) { return r.json(); }).catch(function () { return { data: [] }; }),
      fetch(AttendanceMap.centroidsUrl).then(function (r) { return r.json(); }).catch(function () { return {}; })
    ]).then(function (all) {
      var geo = all[0] || { type: 'FeatureCollection', features: [] };
      var api = all[1] || { data: [] };
      var centroids = all[2] || {};

      var byISO = {};
      var maxAtt = 0;
      (api.data || []).forEach(function (d) {
        var code = String(d.country_code || '').toUpperCase();
        byISO[code] = d;
        if (d.attendees > maxAtt) maxAtt = d.attendees;
      });

      // Choropleth polygons (optional)
      if (polygonsOn && geo && Array.isArray(geo.features) && geo.features.length) {
        var layer = L.geoJSON(geo, {
          style: function (feature) {
            var code = getISO2(feature.properties || {});
            var d = byISO[code];
            var val = d ? d.attendees : 0;
            return {
              stroke: false,          // no borders
              fillOpacity: d ? 0.85 : 0.15,
              fillColor: d ? quantize(val, buckets, palette) : '#f5f5f5'
            };
          },
          onEachFeature: function (feature, lyr) {
            var p = feature.properties || {};
            var code = getISO2(p);
            var meta = byISO[code];
            var name = p.ADMIN || p.name || code || 'Unknown';
            var count = meta ? meta.attendees : 0;
            var date = meta ? meta.date_updated : '—';
            lyr.bindTooltip('<strong>' + name + '</strong><br/>Attendees: ' + count + '<br/>Last update: ' + date);
            lyr.on('click', function () { lyr.openTooltip(); });
          }
        });
        layer.addTo(map);
      }

      // Bubble markers
      (api.data || []).forEach(function (d) {
        var code = String(d.country_code || '').toUpperCase();
        var lat = null, lng = null;

        // Try polygon centroid first
        var match = null;
        if (geo && Array.isArray(geo.features)) {
          for (var i = 0; i < geo.features.length; i++) {
            var f = geo.features[i];
            if (getISO2(f.properties || {}) === code) { match = f; break; }
          }
        }
        if (match) {
          try {
            var tempLayer = L.geoJSON(match);
            var b = tempLayer.getBounds();
            lat = (b.getNorth() + b.getSouth()) / 2;
            lng = (b.getWest() + b.getEast()) / 2;
          } catch (e) {
            // ignore; fallback to centroids
          }
        }

        // Fallback: static centroids
        if ((lat === null || lng === null) && centroids && centroids[code]) {
          var c = centroids[code];
          lat = c[0];
          lng = c[1];
        }

        if (lat === null || lng === null) return;

        var radius = Math.max(3, (Math.log(1 + d.attendees) / Math.log(1 + (maxAtt || 1))) * maxBubble);
        var marker = L.circleMarker([lat, lng], {
          radius: radius,
          weight: 0.5,
          color: '#222',
          fillOpacity: 0.55
        });
        var name = d.country_name || code;
        marker.bindTooltip('<strong>' + name + '</strong><br/>Attendees: ' + d.attendees + '<br/>Last update: ' + d.date_updated);
        marker.addTo(map);
      });
    }).catch(function (e) {
      console.error('AttendanceMap init error', e);
    });
  } catch (e) {
    console.error('AttendanceMap outer error', e);
  }
})();
