
document.getElementById('dateIncident').value = new Date().toISOString().split('T')[0];

document.getElementById('media').addEventListener('change', function () {
    const files = this.files;
    const el = document.getElementById('selectedFiles');
    if (files.length > 0) {
        el.innerHTML = '<i class="fas fa-paperclip"></i> ' + Array.from(files).map(f => f.name).join(', ');
        el.classList.add('show');
    } else {
        el.classList.remove('show');
    }
});

function toggleMenu() {
    document.getElementById('sidebar').classList.toggle('active');
    document.getElementById('overlay').classList.toggle('active');
}

function closeMenu() {
    document.getElementById('sidebar').classList.remove('active');
    document.getElementById('overlay').classList.remove('active');
}

window.addEventListener('resize', () => { if (window.innerWidth > 900) closeMenu(); });

let map = null;
let marker = null;
let userLat = null;
let userLng = null;
let radiusCircle = null;

const MAX_DISTANCE_KM = 1;

function haversineKm(lat1, lng1, lat2, lng2) {
    const R = 6371;
    const dLat = (lat2 - lat1) * Math.PI / 180;
    const dLng = (lng2 - lng1) * Math.PI / 180;
    const a = Math.sin(dLat / 2) ** 2 +
        Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
        Math.sin(dLng / 2) ** 2;
    return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
}

function setCoords(lat, lng) {
    document.getElementById('latitude').value = parseFloat(lat).toFixed(7);
    document.getElementById('longitude').value = parseFloat(lng).toFixed(7);
}

function clearCoords() {
    document.getElementById('latitude').value = '';
    document.getElementById('longitude').value = '';
}

function setStatus(type, html) {
    const el = document.getElementById('locStatus');
    el.className = 'loc-status ' + type;
    el.innerHTML = html;
}

function showDistanceError(distKm) {
    const distM = Math.round(distKm * 1000);
    setStatus('error',
        '<i class="fas fa-exclamation-triangle"></i> Position refusée : cet emplacement est à <strong>' + distM + ' m</strong> de votre position. La limite autorisée est de <strong>1 km</strong>.'
    );
}

function tryPlaceMarker(lat, lng, redIcon) {
    if (userLat === null) {
        setStatus('error', '<i class="fas fa-times-circle"></i> Position GPS non disponible. Activez le GPS.');
        return;
    }

    const dist = haversineKm(userLat, userLng, lat, lng);

    if (dist > MAX_DISTANCE_KM) {
        showDistanceError(dist);
        clearCoords();
        if (marker) { map.removeLayer(marker); marker = null; }
        return;
    }

    setCoords(lat, lng);
    setStatus('success', '<i class="fas fa-check-circle"></i> Position acceptée — à ' + Math.round(dist * 1000) + ' m de vous.');

    if (marker) {
        marker.setLatLng([lat, lng]);
    } else {
        marker = L.marker([lat, lng], { icon: redIcon, draggable: true }).addTo(map);
        marker.on('dragend', function () {
            const p = marker.getLatLng();
            tryPlaceMarker(p.lat, p.lng, redIcon);
        });
    }

    marker.bindPopup(
        '<b style="color:#F5426C">Position sélectionnée</b><br>' +
        parseFloat(lat).toFixed(5) + ', ' + parseFloat(lng).toFixed(5)
    ).openPopup();
}

function useGPS() {
    document.getElementById('btnGPS').classList.add('active');
    document.getElementById('btnMap').classList.remove('active');
    document.getElementById('gpsPanel').style.display = 'block';
    document.getElementById('mapPanel').classList.remove('show');

    if (!navigator.geolocation) {
        setStatus('error', '<i class="fas fa-times-circle"></i> Géolocalisation non supportée par votre navigateur.');
        return;
    }

    setStatus('loading', '<i class="fas fa-spinner fa-spin"></i> Détection de votre position...');

    navigator.geolocation.getCurrentPosition(
        pos => {
            userLat = pos.coords.latitude;
            userLng = pos.coords.longitude;
            setCoords(userLat, userLng);
            setStatus('success', '<i class="fas fa-check-circle"></i> Position détectée avec succès.');
        },
        () => {
            setStatus('error', '<i class="fas fa-times-circle"></i> Impossible de récupérer votre position. Activez le GPS.');
        }
    );
}

function useMap() {
    document.getElementById('btnMap').classList.add('active');
    document.getElementById('btnGPS').classList.remove('active');
    document.getElementById('gpsPanel').style.display = 'none';
    document.getElementById('mapPanel').classList.add('show');

    if (map) { setTimeout(() => map.invalidateSize(), 100); return; }

    map = L.map('leaflet-map').setView([33.5731, -7.5898], 13);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap'
    }).addTo(map);

    const redIcon = L.icon({
        iconUrl: 'https://raw.githubusercontent.com/pointhi/leaflet-color-markers/master/img/marker-icon-red.png',
        shadowUrl: 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-shadow.png',
        iconSize: [25, 41],
        iconAnchor: [12, 41],
        popupAnchor: [1, -34],
        shadowSize: [41, 41]
    });

    map.on('click', function (e) {
        tryPlaceMarker(e.latlng.lat, e.latlng.lng, redIcon);
    });

    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(pos => {
            userLat = pos.coords.latitude;
            userLng = pos.coords.longitude;

            map.setView([userLat, userLng], 16);
            setCoords(userLat, userLng);
            setStatus('success', '<i class="fas fa-check-circle"></i> Position GPS détectée. Cliquez dans le cercle rouge pour signaler.');

            if (radiusCircle) map.removeLayer(radiusCircle);
            radiusCircle = L.circle([userLat, userLng], {
                radius: MAX_DISTANCE_KM * 1000,
                color: '#F5426C',
                fillColor: '#F5426C',
                fillOpacity: 0.08,
                weight: 2,
                dashArray: '6 4'
            }).addTo(map);

            if (marker) {
                marker.setLatLng([userLat, userLng]);
            } else {
                marker = L.marker([userLat, userLng], { icon: redIcon, draggable: true }).addTo(map);
                marker.on('dragend', function () {
                    const p = marker.getLatLng();
                    tryPlaceMarker(p.lat, p.lng, redIcon);
                });
            }

            marker.bindPopup(
                '<b style="color:#F5426C">Votre position</b><br>' +
                parseFloat(userLat).toFixed(5) + ', ' + parseFloat(userLng).toFixed(5)
            ).openPopup();
        }, () => {
            setStatus('error', '<i class="fas fa-times-circle"></i> GPS non disponible. Activez la localisation.');
        });
    }

    setTimeout(() => map.invalidateSize(), 200);
}

useGPS();