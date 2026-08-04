
function toggleMenu() {
    document.getElementById("sidebar").classList.toggle("active");
}

function resetFilters() {
    window.location.href = 'CityGuard-users-suivi.php';
}

document.querySelectorAll('.sidebar a').forEach(link => {
    link.addEventListener('click', function () {
        if (window.innerWidth <= 900) {
            document.getElementById("sidebar").classList.remove("active");
        }
    });
});

document.addEventListener('click', function (event) {
    const sidebar = document.getElementById('sidebar');
    const menuBtn = document.querySelector('.menu-btn');

    if (window.innerWidth <= 900 &&
        sidebar.classList.contains('active') &&
        !sidebar.contains(event.target) &&
        !menuBtn.contains(event.target)) {
        sidebar.classList.remove('active');
    }
});

function animateOnScroll() {
    const cards = document.querySelectorAll('.rapport-card');
    cards.forEach(card => {
        const cardTop = card.getBoundingClientRect().top;
        const windowHeight = window.innerHeight;
        if (cardTop < windowHeight - 50) {
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }
    });
}

document.addEventListener('DOMContentLoaded', function () {
    const cards = document.querySelectorAll('.rapport-card');
    cards.forEach(card => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = 'all 0.5s ease';
    });
    animateOnScroll();
});

window.addEventListener('scroll', animateOnScroll);

const filterForm = document.querySelector('form');
if (filterForm) {
    filterForm.addEventListener('submit', function (e) {
        const statut = document.querySelector('select[name="statut"]').value;
        const priorite = document.querySelector('select[name="priorite"]').value;
        const categorie = document.querySelector('select[name="categorie"]').value;

        if (!statut && !priorite && !categorie) {
            const confirmAll = window.confirm('Aucun filtre sélectionné. Voulez-vous afficher tous les rapports ?');
            if (!confirmAll) {
                e.preventDefault();
            }
        }
    });
}

function animateCounter(element, start, end, duration) {
    let current = start;
    const increment = (end - start) / (duration / 16);
    const timer = setInterval(function () {
        current += increment;
        if ((increment > 0 && current >= end) || (increment < 0 && current <= end)) {
            current = end;
            clearInterval(timer);
        }
        element.textContent = Math.floor(current);
    }, 16);
}

window.addEventListener('load', function () {
    const counters = document.querySelectorAll('.stat-card h3');
    counters.forEach(counter => {
        const target = parseInt(counter.textContent);
        counter.textContent = '0';
        animateCounter(counter, 0, target, 1000);
    });
});

function addSearchFunctionality() {
    const searchInput = document.createElement('input');
    searchInput.type = 'text';
    searchInput.placeholder = 'Rechercher dans vos rapports...';
    searchInput.id = 'searchBox';

    const filtersDiv = document.querySelector('.filters .filter-group');
    filtersDiv.insertBefore(searchInput, filtersDiv.firstChild);

    searchInput.addEventListener('input', function () {
        const searchTerm = this.value.toLowerCase();
        const cards = document.querySelectorAll('.rapport-card');
        cards.forEach(card => {
            const title = card.querySelector('.rapport-title').textContent.toLowerCase();
            const description = card.querySelector('.rapport-description').textContent.toLowerCase();
            if (title.includes(searchTerm) || description.includes(searchTerm)) {
                card.style.display = 'block';
            } else {
                card.style.display = 'none';
            }
        });
    });
}

function checkNewReports() {
    const lastVisit = localStorage.getItem('lastVisitSuivi');
    const currentTime = new Date().getTime();
    localStorage.setItem('lastVisitSuivi', currentTime);
}

function exportToCSV() {
    let csv = 'ID,Titre,Categorie,Statut,Priorite,Description,Date\n';
    rapports.forEach(rapport => {
        csv += `${rapport.id},"${rapport.titre}","${rapport.categorie_id}","${rapport.statut}","${rapport.priorite}","${rapport.description.replace(/"/g, '""')}","${rapport.date_creation}"\n`;
    });
    const blob = new Blob([csv], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'mes_rapports_cityguard.csv';
    a.click();
    window.URL.revokeObjectURL(url);
}

function addExportButton() {
    const exportBtn = document.createElement('button');
    exportBtn.type = 'button';
    exportBtn.innerHTML = '<i class="fas fa-download"></i> Exporter en CSV';
    exportBtn.onclick = exportToCSV;
    exportBtn.className = 'btn-export';

    const filterGroup = document.querySelector('.filter-group');
    filterGroup.appendChild(exportBtn);
}

document.addEventListener('DOMContentLoaded', function () {
    checkNewReports();
    addSearchFunctionality();
    addExportButton();
});

document.querySelectorAll('.badge').forEach(badge => {
    badge.addEventListener('mouseenter', function () {
        const tooltip = document.createElement('div');
        tooltip.className = 'tooltip';
        tooltip.textContent = this.textContent;
        document.body.appendChild(tooltip);
        const rect = this.getBoundingClientRect();
        tooltip.style.position = 'absolute';
        tooltip.style.top = (rect.top - 30) + 'px';
        tooltip.style.left = (rect.left + rect.width / 2) + 'px';
    });
    badge.addEventListener('mouseleave', function () {
        document.querySelectorAll('.tooltip').forEach(t => t.remove());
    });
});

let autoRefreshInterval;
function enableAutoRefresh(minutes) {
    autoRefreshInterval = setInterval(function () {
        location.reload();
    }, minutes * 60 * 1000);
}

function disableAutoRefresh() {
    if (autoRefreshInterval) {
        clearInterval(autoRefreshInterval);
    }
}