
let map, routeLayer, departMarker, arriveeMarker;
let incidentMarkers = [];
let pickingMode = null;

const iconDepart = L.divIcon({
    className: '',
    html: '<div style="width:20px;height:20px;background:#33D69F;border-radius:50%;border:3px solid #050B11;box-shadow:0 0 10px rgba(51,214,159,.7);"></div>',
    iconSize: [20, 20], iconAnchor: [10, 10]
});
const iconArrivee = L.divIcon({
    className: '',
    html: '<div style="width:20px;height:20px;background:#F5426C;border-radius:50%;border:3px solid #050B11;box-shadow:0 0 10px rgba(245,66,108,.7);"></div>',
    iconSize: [20, 20], iconAnchor: [10, 10]
});
const iconIncident = L.divIcon({
    className: '',
    html: '<div style="width:14px;height:14px;background:#F5A623;border-radius:50%;border:2px solid #050B11;box-shadow:0 0 6px rgba(245,166,35,.7);"></div>',
    iconSize: [14, 14], iconAnchor: [7, 7]
});
const iconIncidentOnRoute = L.divIcon({
    className: '',
    html: '<div style="width:20px;height:20px;background:#F5426C;border-radius:50%;border:3px solid #F5A623;box-shadow:0 0 10px rgba(245,66,108,.8);"></div>',
    iconSize: [20, 20], iconAnchor: [10, 10]
});

function escHtml(str) {
    const d = document.createElement('div');
    d.textContent = str === null || str === undefined ? '' : str;
    return d.innerHTML;
}

function formatStatut(s) {
    if (s === 'en_attente') return 'En attente';
    if (s === 'en_cours') return 'En cours';
    return s || '';
}

function formatDuree(seconds) {
    const totalMin = Math.round(seconds / 60);
    if (totalMin < 60) return totalMin + ' min';
    const h = Math.floor(totalMin / 60);
    const m = totalMin % 60;
    return h + 'h' + (m > 0 ? ' ' + m + ' min' : '');
}

function formatDistance(meters) {
    if (meters < 1000) return Math.round(meters) + ' m';
    return (meters / 1000).toFixed(1) + ' km';
}

function haversineDist(lat1, lng1, lat2, lng2) {
    const R = 6371;
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLng = (lng2 - lng1) * Math.PI / 180;
    const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
        Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
        Math.sin(dLng / 2) * Math.sin(dLng / 2);
    return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
}

function pointToSegmentDistKm(pLat, pLng, aLat, aLng, bLat, bLng) {
    const dx = bLat - aLat, dy = bLng - aLng;
    const lenSq = dx * dx + dy * dy;
    if (lenSq === 0) return haversineDist(pLat, pLng, aLat, aLng);
    let t = ((pLat - aLat) * dx + (pLng - aLng) * dy) / lenSq;
    t = Math.max(0, Math.min(1, t));
    return haversineDist(pLat, pLng, aLat + t * dx, aLng + t * dy);
}

const DETECTION_RADIUS_KM = 0.2;

function incidentsNearRoute(coords) {
    const near = [];
    INCIDENTS.forEach(function (inc) {
        if (!inc.latitude || !inc.longitude) return;
        const iLat = parseFloat(inc.latitude);
        const iLng = parseFloat(inc.longitude);
        for (let i = 0; i < coords.length - 1; i++) {
            const dist = pointToSegmentDistKm(
                iLat, iLng,
                coords[i][0], coords[i][1],
                coords[i + 1][0], coords[i + 1][1]
            );
            if (dist < DETECTION_RADIUS_KM) {
                near.push(inc);
                break;
            }
        }
    });
    return near;
}

async function fetchRouteOSRM(sLat, sLng, eLat, eLng, alternatives) {
    const url = 'https://router.project-osrm.org/route/v1/driving/' +
        sLng.toFixed(6) + ',' + sLat.toFixed(6) + ';' +
        eLng.toFixed(6) + ',' + eLat.toFixed(6) +
        '?overview=full&geometries=geojson&steps=false' +
        (alternatives ? '&alternatives=3' : '');

    const resp = await fetch(url);
    if (!resp.ok) throw new Error('OSRM HTTP ' + resp.status);
    const data = await resp.json();
    if (!data.routes || data.routes.length === 0) throw new Error('Aucune route trouvée');
    return data.routes;
}

