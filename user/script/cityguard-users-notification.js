function toggleMenu() {
    document.getElementById("sidebar").classList.toggle("active");
    document.getElementById("overlay").classList.toggle("active");
}

function closeMenu() {
    document.getElementById("sidebar").classList.remove("active");
    document.getElementById("overlay").classList.remove("active");
}

function filterNotifications(type) {
    const cards = document.querySelectorAll('.notification-card');
    const buttons = document.querySelectorAll('.filter-btn');
    let visibleCount = 0;

    buttons.forEach(btn => btn.classList.remove('active'));
    event.target.closest('.filter-btn').classList.add('active');

    cards.forEach((card, index) => {
        const cardLu = card.dataset.lu;

        if (type === 'tous' || cardLu === type) {
            card.style.display = 'block';
            setTimeout(() => {
                card.style.animation = 'slideInUp 0.4s ease-out';
            }, index * 50);
            visibleCount++;
        } else {
            card.style.display = 'none';
        }
    });

    updateNotificationCount(visibleCount);
}

function updateNotificationCount(count) {
    let countElement = document.getElementById('notification-count');

    if (!countElement) {
        countElement = document.createElement('div');
        countElement.id = 'notification-count';
        countElement.className = 'notification-count';
        document.querySelector('.toolbar').appendChild(countElement);
    }

    countElement.textContent = count + ' notification' + (count > 1 ? 's' : '');
}

document.addEventListener('click', function (event) {
    const sidebar = document.getElementById("sidebar");
    const menuBtn = document.querySelector(".menu-btn");

    if (window.innerWidth <= 900 &&
        sidebar.classList.contains("active") &&
        !sidebar.contains(event.target) &&
        !menuBtn.contains(event.target)) {
        closeMenu();
    }
});

window.addEventListener('resize', function () {
    if (window.innerWidth > 900) {
        closeMenu();
    }
});

window.addEventListener('load', function () {
    const totalNotifications = document.querySelectorAll('.notification-card').length;
    updateNotificationCount(totalNotifications);
});