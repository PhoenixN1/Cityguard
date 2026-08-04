document.addEventListener('DOMContentLoaded', function () {
    var map, markers = L.markerClusterGroup({ spiderfyOnMaxZoom: true, showCoverageOnHover: false, zoomToBoundsOnClick: true, maxClusterRadius: 50 }), allMarkers = [];
    var defaultCenter = [33.9716, -6.8498], defaultZoom = 6;
    function initMap() {
        map = L.map('map').setView(defaultCenter, defaultZoom);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors', maxZoom: 19 }).addTo(map);
        loadRapports();
        if (latFocus !== null && lngFocus !== null) {
            map.setView([latFocus, lngFocus], 15);
            setTimeout(function () {
                allMarkers.forEach(function (m) {
                    if (Math.abs(m.marker.getLatLng().lat - latFocus) < 0.0001 && Math.abs(m.marker.getLatLng().lng - lngFocus) < 0.0001) { m.marker.openPopup() }
                });
            }, 500);
        }
    }
    function getCP(p) { var c = { 'critique': '#F5426C', 'haute': '#ff9500', 'moyenne': '#ffc700', 'faible': '#32d583' }; return c[p] || '#18E0F5' }
    function getCS(s) { var c = { 'en_attente': '#ff9500', 'en_cours': '#1e90ff', 'resolu': '#32d583' }; return c[s] || '#1a4d6e' }
    function getIS(s) { var i = { 'en_attente': 'fa-clock', 'en_cours': 'fa-spinner', 'resolu': 'fa-check-circle' }; return i[s] || 'fa-question' }
    function getPI(p) { var i = { 'critique': '🔴', 'haute': '🟠', 'moyenne': '🟡', 'faible': '🟢' }; return i[p] || '⚪' }
    function formatDate(ds) { var d = new Date(ds); return d.toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' }) }
    function tempsEcoule(ds) { var dc = new Date(ds), m = new Date(), diff = Math.floor((m - dc) / 1000), j = Math.floor(diff / 86400), h = Math.floor((diff % 86400) / 3600), mi = Math.floor((diff % 3600) / 60); if (j > 0) return 'Il y a ' + j + ' jour' + (j > 1 ? 's' : ''); if (h > 0) return 'Il y a ' + h + ' heure' + (h > 1 ? 's' : ''); return 'Il y a ' + mi + ' minute' + (mi > 1 ? 's' : '') }
    function createIcon(p) { var c = getCP(p); return L.divIcon({ className: 'custom-marker', html: '<div style="position:relative;width:30px;height:40px"><i class="fas fa-map-marker-alt" style="font-size:2.5rem;color:' + c + ';filter:drop-shadow(0 2px 4px rgba(0,0,0,0.5))"></i></div>', iconSize: [30, 40], iconAnchor: [15, 40], popupAnchor: [0, -40] }) }
    function createPopup(r) {
        return '<div class="popup-header"><div class="popup-title">' + r.titre + '</div><div class="popup-meta"><span><i class="fas fa-calendar"></i> ' + formatDate(r.date_creation) + '</span></div><div class="popup-meta" style="margin-top:.25rem"><span>' + tempsEcoule(r.date_creation) + '</span></div></div><div class="popup-body"><div class="popup-info-item"><i class="fas fa-tag"></i><span><strong>Categorie:</strong> ' + r.categorie_id + '</span></div><div class="popup-info-item"><i class="fas fa-exclamation-triangle"></i><span><strong>Priorite:</strong> <span class="badge" style="background:' + getCP(r.priorite) + '">' + getPI(r.priorite) + ' ' + r.priorite.toUpperCase() + '</span></span></div><div class="popup-info-item"><i class="fas fa-tasks"></i><span><strong>Statut:</strong> <span class="badge" style="background:' + getCS(r.statut) + '"><i class="fas ' + getIS(r.statut) + '"></i> ' + r.statut.replace('_', ' ').toUpperCase() + '</span></span></div>' + (r.nom ? '<div class="popup-info-item"><i class="fas fa-user"></i><span><strong>Signale par:</strong> ' + r.nom + '</span></div>' : '') + '<div class="popup-description"><i class="fas fa-align-left"></i> ' + (r.description ? r.description.substring(0, 150) : '') + (r.description && r.description.length > 150 ? '...' : '') + '</div></div><div class="popup-footer"><a href="Cityguard-admin-rapports.php#rapport-' + r.id + '" class="btn-voir-details"><i class="fas fa-eye"></i> Voir les details complets</a></div>';
    }
    function loadRapports() {
        markers.clearLayers(); allMarkers = [];
        rapportsData.forEach(function (r) {
            var lat = parseFloat(r.latitude), lng = parseFloat(r.longitude);
            if (!isNaN(lat) && !isNaN(lng)) {
                var marker = L.marker([lat, lng], { icon: createIcon(r.priorite) });
                marker.bindPopup(createPopup(r), { maxWidth: 350, className: 'custom-popup' });
                allMarkers.push({ marker: marker, data: r });
                markers.addLayer(marker);
            }
        });
        map.addLayer(markers);
        updateCount();
    }
    function applyFilters() {
        var ps = Array.from(document.querySelectorAll('.filter-priorite:checked')).map(function (cb) { return cb.value });
        var ss = Array.from(document.querySelectorAll('.filter-statut:checked')).map(function (cb) { return cb.value });
        var cs = Array.from(document.querySelectorAll('.filter-categorie:checked')).map(function (cb) { return cb.value });
        markers.clearLayers(); var v = 0;
        allMarkers.forEach(function (m) {
            var r = m.data;
            if (ps.includes(r.priorite) && ss.includes(r.statut) && cs.includes(r.categorie_id)) { markers.addLayer(m.marker); v++ }
        });
        document.getElementById('totalRapportsCarte').textContent = v;
    }
    function updateCount() { document.getElementById('totalRapportsCarte').textContent = allMarkers.length }
    document.querySelectorAll('.filter-priorite,.filter-statut,.filter-categorie').forEach(function (cb) { cb.addEventListener('change', applyFilters) });
    document.getElementById('btnResetFilters').addEventListener('click', function () {
        document.querySelectorAll('.filter-priorite,.filter-statut,.filter-categorie').forEach(function (cb) { cb.checked = true });
        applyFilters();
    });
    document.getElementById('btnRecenterMap').addEventListener('click', function () {
        if (allMarkers.length > 0) { var g = new L.featureGroup(allMarkers.map(function (m) { return m.marker })); map.fitBounds(g.getBounds().pad(0.1)) } else { map.setView(defaultCenter, defaultZoom) }
    });
    document.getElementById('btnShowAll').addEventListener('click', function () {
        document.querySelectorAll('.filter-priorite,.filter-statut,.filter-categorie').forEach(function (cb) { cb.checked = true });
        applyFilters();
        if (allMarkers.length > 0) { var g = new L.featureGroup(allMarkers.map(function (m) { return m.marker })); map.fitBounds(g.getBounds().pad(0.1)) }
    });
    initMap();
});
function toggleMenu() { document.getElementById("sidebar").classList.toggle("active") }
document.addEventListener('click', function (e) {
    var s = document.getElementById('sidebar'), b = document.querySelector('.menu-btn');
    if (window.innerWidth <= 900 && s.classList.contains('active')) { if (!s.contains(e.target) && !b.contains(e.target)) s.classList.remove('active') }
});
function tickClock() {
    var n = new Date(), h = String(n.getHours()).padStart(2, '0'), m = String(n.getMinutes()).padStart(2, '0'), s = String(n.getSeconds()).padStart(2, '0');
    document.getElementById('clock').textContent = h + ':' + m + ':' + s;
}
tickClock(); setInterval(tickClock, 1000);