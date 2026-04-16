<?php
session_start();
include('../config.php');
if (!isset($_SESSION['loggedin']) || $_SESSION['user_role'] != 5) { header("location: ../login.php"); exit; }

$uid = $_SESSION['user_id'];

$couriers = mysqli_query($con, "SELECT id, tracking_no, receiver_name, receiver_phone, receiver_address, receiver_city, status, amount, payment_method
    FROM couriers WHERE assigned_delivery_boy=$uid AND status='out_for_delivery'
    ORDER BY created_at ASC");

$deliveries = [];
while ($r = mysqli_fetch_assoc($couriers)) $deliveries[] = $r;

$active_page = 'map'; $sidebar_depth = '../';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Route Map - FASTER</title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.10.0/css/all.min.css" rel="stylesheet">
<link href="../css/dashboard.css" rel="stylesheet">
<link href="../css/responsive.css" rel="stylesheet">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
<style>
#map { height: 460px; border-radius: 10px; border: 1px solid var(--border); }
@media(min-width:900px){ #map { height: 540px; } }
.map-grid { display:grid; grid-template-columns:1fr; gap:16px; }
@media(min-width:900px){ .map-grid { grid-template-columns:1fr 300px; } }
.stop-card { background:var(--bg-card); border:1px solid var(--border); border-radius:10px; padding:12px 14px; margin-bottom:8px; display:flex; align-items:center; gap:10px; cursor:pointer; transition:border-color .2s; }
.stop-card:hover, .stop-card.active { border-color:var(--orange); }
.stop-num { width:30px; height:30px; border-radius:50%; color:#fff; font-weight:700; font-size:13px; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.leaflet-popup-content-wrapper { background:#1c2128; border:1px solid #30363d; color:#e6edf3; border-radius:10px; }
.leaflet-popup-tip { background:#1c2128; }
.dir-step { display:flex; align-items:center; gap:8px; padding:5px 0; border-bottom:1px solid rgba(255,255,255,.05); font-size:12px; }
</style>
</head>
<body>
<?php include('../includes/sidebar.php'); ?>
<div class="ds-main">
    <div class="ds-topbar">
        <p class="page-title"><i class="fa fa-map-marked-alt" style="color:var(--orange);margin-right:8px;"></i>Route Map</p>
        <div class="topbar-right">
            <a href="my_deliveries.php" class="btn-ds-outline btn-ds-sm"><i class="fa fa-list"></i> Deliveries</a>
            <a href="../logout.php" class="btn-icon"><i class="fa fa-sign-out-alt"></i></a>
        </div>
    </div>
    <div class="ds-content">

    <?php if (empty($deliveries)): ?>
        <div class="ds-alert ds-alert-info"><i class="fa fa-info-circle mr-2"></i>No active deliveries (Out for Delivery) to show on map.</div>
    <?php else: ?>

        <!-- Action Bar -->
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;align-items:center;">
            <button onclick="locateMe()" class="btn-ds-outline btn-ds-sm" id="locBtn"><i class="fa fa-crosshairs"></i> My Location</button>
            <button onclick="optimizeAndRoute()" class="btn-ds-primary btn-ds-sm"><i class="fa fa-route"></i> Optimize + Directions</button>
            <button onclick="getDirections()" class="btn-ds-outline btn-ds-sm" style="color:var(--success);border-color:var(--success);"><i class="fa fa-directions"></i> Directions Only</button>
            <span id="mapStatus" style="font-size:12px;color:var(--text-muted);margin-left:4px;"></span>
        </div>

        <div class="map-grid">
            <!-- Map + Directions -->
            <div>
                <div class="ds-card" style="margin-bottom:16px;">
                    <div style="padding:14px;">
                        <div id="map"></div>
                    </div>
                </div>

                <!-- Directions Panel -->
                <div class="ds-card" id="directionsCard" style="display:none;">
                    <div class="ds-card-header">
                        <h6><i class="fa fa-directions" style="color:var(--success);margin-right:8px;"></i>Turn-by-Turn Directions</h6>
                        <button onclick="document.getElementById('directionsCard').style.display='none'" class="btn-ds-outline btn-ds-sm"><i class="fa fa-times"></i></button>
                    </div>
                    <div id="directionsList" style="padding:14px;max-height:320px;overflow-y:auto;font-size:12px;color:var(--text-muted);"></div>
                </div>
            </div>

            <!-- Stop List + Legend -->
            <div>
                <div class="ds-card" style="margin-bottom:16px;">
                    <div class="ds-card-header">
                        <h6><i class="fa fa-list-ol" style="color:var(--orange);margin-right:8px;"></i>Stops (<?= count($deliveries) ?>)</h6>
                    </div>
                    <div class="ds-card-body" id="stopList">
                        <div style="text-align:center;padding:20px;color:var(--text-muted);"><i class="fa fa-spinner fa-spin"></i> Locating...</div>
                    </div>
                </div>
                <div class="ds-card">
                    <div class="ds-card-header"><h6>Legend</h6></div>
                    <div class="ds-card-body" style="font-size:12px;display:flex;flex-direction:column;gap:6px;">
                        <div style="display:flex;align-items:center;gap:8px;"><span style="width:13px;height:13px;background:#2f81f7;border-radius:50%;display:inline-block;"></span> Your Location</div>
                        <div style="display:flex;align-items:center;gap:8px;"><span style="width:13px;height:13px;background:#ffa657;border-radius:50%;display:inline-block;"></span> Delivery Stop</div>
                        <div style="display:flex;align-items:center;gap:8px;"><span style="width:30px;height:3px;background:#ffa657;display:inline-block;border-radius:2px;"></span> Route</div>
                    </div>
                </div>
            </div>
        </div>

    <?php endif; ?>
    </div>
    <div class="ds-footer">&copy; <?= date('Y') ?> FASTER Courier Management.</div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const deliveries = <?= json_encode($deliveries) ?>;
let map, myMarker, myLatLng = null;
let markers = [], polylines = [], geocoded = [];

map = L.map('map').setView([30.3753, 69.3451], 6);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap' }).addTo(map);

function setStatus(msg, color) {
    document.getElementById('mapStatus').innerHTML = `<span style="color:${color||'var(--text-muted)'};">${msg}</span>`;
}

function makeIcon(color, num) {
    return L.divIcon({
        html: `<div style="background:${color};color:#fff;width:30px;height:30px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;border:2px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,.5);">${num}</div>`,
        iconSize:[30,30], iconAnchor:[15,15], popupAnchor:[0,-15], className:''
    });
}

function myIcon() {
    return L.divIcon({
        html: '<div style="background:#2f81f7;color:#fff;width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:16px;border:3px solid #fff;box-shadow:0 2px 8px rgba(0,0,0,.5);"><i class="fa fa-motorcycle"></i></div>',
        iconSize:[36,36], iconAnchor:[18,18], className:''
    });
}

function clearPolylines() { polylines.forEach(p => map.removeLayer(p)); polylines = []; }
function clearMarkers()   { markers.forEach(m => map.removeLayer(m)); markers = []; }

async function geocodeAddress(address, city) {
    // Use full address + city + Pakistan for better accuracy
    const q = encodeURIComponent([address, city, 'Pakistan'].filter(Boolean).join(', '));
    try {
        const res = await fetch(`https://nominatim.openstreetmap.org/search?q=${q}&format=json&limit=1&countrycodes=pk`, { headers:{'Accept-Language':'en'} });
        const data = await res.json();
        if (data.length) return [parseFloat(data[0].lat), parseFloat(data[0].lon)];
        // Fallback: city only
        const q2 = encodeURIComponent([city, 'Pakistan'].filter(Boolean).join(', '));
        const res2 = await fetch(`https://nominatim.openstreetmap.org/search?q=${q2}&format=json&limit=1&countrycodes=pk`, { headers:{'Accept-Language':'en'} });
        const data2 = await res2.json();
        if (data2.length) return [parseFloat(data2[0].lat), parseFloat(data2[0].lon)];
    } catch(e) {}
    return null;
}

function nearestNeighbor(stops, origin) {
    if (!origin || stops.length === 0) return stops;
    let rem = [...stops], sorted = [], cur = origin;
    while (rem.length) {
        let best = null, bestD = Infinity, bestI = 0;
        rem.forEach((s,i) => {
            if (!s.latlng) return;
            const d = (s.latlng[0]-cur[0])**2 + (s.latlng[1]-cur[1])**2;
            if (d < bestD) { bestD=d; best=s; bestI=i; }
        });
        if (!best) { sorted = sorted.concat(rem); break; }
        sorted.push(best); cur = best.latlng; rem.splice(bestI,1);
    }
    return sorted;
}

function renderStops(stops) {
    clearMarkers();
    clearPolylines();
    const stopList = document.getElementById('stopList');
    stopList.innerHTML = '';
    const bounds = [];
    if (myLatLng) bounds.push(myLatLng);

    stops.forEach((s, i) => {
        if (!s.latlng) return;
        const marker = L.marker(s.latlng, { icon: makeIcon('#ffa657', i+1) }).addTo(map);
        marker.bindPopup(`
            <div style="min-width:190px;">
                <div style="font-weight:700;color:#ffa657;margin-bottom:6px;">#${i+1} — ${s.tracking_no}</div>
                <div style="font-size:13px;font-weight:600;">${s.receiver_name}</div>
                <div style="font-size:12px;color:#8b949e;">${s.receiver_city||''}</div>
                <div style="font-size:11px;color:#8b949e;margin-top:4px;">${s.receiver_address.substring(0,70)}</div>
                <div style="margin-top:8px;display:flex;align-items:center;justify-content:space-between;">
                    <span style="font-weight:700;color:#3fb950;">Rs. ${parseInt(s.amount).toLocaleString()}</span>
                    ${s.payment_method==='cod'?'<span style="background:rgba(210,153,34,.2);color:#d29922;padding:2px 8px;border-radius:10px;font-size:11px;">COD</span>':''}
                </div>
                <div style="margin-top:8px;display:flex;gap:8px;">
                    <a href="tel:${s.receiver_phone}" style="color:#2f81f7;font-size:12px;"><i class="fa fa-phone mr-1"></i>${s.receiver_phone}</a>
                    <a href="https://www.google.com/maps/dir/?api=1&destination=${s.latlng[0]},${s.latlng[1]}" target="_blank" style="color:#ffa657;font-size:12px;"><i class="fa fa-external-link-alt mr-1"></i>Google Maps</a>
                </div>
            </div>
        `);
        markers.push(marker);
        bounds.push(s.latlng);

        const card = document.createElement('div');
        card.className = 'stop-card';
        card.id = 'stop-'+i;
        card.innerHTML = `
            <div class="stop-num" style="background:#ffa657;">${i+1}</div>
            <div style="flex:1;min-width:0;">
                <div style="font-size:11px;font-weight:700;color:var(--accent);">${s.tracking_no}</div>
                <div style="font-size:13px;color:var(--text-primary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${s.receiver_name}</div>
                <div style="font-size:11px;color:var(--text-muted);">${s.receiver_city||''}</div>
            </div>
            <div style="display:flex;flex-direction:column;align-items:flex-end;gap:3px;">
                <span style="font-size:12px;font-weight:700;color:var(--success);">Rs.${parseInt(s.amount).toLocaleString()}</span>
                ${s.payment_method==='cod'?'<span style="font-size:10px;color:var(--warning);">COD</span>':''}
                <a href="https://www.google.com/maps/dir/?api=1&destination=${s.latlng[0]},${s.latlng[1]}" target="_blank" style="font-size:10px;color:var(--accent);" onclick="event.stopPropagation()"><i class="fa fa-external-link-alt"></i> Maps</a>
            </div>
        `;
        card.onclick = () => {
            document.querySelectorAll('.stop-card').forEach(c => c.classList.remove('active'));
            card.classList.add('active');
            map.setView(s.latlng, 15); marker.openPopup();
        };
        stopList.appendChild(card);
    });

    if (bounds.length > 1) map.fitBounds(bounds, { padding:[40,40] });
    else if (bounds.length === 1) map.setView(bounds[0], 13);

    // Simple dashed line between stops (replaced by OSRM line when directions loaded)
    const pts = stops.filter(s => s.latlng).map(s => s.latlng);
    if (myLatLng && pts.length) pts.unshift(myLatLng);
    if (pts.length > 1) {
        const pl = L.polyline(pts, { color:'#ffa657', weight:2, opacity:0.5, dashArray:'6,5' }).addTo(map);
        polylines.push(pl);
    }
}

async function loadAndRender() {
    setStatus('<i class="fa fa-spinner fa-spin"></i> Geocoding addresses...', 'var(--text-muted)');
    const results = [];
    for (const d of deliveries) {
        const latlng = await geocodeAddress(d.receiver_address, d.receiver_city);
        results.push({ ...d, latlng });
        await new Promise(r => setTimeout(r, 350));
    }
    geocoded = results;
    const found = results.filter(r => r.latlng).length;
    renderStops(geocoded);
    setStatus(`<i class="fa fa-check-circle"></i> ${found}/${results.length} addresses found`, found===results.length?'var(--success)':'var(--warning)');
}

function locateMe(cb) {
    if (!navigator.geolocation) { alert('Geolocation not supported.'); return; }
    document.getElementById('locBtn').innerHTML = '<i class="fa fa-spinner fa-spin"></i> Locating...';
    navigator.geolocation.getCurrentPosition(pos => {
        myLatLng = [pos.coords.latitude, pos.coords.longitude];
        if (myMarker) map.removeLayer(myMarker);
        myMarker = L.marker(myLatLng, { icon: myIcon() }).addTo(map)
            .bindPopup('<strong style="color:#2f81f7;">You are here</strong>').openPopup();
        map.setView(myLatLng, 13);
        document.getElementById('locBtn').innerHTML = '<i class="fa fa-check-circle" style="color:var(--success);"></i> Located';
        if (cb) cb();
    }, () => {
        document.getElementById('locBtn').innerHTML = '<i class="fa fa-crosshairs"></i> My Location';
        alert('Could not get your location.');
        if (cb) cb();
    });
}

async function drawOSRMRoute(waypoints) {
    const coords = waypoints.map(p => p[1]+','+p[0]).join(';');
    const url = `https://router.project-osrm.org/route/v1/driving/${coords}?steps=true&overview=full&geometries=geojson`;
    try {
        const res = await fetch(url);
        const data = await res.json();
        if (!data.routes?.length) return null;
        // Remove old route lines
        clearPolylines();
        const pl = L.geoJSON(data.routes[0].geometry, { style:{ color:'#ffa657', weight:4, opacity:0.9 } }).addTo(map);
        polylines.push(pl);
        map.fitBounds(pl.getBounds(), { padding:[30,30] });
        return data.routes[0];
    } catch(e) { return null; }
}

async function getDirections() {
    const stops = geocoded.filter(s => s.latlng);
    if (!stops.length) { alert('Wait for addresses to load first.'); return; }

    document.getElementById('directionsCard').style.display = 'block';
    document.getElementById('directionsList').innerHTML = '<i class="fa fa-spinner fa-spin"></i> Loading route...';

    const doDirections = async () => {
        const waypoints = myLatLng ? [myLatLng, ...stops.map(s=>s.latlng)] : stops.map(s=>s.latlng);
        const route = await drawOSRMRoute(waypoints);
        if (!route) { document.getElementById('directionsList').innerHTML = '<span style="color:var(--danger);">Could not load route. Check internet.</span>'; return; }

        const totalDist = (route.distance/1000).toFixed(1);
        const totalTime = Math.round(route.duration/60);
        const stepIcons = { 'turn-left':'fa-arrow-left','turn-right':'fa-arrow-right','turn-slight-left':'fa-arrow-left','turn-slight-right':'fa-arrow-right','turn-sharp-left':'fa-arrow-left','turn-sharp-right':'fa-arrow-right','straight':'fa-arrow-up','roundabout':'fa-sync-alt','depart':'fa-map-marker-alt','arrive':'fa-flag-checkered','new name':'fa-arrow-up' };

        let html = `<div style="padding:8px 10px;background:rgba(255,166,87,.1);border-radius:6px;color:var(--orange);font-weight:600;margin-bottom:12px;">
            <i class="fa fa-route mr-1"></i> Total: ${totalDist} km &nbsp;|&nbsp; ~${totalTime} min &nbsp;|&nbsp; ${stops.length} stop(s)
        </div>`;

        route.legs.forEach((leg, li) => {
            const legDist = (leg.distance/1000).toFixed(1);
            const legTime = Math.round(leg.duration/60);
            const destName = stops[li]?.receiver_name || 'End';
            const destCity = stops[li]?.receiver_city || '';
            html += `<div style="padding:7px 0;border-bottom:1px solid var(--border);font-size:11px;font-weight:700;color:var(--orange);display:flex;justify-content:space-between;">
                <span><i class="fa fa-map-pin mr-1"></i> Stop ${li+1}: ${destName} ${destCity?'('+destCity+')':''}</span>
                <span style="font-weight:400;color:var(--text-muted);">${legDist}km ~${legTime}min</span>
            </div>`;
            leg.steps.forEach(step => {
                if (!step.maneuver) return;
                const mKey = step.maneuver.type + (step.maneuver.modifier ? '-'+step.maneuver.modifier.replace(/ /g,'-') : '');
                const icon = stepIcons[mKey] || stepIcons[step.maneuver.type] || 'fa-arrow-up';
                const dist = step.distance > 1000 ? (step.distance/1000).toFixed(1)+'km' : Math.round(step.distance)+'m';
                const name = step.name || step.maneuver.type;
                html += `<div class="dir-step">
                    <i class="fa ${icon}" style="color:var(--text-muted);width:14px;text-align:center;flex-shrink:0;font-size:11px;"></i>
                    <span style="flex:1;">${name}</span>
                    <span style="color:var(--text-muted);white-space:nowrap;">${dist}</span>
                </div>`;
            });
        });

        document.getElementById('directionsList').innerHTML = html;
        setStatus(`<i class="fa fa-directions"></i> Route: ${totalDist}km, ~${totalTime}min`, 'var(--success)');
    };

    if (myLatLng) { doDirections(); }
    else { locateMe(() => doDirections()); }
}

async function optimizeAndRoute() {
    const stops = geocoded.filter(s => s.latlng);
    if (!stops.length) { alert('Wait for addresses to load first.'); return; }
    setStatus('<i class="fa fa-spinner fa-spin"></i> Optimizing...', 'var(--text-muted)');

    const doOptimize = () => {
        const optimized = nearestNeighbor(stops, myLatLng);
        geocoded = geocoded.map(g => {
            const idx = optimized.findIndex(o => o.id === g.id);
            return idx >= 0 ? { ...g, _order: idx } : g;
        }).sort((a,b) => (a._order??999) - (b._order??999));
        renderStops(optimized);
        setStatus('<i class="fa fa-check-circle"></i> Optimized!', 'var(--success)');
        getDirections();
    };

    if (myLatLng) { doOptimize(); }
    else { locateMe(() => doOptimize()); }
}

// Auto-locate + load on page ready
window.addEventListener('load', () => {
    loadAndRender();
    // Auto-locate silently
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(pos => {
            myLatLng = [pos.coords.latitude, pos.coords.longitude];
            if (myMarker) map.removeLayer(myMarker);
            myMarker = L.marker(myLatLng, { icon: myIcon() }).addTo(map)
                .bindPopup('<strong style="color:#2f81f7;">You are here</strong>');
            document.getElementById('locBtn').innerHTML = '<i class="fa fa-check-circle" style="color:var(--success);"></i> Located';
        }, () => {});
    }
});
</script>
</body>
</html>
