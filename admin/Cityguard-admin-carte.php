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

$lat_focus = isset($_GET['lat']) ? floatval($_GET['lat']) : null;
$lng_focus = isset($_GET['lng']) ? floatval($_GET['lng']) : null;

try {
    $sqlRapports = "SELECT r.*, u.nom, u.email, u.telephone
                     FROM rapports r
                     LEFT JOIN utilisateurs u ON r.utilisateur_id = u.id
                     WHERE $filtreEntrepriseSql
                     ORDER BY r.date_creation DESC";
    $stmt = $pdo->prepare($sqlRapports);
    $stmt->execute($filtreEntrepriseParams);
    $rapports = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM rapports r WHERE $filtreEntrepriseSql");
    $stmt->execute($filtreEntrepriseParams);
    $totalRapports = (int) $stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM rapports r WHERE $filtreEntrepriseSql AND r.priorite = 'critique'");
    $stmt->execute($filtreEntrepriseParams);
    $rapportsUrgents = (int) $stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM rapports r WHERE $filtreEntrepriseSql AND DATE(r.date_creation) = CURDATE()");
    $stmt->execute($filtreEntrepriseParams);
    $rapportsDuJour = (int) $stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM rapports r WHERE $filtreEntrepriseSql AND r.statut = 'en_attente'");
    $stmt->execute($filtreEntrepriseParams);
    $rapportsEnAttente = (int) $stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT r.priorite, COUNT(*) as count FROM rapports r WHERE $filtreEntrepriseSql GROUP BY r.priorite");
    $stmt->execute($filtreEntrepriseParams);
    $statsPriorite = [];
    while ($row = $stmt->fetch()) {
        $statsPriorite[$row['priorite']] = $row['count'];
    }

    $stmt = $pdo->prepare("SELECT r.statut, COUNT(*) as count FROM rapports r WHERE $filtreEntrepriseSql GROUP BY r.statut");
    $stmt->execute($filtreEntrepriseParams);
    $statsStatut = [];
    while ($row = $stmt->fetch()) {
        $statsStatut[$row['statut']] = $row['count'];
    }

    $stmt = $pdo->prepare("SELECT r.categorie_id, COUNT(*) as count FROM rapports r WHERE $filtreEntrepriseSql GROUP BY r.categorie_id");
    $stmt->execute($filtreEntrepriseParams);
    $statsCategorie = [];
    while ($row = $stmt->fetch()) {
        $statsCategorie[$row['categorie_id']] = $row['count'];
    }

    $stmt = $pdo->prepare("SELECT DISTINCT r.categorie_id FROM rapports r WHERE $filtreEntrepriseSql ORDER BY r.categorie_id ASC");
    $stmt->execute($filtreEntrepriseParams);
    $categoriesDisponibles = $stmt->fetchAll(PDO::FETCH_COLUMN);

} catch (PDOException $e) {
    error_log('Erreur BDD Carte : ' . $e->getMessage());
    die("Erreur de base de donnees : une erreur est survenue lors du chargement de la carte.");
}