function geoToLeaflet(route) {
    return route.geometry.coordinates.map(c => [c[1], c[0]]);
}

document.addEventListener('DOMContentLoaded', function () {
    let center = [33.8935, -5.5473];
    if (INCIDENTS.length > 0 && INCIDENTS[0].latitude) {
        center = [parseFloat(INCIDENTS[0].latitude), parseFloat(INCIDENTS[0].longitude)];
    }

    map = L.map('map').setView(center, 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '© OpenStreetMap contributors'
    }).addTo(map);
    setTimeout(function () { map.invalidateSize(); }, 300);
    setTimeout(function () { map.invalidateSize(); }, 1000);
    window.addEventListener('load', function () { map.invalidateSize(); });

    INCIDENTS.forEach(function (inc) {
        if (!inc.latitude || !inc.longitude) return;
        const m = L.marker([parseFloat(inc.latitude), parseFloat(inc.longitude)], { icon: iconIncident }).addTo(map);
        m.bindPopup(
            '<div style="min-width:170px;">' +
            '<strong>' + escHtml(inc.titre || 'Incident') + '</strong><br>' +
            '<small style="color:var(--muted)">' + escHtml(inc.categorie_id || '') + '</small><br>' +
            '<span style="color:#F5A623;font-weight:bold;">' + formatStatut(inc.statut) + '</span>' +
            '</div>'
        );
        incidentMarkers.push({ marker: m, inc: inc });
    });

    renderIncidentsList();

    map.on('click', function (e) {
        if (!pickingMode) return;
        const lat = e.latlng.lat;
        const lng = e.latlng.lng;
        if (pickingMode === 'depart') {
            setDepart(lat, lng, lat.toFixed(5) + ', ' + lng.toFixed(5));
        } else {
            setArrivee(lat, lng, lat.toFixed(5) + ', ' + lng.toFixed(5));
        }
        pickingMode = null;
        document.getElementById('hintDepart').classList.remove('show');
        document.getElementById('hintArrivee').classList.remove('show');
        map.getContainer().style.cursor = '';
    });
});

