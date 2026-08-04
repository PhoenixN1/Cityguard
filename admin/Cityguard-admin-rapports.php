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

$filtre_statut = isset($_GET['statut']) ? $_GET['statut'] : '';
$filtre_priorite = isset($_GET['priorite']) ? $_GET['priorite'] : '';
$filtre_categorie = isset($_GET['categorie']) ? $_GET['categorie'] : '';
$filtre_temps = isset($_GET['temps']) ? $_GET['temps'] : '';

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM rapports r WHERE $filtreEntrepriseSql");
    $stmt->execute($filtreEntrepriseParams);
    $totalRapports = (int) $stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM rapports r WHERE $filtreEntrepriseSql AND r.priorite = 'critique'");
    $stmt->execute($filtreEntrepriseParams);
    $rapportsUrgents = (int) $stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM rapports r WHERE $filtreEntrepriseSql AND r.statut = 'en_attente'");
    $stmt->execute($filtreEntrepriseParams);
    $rapportsEnAttente = (int) $stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM rapports r WHERE $filtreEntrepriseSql AND r.statut = 'en_cours'");
    $stmt->execute($filtreEntrepriseParams);
    $rapportsEnCours = (int) $stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM rapports r WHERE $filtreEntrepriseSql AND r.statut = 'resolu'");
    $stmt->execute($filtreEntrepriseParams);
    $rapportsResolus = (int) $stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM rapports r WHERE $filtreEntrepriseSql AND DATE(r.date_creation) = CURDATE()");
    $stmt->execute($filtreEntrepriseParams);
    $nouveauxRapports = (int) $stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM rapports r WHERE $filtreEntrepriseSql AND r.priorite = 'critique'");
    $stmt->execute($filtreEntrepriseParams);
    $critiquePriorite = (int) $stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM rapports r WHERE $filtreEntrepriseSql AND r.priorite = 'haute'");
    $stmt->execute($filtreEntrepriseParams);
    $hautePriorite = (int) $stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM rapports r WHERE $filtreEntrepriseSql AND r.priorite = 'moyenne'");
    $stmt->execute($filtreEntrepriseParams);
    $moyennePriorite = (int) $stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM rapports r WHERE $filtreEntrepriseSql AND r.priorite = 'faible'");
    $stmt->execute($filtreEntrepriseParams);
    $faiblePriorite = (int) $stmt->fetch()['total'];

    $sql = "SELECT r.* FROM rapports r WHERE $filtreEntrepriseSql";
    $params = $filtreEntrepriseParams;

    if (!empty($filtre_statut)) {
        $sql .= " AND r.statut = :statut";
        $params[':statut'] = $filtre_statut;
    }
    if (!empty($filtre_priorite)) {
        $sql .= " AND r.priorite = :priorite";
        $params[':priorite'] = $filtre_priorite;
    }
    if (!empty($filtre_categorie)) {
        $sql .= " AND r.categorie_id = :categorie";
        $params[':categorie'] = $filtre_categorie;
    }
    if (!empty($filtre_temps)) {
        switch ($filtre_temps) {
            case 'aujourd_hui':
                $sql .= " AND DATE(r.date_creation) = CURDATE()";
                break;
            case 'hier':
                $sql .= " AND DATE(r.date_creation) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
                break;
            case '7_jours':
                $sql .= " AND r.date_creation >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
                break;
            case '30_jours':
                $sql .= " AND r.date_creation >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
                break;
            case 'ce_mois':
                $sql .= " AND MONTH(r.date_creation) = MONTH(CURDATE()) AND YEAR(r.date_creation) = YEAR(CURDATE())";
                break;
            case 'mois_dernier':
                $sql .= " AND MONTH(r.date_creation) = MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)) AND YEAR(r.date_creation) = YEAR(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))";
                break;
        }
    }
    $sql .= " ORDER BY r.date_creation DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $tousRapports = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT r.categorie_id, COUNT(*) as total FROM rapports r WHERE $filtreEntrepriseSql GROUP BY r.categorie_id ORDER BY total DESC LIMIT 5");
    $stmt->execute($filtreEntrepriseParams);
    $top5Categories = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT DISTINCT r.categorie_id FROM rapports r WHERE $filtreEntrepriseSql ORDER BY r.categorie_id ASC");
    $stmt->execute($filtreEntrepriseParams);
    $categoriesDisponibles = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $sqlDetails = "SELECT r.*, u.nom, u.email, u.telephone, u.numero_carte_nationale
                    FROM rapports r LEFT JOIN utilisateurs u ON r.utilisateur_id = u.id
                    WHERE $filtreEntrepriseSql
                    ORDER BY r.date_creation DESC";
    $stmt_all_details = $pdo->prepare($sqlDetails);
    $stmt_all_details->execute($filtreEntrepriseParams);
    $allRapportsDetails = $stmt_all_details->fetchAll(PDO::FETCH_ASSOC);
    $rapportsDetailsById = [];
    foreach ($allRapportsDetails as $rapport) {
        $rapportsDetailsById[$rapport['id']] = $rapport;
    }
} catch (PDOException $e) {
    error_log('Erreur BDD Rapports : ' . $e->getMessage());
    die("Une erreur est survenue lors du chargement des rapports.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_statut'])) {
    $rapport_id = (int) ($_POST['rapport_id'] ?? 0);
    $nouveau_statut = $_POST['nouveau_statut'] ?? '';
    $statutsValides = ['en_attente', 'en_cours', 'resolu'];

    if ($rapport_id > 0 && in_array($nouveau_statut, $statutsValides, true)) {
        try {
            $stmt = $pdo->prepare("SELECT categorie_id FROM rapports WHERE id = :id");
            $stmt->execute([':id' => $rapport_id]);
            $rapportCible = $stmt->fetch();

            $categorieNormalisee = $rapportCible ? normaliser_texte($rapportCible['categorie_id']) : null;
            $autorise = $categorieNormalisee !== null && in_array($categorieNormalisee, $categoriesEntreprise, true);

            if ($autorise) {
                $stmt = $pdo->prepare("UPDATE rapports SET statut = :statut WHERE id = :id");
                $stmt->execute([':statut' => $nouveau_statut, ':id' => $rapport_id]);
                header('Location: Cityguard-admin-rapports.php?success=1');
                exit();
            } else {
                header('Location: Cityguard-admin-rapports.php?error=acces_refuse');
                exit();
            }
        } catch (PDOException $e) {
            error_log('Erreur mise a jour statut : ' . $e->getMessage());
            $error_message = "Erreur lors de la mise a jour.";
        }
    } else {
        header('Location: Cityguard-admin-rapports.php?error=donnees_invalides');
        exit();
    }
}

function tempsEcoule($date)
{
    $dateCreation = strtotime($date);
    $maintenant = time();
    $diff = $maintenant - $dateCreation;
    $jours = floor($diff / 86400);
    $heures = floor(($diff % 86400) / 3600);
    $minutes = floor(($diff % 3600) / 60);
    if ($jours > 0)
        return "Il y a " . $jours . " jour" . ($jours > 1 ? "s" : "");
    if ($heures > 0)
        return "Il y a " . $heures . " heure" . ($heures > 1 ? "s" : "");
    return "Il y a " . $minutes . " minute" . ($minutes > 1 ? "s" : "");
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
function getIconeStatut($statut)
{
    return match ($statut) {
        'en_attente' => 'fa-clock', 'en_cours' => 'fa-spinner', 'resolu' => 'fa-check-circle', default => 'fa-question'
    };
}
function getPriorityIcon($priorite)
{
    return match ($priorite) {
        'critique' => '🔴', 'haute' => '🟠', 'moyenne' => '🟡', 'faible' => '🟢', default => '⚪'
    };
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CityGuard - Rapports Admin</title>
    <link rel="shortcut icon" href="images/logo-admin.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap"
        rel="stylesheet">
<link rel="stylesheet" href="style/Cityguard-admin-rapports.css">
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
                <li class="active"><i class="fas fa-file-lines"></i>Rapports</li>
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
                <li><i class="fas fa-arrow-right-from-bracket"></i>Deconnexion</li>
            </a>
        </ul>
    </div>
    <div class="main-content">
        <div class="topbar">
            <div class="topbar-left">
                <h1>Gestion des Rapports</h1>
                <p>Console <?php echo htmlspecialchars($labelEntreprise); ?> // Securite urbaine</p>
            </div>
            <div class="topbar-right">
                <div class="clock" id="clock">--:--:--</div>
                <div class="avatar"><?php echo strtoupper(substr($adminName, 0, 1)); ?></div>
            </div>
        </div>
        <div class="page-description"><i class="fas fa-info-circle"></i>Cette page affiche uniquement les rapports de votre entreprise (<?php echo htmlspecialchars($labelEntreprise); ?>). Filtrez par statut, priorite ou categorie, et accedez a leur localisation sur la carte.</div>
        <div class="stat-grid">
            <div class="stat-card">
                <div class="stat-icon-wrap cyan"><i class="fas fa-file-alt"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Total rapports</div>
                    <div class="stat-value cyan"><?php echo $totalRapports; ?></div>
                </div>
            </div>
            <div class="stat-card urgent">
                <div class="stat-icon-wrap pink"><i class="fas fa-fire"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Urgents</div>
                    <div class="stat-value pink"><?php echo $rapportsUrgents; ?></div>
                </div>
            </div>
            <div class="stat-card warning">
                <div class="stat-icon-wrap orange"><i class="fas fa-clock"></i></div>
                <div class="stat-body">
                    <div class="stat-label">En attente</div>
                    <div class="stat-value orange"><?php echo $rapportsEnAttente; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-wrap blue"><i class="fas fa-spinner"></i></div>
                <div class="stat-body">
                    <div class="stat-label">En cours</div>
                    <div class="stat-value blue"><?php echo $rapportsEnCours; ?></div>
                </div>
            </div>
            <div class="stat-card success">
                <div class="stat-icon-wrap green"><i class="fas fa-check-circle"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Resolus</div>
                    <div class="stat-value green"><?php echo $rapportsResolus; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-wrap purple"><i class="fas fa-plus-circle"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Nouveaux du jour</div>
                    <div class="stat-value purple"><?php echo $nouveauxRapports; ?></div>
                </div>
            </div>
        </div>
        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Rapports par priorite</h2>
                    <p>Repartition des signalements selon l'urgence</p>
                </div>
                <div class="panel-tag">Analyse</div>
            </div>
            <div class="priority-grid">
                <div class="priority-card critique">
                    <div class="priority-icon">🔴</div>
                    <div>
                        <div class="priority-count"><?php echo $critiquePriorite; ?></div>
                        <div class="priority-label">Critique</div>
                    </div>
                </div>
                <div class="priority-card haute">
                    <div class="priority-icon">🟠</div>
                    <div>
                        <div class="priority-count"><?php echo $hautePriorite; ?></div>
                        <div class="priority-label">Haute</div>
                    </div>
                </div>
                <div class="priority-card moyenne">
                    <div class="priority-icon">🟡</div>
                    <div>
                        <div class="priority-count"><?php echo $moyennePriorite; ?></div>
                        <div class="priority-label">Moyenne</div>
                    </div>
                </div>
                <div class="priority-card faible">
                    <div class="priority-icon">🟢</div>
                    <div>
                        <div class="priority-count"><?php echo $faiblePriorite; ?></div>
                        <div class="priority-label">Faible</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="filters">
            <div class="panel-head">
                <div>
                    <h2><i class="fas fa-filter"></i> Filtres</h2>
                    <p>Affinez les resultats affiches</p>
                </div>
                <div class="panel-tag">Filtres</div>
            </div>
            <form method="GET" action="">
                <div class="filter-group">
                    <select name="statut">
                        <option value="">Tous les statuts</option>
                        <option value="en_attente" <?php echo $filtre_statut == 'en_attente' ? 'selected' : ''; ?>>En attente</option>
                        <option value="en_cours" <?php echo $filtre_statut == 'en_cours' ? 'selected' : ''; ?>>En cours</option>
                        <option value="resolu" <?php echo $filtre_statut == 'resolu' ? 'selected' : ''; ?>>Resolu</option>
                    </select>
                    <select name="priorite">
                        <option value="">Toutes les priorites</option>
                        <option value="faible" <?php echo $filtre_priorite == 'faible' ? 'selected' : ''; ?>>Faible</option>
                        <option value="moyenne" <?php echo $filtre_priorite == 'moyenne' ? 'selected' : ''; ?>>Moyenne</option>
                        <option value="haute" <?php echo $filtre_priorite == 'haute' ? 'selected' : ''; ?>>Haute</option>
                        <option value="critique" <?php echo $filtre_priorite == 'critique' ? 'selected' : ''; ?>>Critique</option>
                    </select>
                    <select name="categorie">
                        <option value="">Toutes les categories</option>
                        <?php foreach ($categoriesDisponibles as $catDisponible): ?>
                        <option value="<?php echo htmlspecialchars($catDisponible); ?>" <?php echo $filtre_categorie == $catDisponible ? 'selected' : ''; ?>><?php echo htmlspecialchars(ucfirst($catDisponible)); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="temps">
                        <option value="">Toutes les periodes</option>
                        <option value="aujourd_hui" <?php echo $filtre_temps == 'aujourd_hui' ? 'selected' : ''; ?>>Aujourd'hui</option>
                        <option value="hier" <?php echo $filtre_temps == 'hier' ? 'selected' : ''; ?>>Hier</option>
                        <option value="7_jours" <?php echo $filtre_temps == '7_jours' ? 'selected' : ''; ?>>7 derniers jours</option>
                        <option value="30_jours" <?php echo $filtre_temps == '30_jours' ? 'selected' : ''; ?>>30 derniers jours</option>
                        <option value="ce_mois" <?php echo $filtre_temps == 'ce_mois' ? 'selected' : ''; ?>>Ce mois-ci</option>
                        <option value="mois_dernier" <?php echo $filtre_temps == 'mois_dernier' ? 'selected' : ''; ?>>Mois dernier</option>
                    </select>
                    <button type="submit"><i class="fas fa-search"></i> Filtrer</button>
                    <button type="button" onclick="window.location.href='Cityguard-admin-rapports.php'"><i class="fas fa-redo"></i> Reinitialiser</button>
                </div>
            </form>
        </div>
        <div class="search-panel">
            <div class="panel-head">
                <div>
                    <h2><i class="fas fa-search"></i> Recherche rapide</h2>
                    <p>Recherchez parmi les rapports de votre entreprise</p>
                </div>
                <div class="panel-tag">Recherche</div>
            </div>
            <div class="search-container">
                <div class="search-input-wrapper">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" id="searchRapportsInput" class="search-input" placeholder="Rechercher par titre, description, categorie, utilisateur..." autocomplete="off" oninput="this.value=this.value.replace(/[^A-Za-zA-ÿ ]/g,'')">
                    <button id="clearSearchBtn" class="clear-search"><i class="fas fa-times"></i></button>
                    <button id="searchBtn" class="search-btn"><i class="fas fa-search"></i> Rechercher</button>
                </div>
                <div class="search-info">
                    <span class="search-count"><i class="fas fa-list"></i> <span id="searchResultCount"><?php echo count($tousRapports); ?></span> rapport(s) affiche(s)</span>
                    <span class="search-tips"><i class="fas fa-info-circle"></i> Tapez au moins 2 caracteres</span>
                </div>
            </div>
        </div>
        <div class="results-count">
            <p><i class="fas fa-list"></i> <strong id="filterResultCount"><?php echo count($tousRapports); ?></strong> rapport(s) trouve(s)</p>
        </div>
            <!-- <div class="panel">
                <div class="panel-head">
                    <div>
                        <h2><i class="fas fa-chart-pie"></i> Top 5 categories</h2>
                        <p>Les categories les plus signalees pour <?php echo htmlspecialchars($labelEntreprise); ?></p>
                    </div>
                    <div class="panel-tag">Top 5</div>
                </div>
                <div class="category-grid">
                    <?php if (empty($top5Categories)): ?>
                    <div style="grid-column:1/-1;text-align:center;padding:1.5rem;color:var(--muted)">Aucune categorie disponible</div>
                    <?php else: ?>
                    <?php
                    $icons = ['fa-road', 'fa-lightbulb', 'fa-trash', 'fa-tree', 'fa-exclamation-triangle'];
                    $colors = ['#18E0F5', '#ffc700', '#32d583', '#F5426C', '#9c27b0'];
                    foreach ($top5Categories as $index => $cat):
                        ?>
                        <div class="category-item">
                            <div class="category-icon" style="color:<?php echo $colors[$index % 5]; ?>"><i class="fas <?php echo $icons[$index % 5]; ?>"></i></div>
                            <div class="category-info">
                                <h4><?php echo htmlspecialchars(ucfirst($cat['categorie_id'])); ?></h4>
                                <p><?php echo $cat['total']; ?> signalements</p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div> -->
        <div class="no-results-message" id="noResultsMessage">
            <i class="fas fa-search"></i>
            <p>Aucun rapport trouve pour "<span class="search-term" id="searchTermDisplay"></span>"</p>
            <p style="font-size:0.9rem;margin-top:1rem"><i class="fas fa-lightbulb"></i> Essayez avec d'autres mots-cles ou reinitialisez la recherche</p>
        </div>
        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2><i class="fas fa-list"></i> Tous les rapports</h2>
                    <p>Cliquez sur une carte pour voir les details complets</p>
                </div>
                <div class="panel-tag">Liste</div>
            </div>
            <div class="rapports-grid">
                <?php if (empty($tousRapports)): ?>
                    <div style="grid-column:1/-1;text-align:center;padding:3rem;background:var(--panel);border-radius:14px;border:1px solid var(--line)">
                        <i class="fas fa-inbox" style="font-size:3rem;color:var(--accent);margin-bottom:1rem"></i>
                        <p style="color:var(--muted);font-size:1.1rem">Aucun rapport trouve avec les filtres selectionnes</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($tousRapports as $rapport): ?>
                        <div class="rapport-card" data-rapport-id="<?php echo $rapport['id']; ?>" style="border-left-color:<?php echo getCouleurPriorite($rapport['priorite']); ?>">
                            <div class="rapport-header">
                                <div>
                                    <div class="rapport-title"><?php echo htmlspecialchars($rapport['titre'] ?? 'Rapport #' . $rapport['id']); ?></div>
                                    <div class="rapport-date"><?php echo date('d/m/Y a H:i', strtotime($rapport['date_creation'])); ?></div>
                                    <div class="rapport-time"><?php echo tempsEcoule($rapport['date_creation']); ?></div>
                                </div>
                            </div>
                            <div class="rapport-info">
                                <div class="rapport-info-item"><i class="fas fa-tag"></i><span>Categorie: <?php echo htmlspecialchars($rapport['categorie_id']); ?></span></div>
                                <div class="rapport-info-item"><i class="fas fa-exclamation-circle"></i><span style="color:<?php echo getCouleurPriorite($rapport['priorite']); ?>">Priorite: <?php echo ucfirst($rapport['priorite']); ?></span></div>
                            </div>
                            <div class="rapport-description"><?php echo htmlspecialchars(substr($rapport['description'], 0, 150)) . (strlen($rapport['description']) > 150 ? '...' : ''); ?></div>
                            <div class="rapport-coordinates">
                                <div class="coordinate-item"><span><i class="fas fa-map-pin"></i> Lat</span><strong><?php echo number_format($rapport['latitude'], 6); ?></strong></div>
                                <div class="coordinate-item"><span><i class="fas fa-map-pin"></i> Lng</span><strong><?php echo number_format($rapport['longitude'], 6); ?></strong></div>
                            </div>
                            <div class="rapport-actions">
                                <button class="btn-statut" style="background:<?php echo getCouleurStatut($rapport['statut']); ?>"><i class="fas <?php echo getIconeStatut($rapport['statut']); ?>"></i> <?php echo strtoupper(str_replace('_', ' ', $rapport['statut'])); ?></button>
                                <a href="Cityguard-admin-carte.php?lat=<?php echo $rapport['latitude']; ?>&lng=<?php echo $rapport['longitude']; ?>" class="btn-localisation"><i class="fas fa-map-marker-alt"></i> VOIR SUR CARTE</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        <footer>© 2025 CityGuard Admin // Console securisee — v1.1 (multi-entreprise)</footer>
    </div>
    <div class="modal-overlay" id="modalOverlay">
        <div class="modal-container">
            <div class="modal-header">
                <h2><i class="fas fa-file-alt"></i> <span id="modalTitle">Details du rapport</span></h2>
                <button class="modal-close" id="modalClose"><i class="fas fa-times"></i></button>
            </div>
            <div class="modal-body" id="modalBody"></div>
        </div>
    </div>
    <script src="script/Cityguard-admin-rapports.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var rapportsData = <?php echo json_encode($rapportsDetailsById); ?>;
            var modalOverlay = document.getElementById('modalOverlay'), modalBody = document.getElementById('modalBody'), modalTitle = document.getElementById('modalTitle'), modalClose = document.getElementById('modalClose');
            function getInitiales(nom) { if (!nom) return 'A'; var p = nom.trim().split(' '); if (p.length >= 2) return (p[0][0] + p[1][0]).toUpperCase(); return p[0].substring(0, Math.min(2, p[0].length)).toUpperCase() }
            function formatDate(ds) { var d = new Date(ds); return d.toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' }) }
            function tempsEcoule(ds) { var dc = new Date(ds), m = new Date(), diff = Math.floor((m - dc) / 1000), j = Math.floor(diff / 86400), h = Math.floor((diff % 86400) / 3600), mi = Math.floor((diff % 3600) / 60); if (j > 0) return 'Il y a ' + j + ' jour' + (j > 1 ? 's' : ''); if (h > 0) return 'Il y a ' + h + ' heure' + (h > 1 ? 's' : ''); return 'Il y a ' + mi + ' minute' + (mi > 1 ? 's' : '') }
            function getCP(p) { var c = { 'critique': '#F5426C', 'haute': '#ff9500', 'moyenne': '#ffc700', 'faible': '#32d583' }; return c[p] || '#18E0F5' }
            function getCS(s) { var c = { 'en_attente': '#ff9500', 'en_cours': '#1e90ff', 'resolu': '#32d583' }; return c[s] || '#1a4d6e' }
            function getIS(s) { var i = { 'en_attente': 'fa-clock', 'en_cours': 'fa-spinner', 'resolu': 'fa-check-circle' }; return i[s] || 'fa-question' }
            function getPI(p) { var i = { 'critique': '🔴', 'haute': '🟠', 'moyenne': '🟡', 'faible': '🟢' }; return i[p] || '⚪' }
            function genModal(r) {
                return '<div class="detail-section"><h3><i class="fas fa-info-circle"></i> Informations principales</h3><div class="detail-grid"><div class="detail-item"><span class="detail-label"><i class="fas fa-tag"></i> Titre</span><span class="detail-value">' + (r.titre || 'Rapport #' + r.id) + '</span></div><div class="detail-item"><span class="detail-label"><i class="fas fa-list"></i> Categorie</span><span class="detail-value">' + r.categorie_id + '</span></div><div class="detail-item"><span class="detail-label"><i class="fas fa-calendar"></i> Date</span><span class="detail-value">' + formatDate(r.date_creation) + '</span></div><div class="detail-item"><span class="detail-label"><i class="fas fa-clock"></i> Il y a</span><span class="detail-value">' + tempsEcoule(r.date_creation) + '</span></div></div><div style="margin-top:1.5rem"><div class="detail-item"><span class="detail-label"><i class="fas fa-align-left"></i> Description</span><span class="detail-value large">' + (r.description || '').replace(/\\n/g, '<br>') + '</span></div></div></div><div class="detail-section"><h3><i class="fas fa-flag"></i> Priorite et Statut</h3><div class="detail-grid"><div class="detail-item"><span class="detail-label"><i class="fas fa-exclamation-triangle"></i> Priorite</span><span class="priority-badge" style="background:' + getCP(r.priorite) + ';">' + getPI(r.priorite) + ' ' + r.priorite.toUpperCase() + '</span></div><div class="detail-item"><span class="detail-label"><i class="fas fa-tasks"></i> Statut</span><span class="status-badge" style="background:' + getCS(r.statut) + ';"><i class="fas ' + getIS(r.statut) + '"></i> ' + r.statut.replace('_', ' ').toUpperCase() + '</span></div></div></div><div class="detail-section"><h3><i class="fas fa-map-marker-alt"></i> Localisation</h3><div class="detail-grid"><div class="detail-item"><span class="detail-label"><i class="fas fa-map-pin"></i> Latitude</span><span class="detail-value">' + parseFloat(r.latitude).toFixed(6) + '</span></div><div class="detail-item"><span class="detail-label"><i class="fas fa-map-pin"></i> Longitude</span><span class="detail-value">' + parseFloat(r.longitude).toFixed(6) + '</span></div></div><div style="margin-top:1rem"><a href="Cityguard-admin-carte.php?lat=' + r.latitude + '&lng=' + r.longitude + '" class="btn-localisation" style="display:inline-block;width:auto;padding:.75rem 1.5rem"><i class="fas fa-map-marker-alt"></i> Voir sur la carte</a></div></div>' + (r.nom ? '<div class="detail-section"><h3><i class="fas fa-user"></i> Signale par</h3><div class="user-info-card"><div class="user-avatar">' + getInitiales(r.nom) + '</div><div class="user-details"><h4>' + (r.nom || 'Utilisateur') + '</h4>' + (r.email ? '<p><i class="fas fa-envelope"></i> ' + r.email + '</p>' : '') + (r.numero_carte_nationale ? '<p><i class="fas fa-address-card"></i> ' + r.numero_carte_nationale + '</p>' : '') + (r.telephone ? '<p><i class="fas fa-phone"></i> ' + r.telephone + '</p>' : '') + '</div></div></div>' : '') + '<div class="detail-section"><div class="status-change-form"><h4><i class="fas fa-edit"></i> Modifier le statut</h4><form method="POST" action=""><input type="hidden" name="rapport_id" value="' + r.id + '"><input type="hidden" name="update_statut" value="1"><div class="status-options"><div class="status-radio"><input type="radio" id="sa_' + r.id + '" name="nouveau_statut" value="en_attente" ' + (r.statut === 'en_attente' ? 'checked' : '') + '><label for="sa_' + r.id + '"><i class="fas fa-clock"></i><br>En attente</label></div><div class="status-radio"><input type="radio" id="sc_' + r.id + '" name="nouveau_statut" value="en_cours" ' + (r.statut === 'en_cours' ? 'checked' : '') + '><label for="sc_' + r.id + '"><i class="fas fa-spinner"></i><br>En cours</label></div><div class="status-radio"><input type="radio" id="sr_' + r.id + '" name="nouveau_statut" value="resolu" ' + (r.statut === 'resolu' ? 'checked' : '') + '><label for="sr_' + r.id + '"><i class="fas fa-check-circle"></i><br>Resolu</label></div></div><button type="submit" class="btn-update-status"><i class="fas fa-save"></i> Enregistrer le changement</button></form></div></div>';
            }
            function openModal(rid) { var r = rapportsData[rid]; if (!r) return; modalTitle.textContent = 'Details du rapport #' + r.id; modalBody.innerHTML = genModal(r); modalOverlay.classList.add('active'); document.body.style.overflow = 'hidden' }
            function closeModal() { modalOverlay.classList.remove('active'); document.body.style.overflow = 'auto' }
            document.querySelectorAll('.rapport-card').forEach(function (c) { c.style.cursor = 'pointer'; c.addEventListener('click', function (e) { if (e.target.closest('.btn-statut') || e.target.closest('.btn-localisation')) return; var rid = this.dataset.rapportId; if (rid) openModal(rid) }) })
            if (modalClose) modalClose.addEventListener('click', closeModal);
            if (modalOverlay) modalOverlay.addEventListener('click', function (e) { if (e.target === modalOverlay) closeModal() });
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && modalOverlay.classList.contains('active')) closeModal() });
        });
    </script>

</body>

</html>