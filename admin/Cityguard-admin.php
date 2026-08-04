<?php
session_start();
require_once 'connexion.php';
require_once 'config_entreprises.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: Cityguard-admin-connexion.php');
    exit();
}

$adminName = $_SESSION['nom'] ?? 'Administrateur';
$typeEntreprise = $_SESSION['type_entreprise'] ?? null;

if (!$typeEntreprise) {
    session_destroy();
    header('Location: Cityguard-admin-connexion.php?erreur=session_invalide');
    exit();
}

$filtre = construire_filtre_categorie($typeEntreprise, 'r');
$filtreSql = $filtre['sql'];
$filtreParams = $filtre['params'];

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM rapports r WHERE $filtreSql");
    $stmt->execute($filtreParams);
    $totalSignalements = (int) $stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM rapports r WHERE $filtreSql AND r.priorite = 'critique'");
    $stmt->execute($filtreParams);
    $signalementsCritiques = (int) $stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM rapports r WHERE $filtreSql AND r.priorite = 'haute'");
    $stmt->execute($filtreParams);
    $signalementsHauts = (int) $stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM rapports r WHERE $filtreSql AND r.priorite = 'moyenne'");
    $stmt->execute($filtreParams);
    $signalementsMoyens = (int) $stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM rapports r WHERE $filtreSql AND r.priorite = 'faible'");
    $stmt->execute($filtreParams);
    $signalementsFaibles = (int) $stmt->fetch()['total'];

    $signalementsUrgents = $signalementsCritiques;

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM rapports r WHERE $filtreSql AND r.statut = 'en_attente'");
    $stmt->execute($filtreParams);
    $signalementsEnAttente = (int) $stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM rapports r WHERE $filtreSql AND r.statut = 'en_cours'");
    $stmt->execute($filtreParams);
    $signalementsEnCours = (int) $stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM rapports r WHERE $filtreSql AND r.statut = 'resolu'");
    $stmt->execute($filtreParams);
    $signalementsResolus = (int) $stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT r.utilisateur_id) as total FROM rapports r WHERE $filtreSql");
    $stmt->execute($filtreParams);
    $utilisateursActifs = (int) $stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM rapports r WHERE $filtreSql AND DATE(r.date_creation) = CURDATE()");
    $stmt->execute($filtreParams);
    $nouveauxAujourdhui = (int) $stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM rapports r WHERE $filtreSql AND DATE(r.date_creation) = CURDATE() AND r.statut = 'resolu'");
    $stmt->execute($filtreParams);
    $resolusAujourdhui = (int) $stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT r.utilisateur_id) as total FROM rapports r WHERE $filtreSql AND DATE(r.date_creation) = CURDATE()");
    $stmt->execute($filtreParams);
    $nouveauxUtilisateurs = (int) $stmt->fetch()['total'];

    $tauxResolution = $totalSignalements > 0 ? round(($signalementsResolus / $totalSignalements) * 100) : 0;

    $stmt = $pdo->prepare("SELECT r.categorie_id, COUNT(*) as total FROM rapports r WHERE $filtreSql GROUP BY r.categorie_id ORDER BY total DESC");
    $stmt->execute($filtreParams);
    $categories = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT r.id, r.titre, r.description, r.latitude, r.longitude
                            FROM rapports r
                            WHERE $filtreSql AND r.priorite = 'critique' AND r.statut != 'resolu'");
    $stmt->execute($filtreParams);
    $signalementsCartes = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT r.titre, r.description, r.date_creation, r.statut, r.priorite, u.nom
                            FROM rapports r
                            JOIN utilisateurs u ON r.utilisateur_id = u.id
                            WHERE $filtreSql
                            ORDER BY r.date_creation DESC LIMIT 5");
    $stmt->execute($filtreParams);
    $activitesRecentes = $stmt->fetchAll();

} catch (PDOException $e) {
    error_log('Erreur BDD Dashboard : ' . $e->getMessage());
    die("Une erreur est survenue lors du chargement du tableau de bord.");
}

$labelsEntreprise = [
    'eau' => 'Eau',
    'electricite' => 'Électricité',
    'routes' => 'Routes',
    'dechets' => 'Déchets',
    'police' => 'Police',
    'pompiers' => 'Pompiers',
    'sante' => 'Santé',
    'transport' => 'Transport',
    'telecommunication' => 'Télécommunication',
    'eclairage_public' => 'Éclairage public',
    'environnement' => 'Environnement',
];
$labelEntreprise = $labelsEntreprise[$typeEntreprise] ?? ucfirst($typeEntreprise);
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CityGuard - Administration <?php echo htmlspecialchars($labelEntreprise); ?></title>
    <link rel="shortcut icon" href="images/logo-admin.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="style/Cityguard-admin.css">
</head>