async function calculateRoute() {
    const sLat = parseFloat(document.getElementById('departLat').value);
    const sLng = parseFloat(document.getElementById('departLng').value);
    const eLat = parseFloat(document.getElementById('arriveeLat').value);
    const eLng = parseFloat(document.getElementById('arriveeLng').value);

    if ([sLat, sLng, eLat, eLng].some(v => Number.isNaN(v))) {
        showAlert('error', 'Veuillez définir un départ et une arrivée valides.');
        return;
    }

    setLoading(true);
    clearRoutes();
    document.getElementById('resultCard').classList.remove('show');
    document.getElementById('alertBox').classList.remove('show');
    document.getElementById('navBtns').style.display = 'none';

    try {
        // On demande plusieurs itinéraires alternatifs à OSRM : c'est ce qui
        // permet de "changer le trajet" automatiquement quand la route la
        // plus directe traverse un incident signalé.
        const routes = await fetchRouteOSRM(sLat, sLng, eLat, eLng, true);

        let bestRoute = null, bestCoords = null, bestScore = Infinity, bestIncidents = [];

        routes.forEach(function (route) {
            const coords = geoToLeaflet(route);
            const near = incidentsNearRoute(coords);
            // Chaque incident pèse beaucoup plus lourd que la durée : un
            // trajet plus long mais propre est toujours préféré à un trajet
            // rapide qui passe par un incident.
            const score = near.length * 10000 + route.duration;
            if (score < bestScore) {
                bestScore = score;
                bestRoute = route;
                bestCoords = coords;
                bestIncidents = near;
            }
        });

        const isClean = bestIncidents.length === 0;
        routeLayer = L.polyline(bestCoords, {
            color: isClean ? '#33D69F' : '#F5A623',
            weight: 5,
            opacity: 0.9,
            lineJoin: 'round'
        }).addTo(map);

        highlightIncidentsOnRoute(bestIncidents);
        map.fitBounds(routeLayer.getBounds(), { padding: [50, 50] });

        document.getElementById('resDistance').textContent = formatDistance(bestRoute.distance);
        document.getElementById('resDuree').textContent = formatDuree(bestRoute.duration);
        document.getElementById('resIncidents').textContent = bestIncidents.length > 0
            ? bestIncidents.length + ' incident(s) sur ce trajet'
            : 'Aucun incident ✓';
        document.getElementById('resIncidents').className = 'result-value ' + (bestIncidents.length > 0 ? 'warning' : 'good');
        document.getElementById('resultCard').classList.add('show');

        updateNavLinks(sLat, sLng, eLat, eLng);

        const altCount = routes.length;
        if (isClean) {
            showAlert('success',
                '<i class="fas fa-check-circle"></i> <strong>Trajet optimal</strong><br>' +
                'Aucun incident détecté. Parmi ' + altCount + ' itinéraire(s) analysé(s), ce trajet est le plus rapide et le plus sûr.');
        } else if (altCount > 1) {
            showAlert('warning',
                '<i class="fas fa-exclamation-triangle"></i> <strong>Trajet ajusté</strong><br>' +
                bestIncidents.length + ' incident(s) restant(s), impossible à éviter complètement parmi les ' + altCount + ' itinéraires disponibles.<br>' +
                'Soyez prudent : ' + bestIncidents.map(i => escHtml(i.titre || 'Incident')).join(', ') + '.');
        } else {
            showAlert('warning',
                '<i class="fas fa-exclamation-triangle"></i> <strong>Attention</strong><br>' +
                'Incident(s) détecté(s) sur votre route : ' + bestIncidents.map(i => escHtml(i.titre || 'Incident')).join(', ') + '.<br>' +
                'Aucune alternative sans incident n\'est disponible pour le moment.');
        }

    } catch (err) {
        showAlert('error',
            '<i class="fas fa-times-circle"></i> <strong>Erreur de calcul</strong><br>' +
            'Impossible de calculer le trajet. Vérifiez votre connexion internet.<br>' +
            '<small>' + escHtml(err.message) + '</small>');
    }

    setLoading(false);
}

function setLoading(on) {
    document.getElementById('loadingOverlay').classList.toggle('show', on);
}

function clearRoutes() {
    if (routeLayer) { map.removeLayer(routeLayer); routeLayer = null; }
    incidentMarkers.forEach(function (im) { im.marker.setIcon(iconIncident); });
}

function highlightIncidentsOnRoute(incList) {
    incList.forEach(function (inc) {
        const found = incidentMarkers.find(im => parseInt(im.inc.id) === parseInt(inc.id));
        if (found) found.marker.setIcon(iconIncidentOnRoute);
    });
}

function showAlert(type, html) {
    const box = document.getElementById('alertBox');
    box.className = 'alert-box show' + (type === 'success' ? ' success' : '');
    box.innerHTML = html;
}

function updateNavLinks(sLat, sLng, eLat, eLng) {
    const gm = 'https://www.google.com/maps/dir/?api=1' +
        '&origin=' + sLat + ',' + sLng +
        '&destination=' + eLat + ',' + eLng +
        '&travelmode=driving';
    const wz = 'https://waze.com/ul?navigate=yes' +
        '&from=ll.' + sLat + '%2C' + sLng +
        '&to=ll.' + eLat + '%2C' + eLng;
    document.getElementById('gmapsLink').href = gm;
    document.getElementById('wazeLink').href = wz;
    document.getElementById('navBtns').style.display = 'flex';
}

