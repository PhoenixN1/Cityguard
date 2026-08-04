let map;
let userMarker;
let markersGroup;



function escHtml(str) {
    const d = document.createElement('div');
    d.textContent = str === null || str === undefined ? '' : str;
    return d.innerHTML;
}

document.addEventListener("DOMContentLoaded", function () {
    map = L.map('map').setView([33.8935, -5.5473], 13);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '© OpenStreetMap'
    }).addTo(map);

    markersGroup = L.layerGroup().addTo(map);

    rapports.forEach(function (rapport) {
        if (rapport.latitude && rapport.longitude) {
            addReportMarker(rapport);
        }
    });
});

function addReportMarker(rapport) {
    let markerColor = '#F5A623';
    let statusText = 'En attente';

    if (rapport.statut === 'en_cours') {
        markerColor = '#59A6FF';
        statusText = 'En cours';
    } else if (rapport.statut === 'resolu') {
        markerColor = '#33D69F';
        statusText = 'Résolu';
    } else if (rapport.statut === 'critique') {
        markerColor = 'red';
        statusText = 'critique';
    }

    const customIcon = L.divIcon({
        className: 'custom-marker',
        html: `<div style="background-color: ${markerColor}; width: 26px; height: 26px; border-radius: 50%; border: 3px solid #050B11; box-shadow: 0 0 10px ${markerColor}aa;"></div>`,
        iconSize: [26, 26],
        iconAnchor: [13, 13]
    });

    const marker = L.marker([rapport.latitude, rapport.longitude], { icon: customIcon });

    const rapportId = parseInt(rapport.id) || 0;
    const shortDescription = rapport.description ? escHtml(rapport.description.substring(0, 100)) + '...' : '';

    const popupContent = `
                <div style="min-width: 200px;">
                    <strong style="font-size: 15px;">${escHtml(rapport.titre) || 'Sans titre'}</strong><br>
                    <hr style="border: 1px solid #F5426C33; margin: 8px 0;">
                    <strong>Catégorie:</strong> ${escHtml(rapport.categorie_id) || 'Non spécifiée'}<br>
                    <strong>Priorité:</strong> ${escHtml(rapport.priorite) || 'Normale'}<br>
                    <strong>Voir rapport:</strong> <a class='ouvrir' href='CityGuard-users-rapport.php?id=${rapportId}'>Ouvrir</a><br>
                    <strong>Statut:</strong> <span style="color: ${markerColor}; font-weight: bold;">${statusText}</span><br>
                    <strong>Date:</strong> ${escHtml(rapport.date_creation) || 'N/A'}<br>
                    ${shortDescription ? `<strong>Description:</strong><br>${shortDescription}` : ''}
                </div>
            `;

    marker.bindPopup(popupContent);
    markersGroup.addLayer(marker);
}

function locateMe() {
    if ("geolocation" in navigator) {
        navigator.geolocation.getCurrentPosition(
            function (position) {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;

                map.setView([lat, lng], 16);

                if (userMarker) {
                    map.removeLayer(userMarker);
                }

                const userIcon = L.divIcon({
                    className: 'user-marker',
                    html: `<div style="background-color: #F5426C; width: 18px; height: 18px; border-radius: 50%; border: 3px solid #050B11; box-shadow: 0 0 12px #F5426Cbb; animation: pulse 2s infinite;"></div>`,
                    iconSize: [18, 18],
                    iconAnchor: [9, 9]
                });

                userMarker = L.marker([lat, lng], { icon: userIcon }).addTo(map);
                userMarker.bindPopup("<strong>Vous êtes ici</strong>").openPopup();
            },
            function (error) {
                alert("Erreur de géolocalisation : " + error.message);
            }
        );
    } else {
        alert("Votre appareil ne supporte pas la géolocalisation.");
    }
}

function toggleMenu() {
    document.getElementById("sidebar").classList.toggle("active");
}