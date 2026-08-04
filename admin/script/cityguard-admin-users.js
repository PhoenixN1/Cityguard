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

document.addEventListener('DOMContentLoaded', function () {

    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver(function (entries) {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.style.opacity = '0';
                entry.target.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    entry.target.style.transition = 'all 0.5s ease';
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }, 100);
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);

    document.querySelectorAll('.user-card, .stat-card').forEach(card => {
        observer.observe(card);
    });

    const searchUsersInput = document.getElementById('searchUsersInput');
    const clearSearchBtn = document.getElementById('clearSearchBtn');
    const searchBtn = document.getElementById('searchBtn');
    const searchResultCount = document.getElementById('searchResultCount');
    const noResultsMessage = document.getElementById('noResultsMessage');
    const searchTermDisplay = document.getElementById('searchTermDisplay');
    const userCards = document.querySelectorAll('.user-card');

    function normalizeText(text) {
        return text
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '');
    }

    function getUserDataFromCard(card) {
        const name = card.querySelector('.user-name')?.textContent.trim() || '';
        const allText = card.textContent || '';
        return {
            name,
            allText
        };
    }

    function searchUsers(searchTerm) {
        searchTerm = normalizeText(searchTerm.trim());

        if (searchTerm.length < 2) {
            userCards.forEach(card => {
                card.classList.remove('hidden', 'highlight');
                card.style.display = '';
            });
            updateSearchCount(userCards.length);
            noResultsMessage.classList.remove('active');
            return;
        }

        let visibleCount = 0;

        userCards.forEach(card => {
            const userData = getUserDataFromCard(card);
            const searchableText = normalizeText(userData.allText);

            if (searchableText.includes(searchTerm)) {
                card.classList.remove('hidden');
                card.classList.add('highlight');
                card.style.display = '';
                visibleCount++;

                setTimeout(() => {
                    card.classList.remove('highlight');
                }, 500);
            } else {
                card.classList.add('hidden');
                card.style.display = 'none';
            }
        });

        updateSearchCount(visibleCount);

        if (visibleCount === 0) {
            searchTermDisplay.textContent = searchUsersInput.value;
            noResultsMessage.classList.add('active');
        } else {
            noResultsMessage.classList.remove('active');
        }
    }

    function updateSearchCount(count) {
        searchResultCount.textContent = count;
    }

    if (searchUsersInput) {
        searchUsersInput.addEventListener('input', function () {
            const searchTerm = this.value.trim();
            if (searchTerm.length > 0) {
                clearSearchBtn.classList.add('active');
            } else {
                clearSearchBtn.classList.remove('active');
            }
        });

        searchUsersInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const searchTerm = this.value.trim();
                if (searchTerm.length >= 2) {
                    searchUsers(searchTerm);
                } else if (searchTerm.length === 0) {
                    searchUsers('');
                }
            } else if (e.key === 'Escape') {
                this.value = '';
                clearSearchBtn.classList.remove('active');
                searchUsers('');
            }
        });
    }
    if (searchBtn) {
        searchBtn.addEventListener('click', function () {
            const searchTerm = searchUsersInput.value.trim();
            if (searchTerm.length >= 2) {
                searchUsers(searchTerm);
            } else if (searchTerm.length === 0) {
                searchUsers('');
            } else {
                searchUsersInput.style.borderColor = '#F5426C';
                setTimeout(() => {
                    searchUsersInput.style.borderColor = '';
                }, 1000);
            }
        });
    }
    if (clearSearchBtn) {
        clearSearchBtn.addEventListener('click', function () {
            searchUsersInput.value = '';
            clearSearchBtn.classList.remove('active');
            searchUsers('');
            searchUsersInput.focus();
        });
    }
    if (userCards.length > 0) {
        updateSearchCount(userCards.length);
    }
    const modalOverlay = document.getElementById('modalOverlay');
    const modalBody = document.getElementById('modalBody');
    const modalTitle = document.getElementById('modalTitle');
    const modalClose = document.getElementById('modalClose');

    function getInitiales(nom) {
        if (!nom) return 'U';
        const parties = nom.trim().split(' ');
        if (parties.length >= 2) {
            return (parties[0][0] + parties[1][0]).toUpperCase();
        }
        return nom.substring(0, Math.min(2, nom.length)).toUpperCase();
    }

    function formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('fr-FR', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    function genererContenuModal(user) {
        const rapportsHTML = user.rapports && user.rapports.length > 0 ? `
                    <div class="detail-section">
                        <h3><i class="fas fa-file-alt"></i> Rapports créés (${user.rapports.length})</h3>
                        <div class="rapports-list">
                            ${user.rapports.map(rapport => `
                                <div class="rapport-item">
                                    <h4>${rapport.titre || 'Rapport #' + rapport.id}</h4>
                                    <p>${rapport.description.substring(0, 100)}${rapport.description.length > 100 ? '...' : ''}</p>
                                    <div class="rapport-meta">
                                        <span class="rapport-badge statut">
                                            <i class="fas fa-circle"></i> ${rapport.statut.replace('_', ' ').toUpperCase()}
                                        </span>
                                        <span class="rapport-badge priorite">
                                            <i class="fas fa-exclamation-triangle"></i> ${rapport.priorite.toUpperCase()}
                                        </span>
                                        <span class="rapport-badge categorie">
                                            <i class="fas fa-tag"></i> ${rapport.categorie_id}
                                        </span>
                                    </div>
                                    <p style="margin-top: 0.5rem; font-size: 0.85rem;">
                                        <i class="fas fa-calendar"></i> ${formatDate(rapport.date_creation)}
                                    </p>
                                </div>
                            `).join('')}
                        </div>
                    </div>
                ` : `
                    <div class="detail-section">
                        <h3><i class="fas fa-file-alt"></i> Rapports créés</h3>
                        <p style="color: var(--muted); text-align: center; padding: 2rem;">
                            <i class="fas fa-inbox" style="font-size: 2rem; display: block; margin-bottom: 1rem; color: var(--accent);"></i>
                            Aucun rapport pour cette entreprise créé par cet utilisateur
                        </p>
                    </div>
                `;

        return `
                    <div class="modal-user-avatar">${getInitiales(user.nom)}</div>

                    <div class="detail-section">
                        <h3><i class="fas fa-user"></i> Informations personnelles</h3>
                        <div class="detail-grid">
                            <div class="detail-item">
                                <span class="detail-label"><i class="fas fa-user"></i> Nom complet</span>
                                <span class="detail-value">${user.nom}</span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label"><i class="fas fa-id-card"></i> Carte nationale</span>
                                <span class="detail-value">${user.numero_carte_nationale}</span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label"><i class="fas fa-envelope"></i> Email</span>
                                <span class="detail-value">${user.email}</span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label"><i class="fas fa-phone"></i> Téléphone</span>
                                <span class="detail-value">${user.telephone}</span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label"><i class="fas fa-calendar"></i> Date d'inscription</span>
                                <span class="detail-value">${formatDate(user.date_creation)}</span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label"><i class="fas fa-circle"></i> Statut</span>
                                <span class="detail-value" style="color: ${user.statut === 'actif' ? '#33D69F' : '#F5426C'};">
                                    ${user.statut === 'actif' ? '✓ Actif' : '✗ Bloqué'}
                                </span>
                            </div>
                        </div>
                    </div>

                    ${rapportsHTML}

                    <div class="detail-section">
                        <h3><i class="fas fa-cog"></i> Actions administrateur</h3>
                        <div class="action-buttons">
                            ${user.statut === 'actif' ? `
                                <form method="POST" action="" style="display: contents;" onsubmit="return confirm('Êtes-vous sûr de vouloir bloquer cet utilisateur ?');">
                                    <input type="hidden" name="user_id" value="${user.id}">
                                    <input type="hidden" name="bloquer_utilisateur" value="1">
                                    <button type="submit" class="btn-action btn-block">
                                        <i class="fas fa-lock"></i> Bloquer l'utilisateur
                                    </button>
                                </form>
                            ` : `
                                <form method="POST" action="" style="display: contents;" onsubmit="return confirm('Êtes-vous sûr de vouloir débloquer cet utilisateur ?');">
                                    <input type="hidden" name="user_id" value="${user.id}">
                                    <input type="hidden" name="debloquer_utilisateur" value="1">
                                    <button type="submit" class="btn-action btn-unblock">
                                        <i class="fas fa-unlock"></i> Débloquer l'utilisateur
                                    </button>
                                </form>
                            `}

                            <form method="POST" action="" style="display: contents;" onsubmit="return confirm('ATTENTION : Cette action est irréversible ! Tous les rapports de cet utilisateur seront également supprimés. Confirmer la suppression ?');">
                                <input type="hidden" name="user_id" value="${user.id}">
                                <input type="hidden" name="supprimer_utilisateur" value="1">
                                <button type="submit" class="btn-action btn-delete">
                                    <i class="fas fa-trash"></i> Supprimer l'utilisateur
                                </button>
                            </form>

                            <a href="Cityguard-admin-rapports.php?utilisateur=${user.id}" class="btn-action btn-view-reports">
                                <i class="fas fa-file-alt"></i> Voir tous ses rapports
                            </a>
                        </div>
                    </div>
                `;
    }

    window.voirDetailsUtilisateur = function (userId) {
        const user = utilisateursData.find(u => u.id == userId);
        if (!user) {
            console.error('Utilisateur non trouvé:', userId);
            return;
        }

        fetch(`get_user_reports.php?user_id=${userId}`)
            .then(response => response.json())
            .then(rapports => {
                user.rapports = rapports;
                modalTitle.textContent = `Détails de ${user.nom}`;
                modalBody.innerHTML = genererContenuModal(user);
                modalOverlay.classList.add('active');
                document.body.style.overflow = 'hidden';
            })
            .catch(error => {
                console.error('Erreur lors de la récupération des rapports:', error);
                user.rapports = [];
                modalTitle.textContent = `Détails de ${user.nom}`;
                modalBody.innerHTML = genererContenuModal(user);
                modalOverlay.classList.add('active');
                document.body.style.overflow = 'hidden';
            });
    };

    function fermerModal() {
        modalOverlay.classList.remove('active');
        document.body.style.overflow = 'auto';
    }

    if (modalClose) {
        modalClose.addEventListener('click', fermerModal);
    }

    if (modalOverlay) {
        modalOverlay.addEventListener('click', function (e) {
            if (e.target === modalOverlay) {
                fermerModal();
            }
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modalOverlay && modalOverlay.classList.contains('active')) {
            fermerModal();
        }
    });

    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-20px)';
            setTimeout(() => {
                alert.remove();
            }, 300);
        }, 5000);
    });

});