function renderIncidentsList() {
    const list = document.getElementById('incidentsList');
    const countEl = document.getElementById('incCount');
    if (!INCIDENTS.length) {
        list.innerHTML = '<div style="color:var(--faint);font-size:.8rem;padding:.5rem 0;">Aucun incident actif.</div>';
        countEl.textContent = '';
        return;
    }
    countEl.textContent = '(' + INCIDENTS.length + ')';
    list.innerHTML = '';
    INCIDENTS.forEach(function (inc) {
        const div = document.createElement('div');
        div.className = 'incident-item';
        div.innerHTML =
            '<div class="inc-title">' + escHtml(inc.titre || 'Sans titre') + '</div>' +
            '<div class="inc-meta">' +
            escHtml(inc.categorie_id || 'N/A') + ' &nbsp;|&nbsp; ' +
            '<span class="status-label status-' + escHtml(inc.statut || '') + '">' + formatStatut(inc.statut) + '</span>' +
            '</div>';
        div.addEventListener('click', function () {
            if (inc.latitude && inc.longitude) {
                map.setView([parseFloat(inc.latitude), parseFloat(inc.longitude)], 16);
                const found = incidentMarkers.find(im => parseInt(im.inc.id) === parseInt(inc.id));
                if (found) found.marker.openPopup();
            }
        });
        list.appendChild(div);
    });
}

function startPickDepart() {
    pickingMode = 'depart';
    document.getElementById('hintDepart').classList.add('show');
    document.getElementById('hintArrivee').classList.remove('show');
    map.getContainer().style.cursor = 'crosshair';
    map.getContainer().scrollIntoView({ behavior: 'smooth', block: 'center' });
    setTimeout(() => map.invalidateSize(), 350);
}

function startPickArrivee() {
    pickingMode = 'arrivee';
    document.getElementById('hintArrivee').classList.add('show');
    document.getElementById('hintDepart').classList.remove('show');
    map.getContainer().style.cursor = 'crosshair';
    map.getContainer().scrollIntoView({ behavior: 'smooth', block: 'center' });
    
    setTimeout(() => map.invalidateSize(), 350);
}

function setDepart(lat, lng, label) {
    document.getElementById('departLat').value = lat;
    document.getElementById('departLng').value = lng;
    document.getElementById('departLabel').value = label;
    if (departMarker) map.removeLayer(departMarker);
    departMarker = L.marker([lat, lng], { icon: iconDepart }).addTo(map);
    departMarker.bindPopup('<strong style="color:#33D69F"><i class="fas fa-circle"></i> Départ</strong>').openPopup();
    checkReady();
}

function setArrivee(lat, lng, label) {
    document.getElementById('arriveeLat').value = lat;
    document.getElementById('arriveeLng').value = lng;
    document.getElementById('arriveeLabel').value = label;
    if (arriveeMarker) map.removeLayer(arriveeMarker);
    arriveeMarker = L.marker([lat, lng], { icon: iconArrivee }).addTo(map);
    arriveeMarker.bindPopup('<strong style="color:#F5426C"><i class="fas fa-map-marker-alt"></i> Arrivée</strong>').openPopup();
    checkReady();
}

function checkReady() {
    const ready = document.getElementById('departLat').value && document.getElementById('arriveeLat').value;
    document.getElementById('calculateBtn').disabled = !ready;
}

function useMyLocation() {
    if (!navigator.geolocation) {
        alert('La géolocalisation n\'est pas supportée par votre navigateur.');
        return;
    }
    const btn = document.querySelector('.gps-btn');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    navigator.geolocation.getCurrentPosition(
        function (pos) {
            setDepart(pos.coords.latitude, pos.coords.longitude, 'Ma position GPS');
            map.setView([pos.coords.latitude, pos.coords.longitude], 14);
            btn.innerHTML = '<i class="fas fa-crosshairs"></i>';
        },
        function () {
            alert('Impossible d\'obtenir votre position.');
            btn.innerHTML = '<i class="fas fa-crosshairs"></i>';
        }
    );
}

function toggleMenu() {
    document.getElementById('sidebar').classList.toggle('active');
    if (map) setTimeout(() => map.invalidateSize(), 300);
}

window.addEventListener('resize', function () {
    if (map) setTimeout(() => map.invalidateSize(), 300);
});