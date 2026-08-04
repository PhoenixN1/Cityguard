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

$categoriesEntreprise = get_categories_pour_entreprise($typeEntreprise);

if (empty($categoriesEntreprise)) {
    $filtreEntrepriseSql = '1 = 0';
    $filtreEntrepriseParams = [];
} else {
    $placeholders = [];
    $filtreEntrepriseParams = [];
    foreach ($categoriesEntreprise as $i => $cat) {
        $key = ":ent_cat_$i";
        $placeholders[] = $key;
        $filtreEntrepriseParams[$key] = $cat;
    }
    $filtreEntrepriseSql = 'LOWER(r.categorie_id) IN (' . implode(', ', $placeholders) . ')';
}

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM rapports r WHERE $filtreEntrepriseSql");
    $stmt->execute($filtreEntrepriseParams);
    $totalRapports = (int) $stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT r.utilisateur_id) as total FROM rapports r WHERE $filtreEntrepriseSql");
    $stmt->execute($filtreEntrepriseParams);
    $totalUtilisateurs = (int) $stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT r.utilisateur_id) as total FROM rapports r JOIN utilisateurs u ON r.utilisateur_id = u.id WHERE $filtreEntrepriseSql AND u.statut = 'actif'");
    $stmt->execute($filtreEntrepriseParams);
    $utilisateursActifs = (int) $stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT r.utilisateur_id) as total FROM rapports r JOIN utilisateurs u ON r.utilisateur_id = u.id WHERE $filtreEntrepriseSql AND u.statut = 'bloque'");
    $stmt->execute($filtreEntrepriseParams);
    $utilisateursBloques = (int) $stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM rapports r WHERE $filtreEntrepriseSql AND r.statut = 'resolu'");
    $stmt->execute($filtreEntrepriseParams);
    $rapportsResolus = (int) $stmt->fetch()['total'];

    $tauxResolution = $totalRapports > 0 ? round(($rapportsResolus / $totalRapports) * 100) : 0;

    $stmt = $pdo->prepare("SELECT AVG(rapports_count) as moyenne FROM (SELECT COUNT(*) as rapports_count FROM rapports r WHERE $filtreEntrepriseSql GROUP BY r.utilisateur_id) as sub");
    $stmt->execute($filtreEntrepriseParams);
    $moyenneParUtilisateur = round($stmt->fetch()['moyenne'] ?? 0, 1);

    $stmt = $pdo->prepare("SELECT r.statut, COUNT(*) as total FROM rapports r WHERE $filtreEntrepriseSql GROUP BY r.statut");
    $stmt->execute($filtreEntrepriseParams);
    $statutsRapports = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT r.priorite, COUNT(*) as total FROM rapports r WHERE $filtreEntrepriseSql GROUP BY r.priorite ORDER BY total DESC");
    $stmt->execute($filtreEntrepriseParams);
    $prioritesRapports = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT r.categorie_id, COUNT(*) as total FROM rapports r WHERE $filtreEntrepriseSql GROUP BY r.categorie_id ORDER BY total DESC");
    $stmt->execute($filtreEntrepriseParams);
    $categoriesRapports = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT DATE_FORMAT(r.date_creation, '%Y-%m') as mois, COUNT(*) as total
                            FROM rapports r
                            WHERE $filtreEntrepriseSql AND r.date_creation >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                            GROUP BY mois ORDER BY mois ASC");
    $stmt->execute($filtreEntrepriseParams);
    $evolutionMensuelle = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT u.nom, COUNT(r.id) as total
                            FROM utilisateurs u
                            JOIN rapports r ON u.id = r.utilisateur_id
                            WHERE $filtreEntrepriseSql
                            GROUP BY u.id ORDER BY total DESC LIMIT 5");
    $stmt->execute($filtreEntrepriseParams);
    $topUtilisateurs = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM rapports r WHERE $filtreEntrepriseSql AND MONTH(r.date_creation) = MONTH(CURDATE()) AND YEAR(r.date_creation) = YEAR(CURDATE())");
    $stmt->execute($filtreEntrepriseParams);
    $rapportsCeMois = (int) $stmt->fetch()['total'];

} catch (PDOException $e) {
    error_log('Erreur BDD Statistiques : ' . $e->getMessage());
    die("Une erreur est survenue lors du chargement des statistiques.");
}

$statutLabels = [
    'en_attente' => 'En attente',
    'en_cours' => 'En cours',
    'resolu' => 'Résolu'
];
$statutColors = [
    'en_attente' => '#F5A623',
    'en_cours' => '#59A6FF',
    'resolu' => '#33D69F'
];

$moisLabels = [
    '01' => 'Jan', '02' => 'Fév', '03' => 'Mar', '04' => 'Avr',
    '05' => 'Mai', '06' => 'Juin', '07' => 'Juil', '08' => 'Août',
    '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Déc'
];

$maxEvolution = 0;
foreach ($evolutionMensuelle as $mois) {
    if ($mois['total'] > $maxEvolution) {
        $maxEvolution = $mois['total'];
    }
}

