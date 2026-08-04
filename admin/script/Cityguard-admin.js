function toggleMenu() {
    document.getElementById("sidebar").classList.toggle("active");
}

document.addEventListener('click', function (event) {
    const sidebar = document.getElementById('sidebar');
    const menuBtn = document.querySelector('.menu-btn');
    if (window.innerWidth <= 900 && sidebar.classList.contains('active')) {
        if (!sidebar.contains(event.target) && !menuBtn.contains(event.target)) {
            sidebar.classList.remove('active');
        }
    }
});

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
    const map = L.map('map').setView([33.8730, -5.5408], 13);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '© OpenStreetMap'
    }).addTo(map);

    const urgentIcon = L.divIcon({
        className: 'custom-icon',
        html:
            '<div style="background: #F5426C; width: 28px; height: 28px; border-radius: 50%; ' +
            'display: flex; align-items: center; justify-content: center; border: 2px solid white; ' +
            'box-shadow: 0 2px 10px rgba(245,66,108,0.5);">' +
            '<i class="fas fa-exclamation" style="color: white; font-size: 12px;"></i></div>',
        iconSize: [28, 28]
    });

    if (Array.isArray(signalements) && signalements.length > 0) {
        const bounds = [];
        signalements.forEach(sig => {
            const lat = parseFloat(sig.latitude);
            const lng = parseFloat(sig.longitude);
            const desc = sig.description ?? '';
            const titre = sig.titre ?? 'Urgent';

            if (!isNaN(lat) && !isNaN(lng)) {
                L.marker([lat, lng], { icon: urgentIcon })
                    .addTo(map)
                    .bindPopup('<strong style="color:#F5426C;">' + titre + '</strong><br>' + desc);
                bounds.push([lat, lng]);
            }
        });
        if (bounds.length > 0) {
            map.fitBounds(bounds, { padding: [40, 40], maxZoom: 15 });
        }
    }

    setTimeout(() => {
        document.querySelectorAll('.progress-fill').forEach(bar => {
            bar.style.width = bar.getAttribute('data-width');
        });
    }, 300);
});