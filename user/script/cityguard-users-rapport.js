
function toggleMenu() {
    document.getElementById("sidebar").classList.toggle("active");
    document.getElementById("overlay").classList.toggle("active");
}

function closeMenu() {
    document.getElementById("sidebar").classList.remove("active");
    document.getElementById("overlay").classList.remove("active");
}

function filterReports(status) {
    const reports = document.querySelectorAll('.rapport');
    const buttons = document.querySelectorAll('.filter-btn');
    let visibleCount = 0;

    buttons.forEach(btn => btn.classList.remove('active'));
    event.target.classList.add('active');

    reports.forEach((report, index) => {
        const reportStatus = report.dataset.status;

        if (status === 'tous' || reportStatus === status) {
            report.style.display = 'block';
            setTimeout(() => {
                report.style.animation = 'slideInUp 0.4s ease-out';
            }, index * 50);
            visibleCount++;
        } else {
            report.style.display = 'none';
        }
    });

    updateReportCount(visibleCount);
}

function updateReportCount(count) {
    let countElement = document.getElementById('rapport-count');

    if (!countElement) {
        countElement = document.createElement('div');
        countElement.id = 'rapport-count';
        countElement.className = 'rapport-count';
        document.querySelector('.toolbar').appendChild(countElement);
    }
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
    const totalReports = document.querySelectorAll('.rapport').length;
    updateReportCount(totalReports);
});
