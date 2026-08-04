function toggleMenu() {
    document.getElementById("sidebar").classList.toggle("active");
}

function tickClock() {
    const now = new Date();
    const h = String(now.getHours()).padStart(2, '0');
    const m = String(now.getMinutes()).padStart(2, '0');
    const s = String(now.getSeconds()).padStart(2, '0');
    document.getElementById('clock').textContent = `${h}:${m}:${s}`;
}
tickClock();
setInterval(tickClock, 1000);

document.addEventListener("DOMContentLoaded", function () {
    const map = L.map('map').setView([33.8935, -5.5473], 13);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '© OpenStreetMap'
    }).addTo(map);

    if ("geolocation" in navigator) {
        navigator.geolocation.getCurrentPosition(
            function (position) {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;
                map.setView([lat, lng], 16);
                L.marker([lat, lng]).addTo(map).bindPopup("Vous êtes ici").openPopup();
            },
            function (error) {
                console.log("Erreur GPS :", error);
            }
        );
    }
});