<body>
    <div class="noise"></div>
    <div class="fog"><span></span><span></span></div>

    <button class="menu-btn" onclick="toggleMenu()"><i class="fas fa-bars"></i></button>

    <div class="sidebar" id="sidebar">
        <div class="brand">
            <div class="brand-badge"><img src="images/logo-admin.png" alt=""></div>
            <div class="brand-name">CITY<span class="accent">GUARD</span></div>
        </div>
        <div class="sidebar-tag"><span></span>Console active</div>
        <div class="entreprise-badge">
            <i class="fas fa-building"></i><?php echo htmlspecialchars($labelEntreprise); ?>
        </div>
        <ul class="nav">
            <a href="Cityguard-admin.php">
                <li class="active"><i class="fas fa-box"></i>Tableau de Bord</li>
            </a>
            <a href="Cityguard-admin-rapports.php">
                <li><i class="fas fa-file-lines"></i>Rapports</li>
            </a>
            <a href="Cityguard-admin-carte.php">
                <li><i class="fas fa-map-location-dot"></i>Carte</li>
            </a>
            <a href="Cityguard-admin-users.php">
                <li><i class="fas fa-users"></i>Utilisateurs</li>
            </a>
            <a href="Cityguard-admin-statistiques.php">
                <li><i class="fas fa-chart-bar"></i>Statistiques</li>
            </a>
            <a href="cityGuard-admin-logout.php">
                <li><i class="fas fa-arrow-right-from-bracket"></i>Déconnexion</li>
            </a>
        </ul>
    </div>

    <div class="main-content">
        <div class="topbar">
            <div class="topbar-left">
                <h1>Bienvenue, <?php echo htmlspecialchars($adminName); ?></h1>
                <p>Console <?php echo htmlspecialchars($labelEntreprise); ?> // Sécurité urbaine</p>
            </div>
            <div class="topbar-right">
                <div class="clock" id="clock">--:--:--</div>
                <div class="avatar"><?php echo strtoupper(substr($adminName, 0, 1)); ?></div>
            </div>
        </div>

        <div class="stat-grid">
            <div class="stat-card">
                <div class="stat-icon-wrap cyan"><i class="fas fa-exclamation-circle"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Total signalements</div>
                    <div class="stat-value cyan"><?php echo $totalSignalements; ?></div>
                </div>
            </div>
            <div class="stat-card urgent">
                <div class="stat-icon-wrap pink"><i class="fas fa-fire"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Critiques</div>
                    <div class="stat-value pink"><?php echo $signalementsCritiques; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-wrap orange"><i class="fas fa-triangle-exclamation"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Priorité haute</div>
                    <div class="stat-value orange"><?php echo $signalementsHauts; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-wrap blue"><i class="fas fa-scale-balanced"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Priorité moyenne</div>
                    <div class="stat-value blue"><?php echo $signalementsMoyens; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-wrap purple"><i class="fas fa-minus"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Priorité faible</div>
                    <div class="stat-value purple"><?php echo $signalementsFaibles; ?></div>
                </div>
            </div>
            <div class="stat-card warning">
                <div class="stat-icon-wrap orange"><i class="fas fa-spinner"></i></div>
                <div class="stat-body">
                    <div class="stat-label">En attente</div>
                    <div class="stat-value orange"><?php echo $signalementsEnAttente; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-wrap blue"><i class="fas fa-clock"></i></div>
                <div class="stat-body">
                    <div class="stat-label">En cours</div>
                    <div class="stat-value blue"><?php echo $signalementsEnCours; ?></div>
                </div>
            </div>
            <div class="stat-card success">
                <div class="stat-icon-wrap green"><i class="fas fa-check-circle"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Résolus</div>
                    <div class="stat-value green"><?php echo $signalementsResolus; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-wrap cyan"><i class="fas fa-users"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Citoyens ayant signalé</div>
                    <div class="stat-value cyan"><?php echo $utilisateursActifs; ?></div>
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Résumé du jour</h2>
                    <p>Activité journalière — <?php echo htmlspecialchars($labelEntreprise); ?></p>
                </div>
                <div class="panel-tag">Aujourd'hui</div>
            </div>
            <div class="summary-grid">
                <div class="summary-item">
                    <i class="fas fa-plus-circle" style="color: var(--accent);"></i>
                    <div>
                        <div class="summary-number"><?php echo $nouveauxAujourdhui; ?></div>
                        <div class="summary-label">Nouveaux signalements</div>
                    </div>
                </div>
                <div class="summary-item">
                    <i class="fas fa-check-double" style="color: var(--ok);"></i>
                    <div>
                        <div class="summary-number"><?php echo $resolusAujourdhui; ?></div>
                        <div class="summary-label">Résolus aujourd'hui</div>
                    </div>
                </div>
                <div class="summary-item">
                    <i class="fas fa-user-plus" style="color: var(--warning);"></i>
                    <div>
                        <div class="summary-number"><?php echo $nouveauxUtilisateurs; ?></div>
                        <div class="summary-label">Citoyens actifs aujourd'hui</div>
                    </div>
                </div>
                <div class="summary-item">
                    <i class="fas fa-chart-line" style="color: #9c27b0;"></i>
                    <div>
                        <div class="summary-number"><?php echo $tauxResolution; ?>%</div>
                        <div class="summary-label">Taux de résolution</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Carte des urgents</h2>
                    <p>Signalements critiques non résolus — <?php echo htmlspecialchars($labelEntreprise); ?></p>
                </div>
                <div class="panel-tag">Géolocalisation</div>
            </div>
            <div id="mapContainer">
                <div id="map"></div>
            </div>
        </div>

        <div class="two-col">
            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2>Répartition des signalements</h2>
                        <p>Par catégorie — <?php echo htmlspecialchars($labelEntreprise); ?></p>
                    </div>
                    <div class="panel-tag">Analyse</div>
                </div>
                <?php if (empty($categories)): ?>
                    <div class="empty-state">Aucun signalement pour votre entreprise pour le moment.</div>
                <?php else: ?>
                    <?php
                    $catColors = ['#18E0F5', '#ffc700', '#32d583', '#4ecdc4', '#9c27b0', '#ff6b6b'];
                    $catIcons = ['fa-road', 'fa-lightbulb', 'fa-trash', 'fa-tree', 'fa-car', 'fa-bell'];
                    foreach ($categories as $index => $cat):
                        $percentage = $totalSignalements > 0 ? round(($cat['total'] / $totalSignalements) * 100) : 0;
                        $color = $catColors[$index % count($catColors)];
                        $icon = $catIcons[$index % count($catIcons)];
                        ?>
                        <div class="category-item">
                            <div class="category-info">
                                <div class="category-icon" style="color: <?php echo $color; ?>;">
                                    <i class="fas <?php echo $icon; ?>"></i>
                                </div>
                                <div>
                                    <div class="category-name"><?php echo ucfirst(htmlspecialchars($cat['categorie_id'])); ?>
                                    </div>
                                    <div class="category-meta"><?php echo $cat['total']; ?> signalements
                                        (<?php echo $percentage; ?>%)</div>
                                </div>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill" data-width="<?php echo $percentage; ?>%"
                                    style="background: linear-gradient(90deg, <?php echo $color; ?>, <?php echo $color; ?>aa);">
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2>Activité récente</h2>
                        <p>Derniers signalements — <?php echo htmlspecialchars($labelEntreprise); ?></p>
                    </div>
                    <div class="panel-tag">Journal</div>
                </div>
                <?php if (empty($activitesRecentes)): ?>
                    <div class="empty-state">Aucune activité récente pour votre entreprise.</div>
                <?php else: ?>
                    <ul class="log">
                        <?php foreach ($activitesRecentes as $activite):
                            $dateCreation = strtotime($activite['date_creation']);
                            $maintenant = time();
                            $diff = $maintenant - $dateCreation;
                            $jours = floor($diff / 86400);
                            $heures = floor(($diff % 86400) / 3600);
                            $minutes = floor(($diff % 3600) / 60);

                            if ($jours > 0) {
                                $timeAgo = $jours . " j" . ($heures > 0 ? " " . $heures . " h" : "");
                            } elseif ($heures > 0) {
                                $timeAgo = $heures . " h" . ($minutes > 0 ? " " . $minutes . " min" : "");
                            } else {
                                $timeAgo = $minutes . " min";
                            }

                            $dateFormatee = date('d/m/Y H:i', $dateCreation);
                            $isResolved = $activite['statut'] == 'resolu';
                            $iconClass = $isResolved ? 'check' : 'add';
                            $iconFa = $isResolved ? 'fa-check' : 'fa-plus';

                            $statusText = match ($activite['statut']) {
                                'en_attente' => 'En attente',
                                'en_cours' => 'En cours',
                                'resolu' => 'Résolu',
                                default => $activite['statut']
                            };
                            $statusClass = match ($activite['statut']) {
                                'en_attente' => 'pending',
                                'en_cours' => 'progress',
                                'resolu' => 'resolved',
                                default => 'pending'
                            };
                            ?>
                            <li class="log-item">
                                <div class="log-icon <?php echo $iconClass; ?>"><i class="fas <?php echo $iconFa; ?>"></i></div>
                                <div class="log-body">
                                    <strong><?php echo htmlspecialchars($activite['titre']); ?></strong>
                                    <div class="log-meta">
                                        <span><?php echo htmlspecialchars($activite['nom']); ?></span>
                                        <span><?php echo $dateFormatee; ?></span>
                                        <span>Il y a <?php echo $timeAgo; ?></span>
                                    </div>
                                </div>
                                <span class="status <?php echo $statusClass; ?>"><?php echo $statusText; ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <footer>
            © 2025 CityGuard Admin // Console sécurisée — v1.1 (multi-entreprise)
        </footer>
    </div>

    <script src="script/cityguard-admin.js"></script>
    <script>
        const signalements = <?php
        echo json_encode($signalementsCartes ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;
    </script>
</body>

</html>