$maxTopUtilisateur = 0;
foreach ($topUtilisateurs as $u) {
    if ($u['total'] > $maxTopUtilisateur) {
        $maxTopUtilisateur = $u['total'];
    }
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CityGuard - Statistiques</title>
    <link rel="shortcut icon" href="images/logo-admin.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style/Cityguard-admin-statistiques.css">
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
        <div class="entreprise-badge"><i class="fas fa-building"></i><?php echo htmlspecialchars($labelEntreprise); ?></div>
        <ul class="nav">
            <a href="Cityguard-admin.php"><li><i class="fas fa-box"></i>Tableau de Bord</li></a>
            <a href="Cityguard-admin-rapports.php"><li><i class="fas fa-file-lines"></i>Rapports</li></a>
            <a href="Cityguard-admin-carte.php"><li><i class="fas fa-map-location-dot"></i>Carte</li></a>
            <a href="Cityguard-admin-users.php"><li><i class="fas fa-users"></i>Utilisateurs</li></a>
            <a href="Cityguard-admin-statistiques.php"><li class="active"><i class="fas fa-chart-bar"></i>Statistiques</li></a>
            <a href="cityGuard-admin-logout.php"><li><i class="fas fa-arrow-right-from-bracket"></i>Déconnexion</li></a>
        </ul>
    </div>

    <div class="main-content">
        <div class="topbar">
            <div class="topbar-left">
                <h1>Statistiques</h1>
                <p>Console <?php echo htmlspecialchars($labelEntreprise); ?> // Sécurité urbaine</p>
            </div>
            <div class="topbar-right">
                <div class="clock" id="clock">--:--:--</div>
                <div class="avatar"><?php echo strtoupper(substr($adminName, 0, 1)); ?></div>
            </div>
        </div>

        <div class="stat-grid">
            <div class="stat-card">
                <div class="stat-icon-wrap cyan"><i class="fas fa-file-lines"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Total signalements</div>
                    <div class="stat-value cyan"><?php echo $totalRapports; ?></div>
                </div>
            </div>
            <div class="stat-card success">
                <div class="stat-icon-wrap green"><i class="fas fa-check-double"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Taux de résolution</div>
                    <div class="stat-value green"><?php echo $tauxResolution; ?>%</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-wrap purple"><i class="fas fa-calendar-alt"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Signalements ce mois</div>
                    <div class="stat-value purple"><?php echo $rapportsCeMois; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-wrap blue"><i class="fas fa-scale-balanced"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Moyenne / utilisateur</div>
                    <div class="stat-value blue"><?php echo $moyenneParUtilisateur; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-wrap cyan"><i class="fas fa-users"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Citoyens ayant signalé</div>
                    <div class="stat-value cyan"><?php echo $totalUtilisateurs; ?></div>
                </div>
            </div>
            <div class="stat-card success">
                <div class="stat-icon-wrap green"><i class="fas fa-user-check"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Utilisateurs actifs</div>
                    <div class="stat-value green"><?php echo $utilisateursActifs; ?></div>
                </div>
            </div>
            <div class="stat-card urgent">
                <div class="stat-icon-wrap pink"><i class="fas fa-user-lock"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Utilisateurs bloqués</div>
                    <div class="stat-value pink"><?php echo $utilisateursBloques; ?></div>
                </div>
            </div>
            <div class="stat-card warning">
                <div class="stat-icon-wrap orange"><i class="fas fa-spinner"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Non résolus</div>
                    <div class="stat-value orange"><?php echo $totalRapports - $rapportsResolus; ?></div>
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Évolution des signalements</h2>
                    <p>Nombre de signalements par mois (6 derniers mois) — <?php echo htmlspecialchars($labelEntreprise); ?></p>
                </div>
                <div class="panel-tag">Tendance</div>
            </div>
            <?php if (empty($evolutionMensuelle)): ?>
                <div class="empty-note">Aucune donnée disponible pour cette période</div>
            <?php else: ?>
                <div class="evolution-chart">
                    <?php foreach ($evolutionMensuelle as $mois):
                        $moisNum = substr($mois['mois'], 5, 2);
                        $hauteur = $maxEvolution > 0 ? round(($mois['total'] / $maxEvolution) * 100) : 0;
                    ?>
                    <div class="evolution-col">
                        <div class="evolution-value"><?php echo $mois['total']; ?></div>
                        <div class="evolution-bar-wrap">
                            <div class="evolution-bar" data-height="<?php echo $hauteur; ?>%"></div>
                        </div>
                        <div class="evolution-label"><?php echo $moisLabels[$moisNum] ?? $moisNum; ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="two-col">
            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2>Répartition par statut</h2>
                        <p>État actuel des signalements</p>
                    </div>
                    <div class="panel-tag">Statuts</div>
                </div>
                <?php if (empty($statutsRapports)): ?>
                    <div class="empty-note">Aucun signalement enregistré</div>
                <?php else: ?>
                <div class="status-bars">
                    <?php foreach ($statutsRapports as $statut):
                        $pourcentage = $totalRapports > 0 ? round(($statut['total'] / $totalRapports) * 100) : 0;
                        $label = $statutLabels[$statut['statut']] ?? ucfirst($statut['statut']);
                        $color = $statutColors[$statut['statut']] ?? '#18E0F5';
                    ?>
                    <div class="status-bar-item">
                        <div class="status-bar-head">
                            <span><span class="dot" style="background: <?php echo $color; ?>;"></span><?php echo $label; ?></span>
                            <span style="color: <?php echo $color; ?>;"><?php echo $statut['total']; ?> (<?php echo $pourcentage; ?>%)</span>
                        </div>
                        <div class="status-bar-track">
                            <div class="status-bar-fill" data-width="<?php echo $pourcentage; ?>%" style="background: linear-gradient(90deg, <?php echo $color; ?>, <?php echo $color; ?>aa);"></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2>Répartition par priorité</h2>
                        <p>Niveaux de gravité des signalements</p>
                    </div>
                    <div class="panel-tag">Priorités</div>
                </div>
                <?php if (empty($prioritesRapports)): ?>
                    <div class="empty-note">Aucun signalement enregistré</div>
                <?php else: ?>
                <div class="status-bars">
                    <?php
                    $prioriteColors = ['#F5426C', '#F5A623', '#59A6FF', '#33D69F', '#9c27b0'];
                    foreach ($prioritesRapports as $index => $priorite):
                        $pourcentage = $totalRapports > 0 ? round(($priorite['total'] / $totalRapports) * 100) : 0;
                        $color = $prioriteColors[$index % count($prioriteColors)];
                    ?>
                    <div class="status-bar-item">
                        <div class="status-bar-head">
                            <span><span class="dot" style="background: <?php echo $color; ?>;"></span><?php echo ucfirst($priorite['priorite']); ?></span>
                            <span style="color: <?php echo $color; ?>;"><?php echo $priorite['total']; ?> (<?php echo $pourcentage; ?>%)</span>
                        </div>
                        <div class="status-bar-track">
                            <div class="status-bar-fill" data-width="<?php echo $pourcentage; ?>%" style="background: linear-gradient(90deg, <?php echo $color; ?>, <?php echo $color; ?>aa);"></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="two-col">
            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2>Répartition par catégorie</h2>
                        <p>Types de signalements les plus fréquents</p>
                    </div>
                    <div class="panel-tag">Catégories</div>
                </div>
                <?php if (empty($categoriesRapports)): ?>
                    <div class="empty-note">Aucun signalement enregistré</div>
                <?php else: ?>
                <?php
                $catColors = ['#18E0F5', '#ffc700', '#32d583', '#4ecdc4', '#9c27b0', '#ff6b6b'];
                $catIcons = ['fa-road', 'fa-lightbulb', 'fa-trash', 'fa-tree', 'fa-car', 'fa-bell'];
                foreach ($categoriesRapports as $index => $cat):
                    $percentage = $totalRapports > 0 ? round(($cat['total'] / $totalRapports) * 100) : 0;
                    $color = $catColors[$index % count($catColors)];
                    $icon = $catIcons[$index % count($catIcons)];
                ?>
                <div class="category-item">
                    <div class="category-info">
                        <div class="category-icon" style="color: <?php echo $color; ?>;">
                            <i class="fas <?php echo $icon; ?>"></i>
                        </div>
                        <div>
                            <div class="category-name"><?php echo ucfirst(htmlspecialchars($cat['categorie_id'])); ?></div>
                            <div class="category-meta"><?php echo $cat['total']; ?> signalements (<?php echo $percentage; ?>%)</div>
                        </div>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" data-width="<?php echo $percentage; ?>%" style="background: linear-gradient(90deg, <?php echo $color; ?>, <?php echo $color; ?>aa);"></div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2>Utilisateurs les plus actifs</h2>
                        <p>Top 5 par nombre de signalements créés pour <?php echo htmlspecialchars($labelEntreprise); ?></p>
                    </div>
                    <div class="panel-tag">Classement</div>
                </div>
                <?php if (empty($topUtilisateurs)): ?>
                    <div class="empty-note">Aucune donnée disponible</div>
                <?php else: ?>
                <ul class="top-users-list">
                    <?php foreach ($topUtilisateurs as $index => $u):
                        $largeur = $maxTopUtilisateur > 0 ? round(($u['total'] / $maxTopUtilisateur) * 100) : 0;
                    ?>
                    <li class="top-user-item">
                        <div class="top-user-rank">#<?php echo $index + 1; ?></div>
                        <div class="top-user-body">
                            <div class="top-user-name"><?php echo htmlspecialchars($u['nom']); ?></div>
                            <div class="top-user-bar-track">
                                <div class="top-user-bar-fill" data-width="<?php echo $largeur; ?>%"></div>
                            </div>
                        </div>
                        <div class="top-user-count"><?php echo $u['total']; ?> rapport(s)</div>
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

    <script src="script/Cityguard-admin-statistiques.js"></script>
</body>

</html>