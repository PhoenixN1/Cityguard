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
    setTimeout(() => {
        document.querySelectorAll('.progress-fill, .status-bar-fill, .top-user-bar-fill').forEach(bar => {
            bar.style.width = bar.getAttribute('data-width');
        });
        document.querySelectorAll('.evolution-bar').forEach(bar => {
            bar.style.height = bar.getAttribute('data-height');
        });
    }, 300);
});