function getCouleurPriorite($priorite)
{
    return match ($priorite) {
        'critique' => '#F5426C', 'haute' => '#ff9500', 'moyenne' => '#ffc700', 'faible' => '#32d583', default => '#18E0F5'
    };
}
function getCouleurStatut($statut)
{
    return match ($statut) {
        'en_attente' => '#ff9500', 'en_cours' => '#1e90ff', 'resolu' => '#32d583', default => '#1a4d6e'
    };
}
function tempsEcoule($date)
{
    $dc = strtotime($date);
    $m = time();
    $diff = $m - $dc;
    $j = floor($diff / 86400);
    $h = floor(($diff % 86400) / 3600);
    $mi = floor(($diff % 3600) / 60);
    if ($j > 0)
        return "Il y a " . $j . " jour" . ($j > 1 ? "s" : "");
    if ($h > 0)
        return "Il y a " . $h . " heure" . ($h > 1 ? "s" : "");
    return "Il y a " . $mi . " minute" . ($mi > 1 ? "s" : "");
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CityGuard - Carte Interactive</title>
    <link rel="shortcut icon" href="images/logo-admin.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css" />
    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/leaflet.markercluster/1.5.3/MarkerCluster.css" />
    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/leaflet.markercluster/1.5.3/MarkerCluster.Default.css" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="style/Cityguard-admin-carte.css">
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
            <a href="Cityguard-admin.php">
                <li><i class="fas fa-box"></i>Tableau de Bord</li>
            </a>
            <a href="Cityguard-admin-rapports.php">
                <li><i class="fas fa-file-lines"></i>Rapports</li>
            </a>
            <a href="Cityguard-admin-carte.php">
                <li class="active"><i class="fas fa-map-location-dot"></i>Carte</li>
            </a>
            <a href="Cityguard-admin-users.php">
                <li><i class="fas fa-users"></i>Utilisateurs</li>
            </a>
            <a href="Cityguard-admin-statistiques.php">
                <li><i class="fas fa-chart-bar"></i>Statistiques</li>
            </a>
            <a href="cityGuard-admin-logout.php">
                <li><i class="fas fa-arrow-right-from-bracket"></i>Deconnexion</li>
            </a>
        </ul>
    </div>
    <div class="main-content">
        <div class="topbar">
            <div class="topbar-left">
                <h1>Carte Interactive</h1>
                <p>Console <?php echo htmlspecialchars($labelEntreprise); ?> // Securite urbaine</p>
            </div>
            <div class="topbar-right">
                <div class="clock" id="clock">--:--:--</div>
                <div class="avatar"><?php echo strtoupper(substr($adminName, 0, 1)); ?></div>
            </div>
        </div>
        <div class="page-description"><i class="fas fa-info-circle"></i>Cette carte affiche uniquement les rapports
            de votre entreprise (<?php echo htmlspecialchars($labelEntreprise); ?>). Utilisez les filtres pour
            afficher les rapports selon leur priorite, statut ou categorie.</div>
        <div class="stat-grid">
            <div class="stat-card">
                <div class="stat-icon-wrap cyan"><i class="fas fa-map-marked-alt"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Rapports sur la carte</div>
                    <div class="stat-value cyan" id="totalRapportsCarte"><?php echo $totalRapports; ?></div>
                </div>
            </div>
            <div class="stat-card urgent">
                <div class="stat-icon-wrap pink"><i class="fas fa-fire"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Rapports critiques</div>
                    <div class="stat-value pink"><?php echo $rapportsUrgents; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-wrap cyan"><i class="fas fa-calendar-day"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Rapports du jour</div>
                    <div class="stat-value cyan"><?php echo $rapportsDuJour; ?></div>
                </div>
            </div>
            <div class="stat-card warning">
                <div class="stat-icon-wrap orange"><i class="fas fa-clock"></i></div>
                <div class="stat-body">
                    <div class="stat-label">En attente</div>
                    <div class="stat-value orange"><?php echo $rapportsEnAttente; ?></div>
                </div>
            </div>
        </div>
        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2><i class="fas fa-filter"></i> Filtres de la carte</h2>
                    <p>Affinez les marqueurs affiches</p>
                </div>
                <div class="panel-tag">Filtres</div>
            </div>
            <div class="filter-grid">
                <div class="filter-section">
                    <h3><i class="fas fa-exclamation-triangle"></i> Priorite</h3>
                    <div class="filter-options">
                        <label class="filter-checkbox"><input type="checkbox" class="filter-priorite" value="critique"
                                checked><span class="checkbox-label" style="border-left-color:var(--danger)"><i
                                    class="fas fa-circle" style="color:var(--danger)"></i> Critique
                                (<?php echo $statsPriorite['critique'] ?? 0; ?>)</span></label>
                        <label class="filter-checkbox"><input type="checkbox" class="filter-priorite" value="haute"
                                checked><span class="checkbox-label" style="border-left-color:var(--warning)"><i
                                    class="fas fa-circle" style="color:var(--warning)"></i> Haute
                                (<?php echo $statsPriorite['haute'] ?? 0; ?>)</span></label>
                        <label class="filter-checkbox"><input type="checkbox" class="filter-priorite" value="moyenne"
                                checked><span class="checkbox-label" style="border-left-color:#ffc700"><i
                                    class="fas fa-circle" style="color:#ffc700"></i> Moyenne
                                (<?php echo $statsPriorite['moyenne'] ?? 0; ?>)</span></label>
                        <label class="filter-checkbox"><input type="checkbox" class="filter-priorite" value="faible"
                                checked><span class="checkbox-label" style="border-left-color:var(--ok)"><i
                                    class="fas fa-circle" style="color:var(--ok)"></i> Faible
                                (<?php echo $statsPriorite['faible'] ?? 0; ?>)</span></label>
                    </div>
                </div>
                <div class="filter-section">
                    <h3><i class="fas fa-tasks"></i> Statut</h3>
                    <div class="filter-options">
                        <label class="filter-checkbox"><input type="checkbox" class="filter-statut" value="en_attente"
                                checked><span class="checkbox-label" style="border-left-color:var(--warning)"><i
                                    class="fas fa-clock" style="color:var(--warning)"></i> En attente
                                (<?php echo $statsStatut['en_attente'] ?? 0; ?>)</span></label>
                        <label class="filter-checkbox"><input type="checkbox" class="filter-statut" value="en_cours"
                                checked><span class="checkbox-label" style="border-left-color:#1e90ff"><i
                                    class="fas fa-spinner" style="color:#1e90ff"></i> En cours
                                (<?php echo $statsStatut['en_cours'] ?? 0; ?>)</span></label>
                        <label class="filter-checkbox"><input type="checkbox" class="filter-statut" value="resolu"
                                checked><span class="checkbox-label" style="border-left-color:var(--ok)"><i
                                    class="fas fa-check-circle" style="color:var(--ok)"></i> Resolu
                                (<?php echo $statsStatut['resolu'] ?? 0; ?>)</span></label>
                    </div>
                </div>
                <div class="filter-section">
                    <h3><i class="fas fa-list"></i> Categorie</h3>
                    <div class="filter-options">
                        <?php if (empty($categoriesDisponibles)): ?>
                        <p style="color:var(--muted);font-size:.85rem">Aucune categorie disponible</p>
                        <?php else: ?>
                        <?php foreach ($categoriesDisponibles as $cat): ?>
                            <label class="filter-checkbox"><input type="checkbox" class="filter-categorie"
                                    value="<?php echo htmlspecialchars($cat); ?>" checked><span class="checkbox-label"><i class="fas fa-tag"
                                        style="color:var(--accent)"></i> <?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $cat))); ?>
                                    (<?php echo $statsCategorie[$cat] ?? 0; ?>)</span></label>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="filter-actions">
                <button id="btnResetFilters" class="btn-action btn-secondary"><i class="fas fa-redo"></i> Reinitialiser
                    les filtres</button>
                <button id="btnRecenterMap" class="btn-action btn-primary"><i class="fas fa-expand"></i> Recentrer la
                    carte</button>
                <button id="btnShowAll" class="btn-action btn-primary"><i class="fas fa-eye"></i> Afficher tous les
                    rapports</button>
            </div>
        </div>
        <div class="map-container">
            <div id="map"></div>
            <div class="map-legend">
                <h4><i class="fas fa-info-circle"></i> Legende</h4>
                <div class="legend-item"><i class="fas fa-map-marker-alt"
                        style="color:var(--danger)"></i><span>Critique</span></div>
                <div class="legend-item"><i class="fas fa-map-marker-alt"
                        style="color:var(--warning)"></i><span>Haute</span></div>
                <div class="legend-item"><i class="fas fa-map-marker-alt" style="color:#ffc700"></i><span>Moyenne</span>
                </div>
                <div class="legend-item"><i class="fas fa-map-marker-alt"
                        style="color:var(--ok)"></i><span>Faible</span></div>
            </div>
        </div>
        <footer>© 2025 CityGuard Admin // Console securisee — v1.1 (multi-entreprise)</footer>
    </div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>
    <script
        src="https://cdnjs.cloudflare.com/ajax/libs/leaflet.markercluster/1.5.3/leaflet.markercluster.min.js"></script>
    <script>
        var rapportsData = <?php echo json_encode($rapports); ?>;
        var latFocus = <?php echo $lat_focus !== null ? $lat_focus : 'null'; ?>;
        var lngFocus = <?php echo $lng_focus !== null ? $lng_focus : 'null'; ?>;
    </script>
    <script src="script/Cityguard-admin-carte.js"></script>

</body>

</html>