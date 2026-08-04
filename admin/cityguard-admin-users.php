<?php
session_start();
require_once 'connexion.php';
require_once 'config_entreprises.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: Cityguard-admin-connexion.php');
    exit();
}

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

$filtreEntreprise = construire_filtre_categorie($typeEntreprise, 'r');
$filtreSql = $filtreEntreprise['sql'];
$filtreParamsBase = $filtreEntreprise['params'];

function utilisateurAppartientEntreprise(PDO $pdo, int $userId, array $filtre): bool
{
    $sql = "SELECT COUNT(*) as total FROM rapports r WHERE r.utilisateur_id = ? AND {$filtre['sql']}";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_merge([$userId], $filtre['params']));
    return (int) $stmt->fetch()['total'] > 0;
}

$filtre_date = isset($_GET['date']) ? $_GET['date'] : '';
$filtre_statut = isset($_GET['statut']) ? $_GET['statut'] : '';

try {
    $sql = "SELECT COUNT(DISTINCT u.id) as total FROM utilisateurs u INNER JOIN rapports r ON u.id = r.utilisateur_id AND $filtreSql";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($filtreParamsBase);
    $totalUtilisateurs = (int) $stmt->fetch()['total'];

    $sql = "SELECT COUNT(DISTINCT u.id) as total FROM utilisateurs u INNER JOIN rapports r ON u.id = r.utilisateur_id AND $filtreSql WHERE u.statut = 'actif'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($filtreParamsBase);
    $utilisateursActifs = (int) $stmt->fetch()['total'];

    $sql = "SELECT COUNT(DISTINCT u.id) as total FROM utilisateurs u INNER JOIN rapports r ON u.id = r.utilisateur_id AND $filtreSql WHERE u.statut = 'bloque'";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($filtreParamsBase);
    $utilisateursBloques = (int) $stmt->fetch()['total'];

    $sql = "SELECT COUNT(DISTINCT u.id) as total FROM utilisateurs u INNER JOIN rapports r ON u.id = r.utilisateur_id AND $filtreSql WHERE DATE(u.date_creation) = CURDATE()";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($filtreParamsBase);
    $nouveauxAujourdhui = (int) $stmt->fetch()['total'];

    $sql = "SELECT COUNT(DISTINCT u.id) as total FROM utilisateurs u INNER JOIN rapports r ON u.id = r.utilisateur_id AND $filtreSql WHERE u.date_creation >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($filtreParamsBase);
    $nouveaux7Jours = (int) $stmt->fetch()['total'];

    $sql = "SELECT COUNT(DISTINCT u.id) as total FROM utilisateurs u INNER JOIN rapports r ON u.id = r.utilisateur_id AND $filtreSql WHERE u.date_creation >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($filtreParamsBase);
    $nouveaux30Jours = (int) $stmt->fetch()['total'];

    $sql = "SELECT u.*, COUNT(r.id) as nombre_rapports
        FROM utilisateurs u
        INNER JOIN rapports r ON u.id = r.utilisateur_id AND $filtreSql
        WHERE 1=1";
    $params = $filtreParamsBase;

    if (!empty($filtre_statut)) {
        $sql .= " AND u.statut = ?";
        $params[] = $filtre_statut;
    }

    if (!empty($filtre_date)) {
        switch ($filtre_date) {
            case 'aujourd_hui':
                $sql .= " AND DATE(u.date_creation) = CURDATE()";
                break;
            case 'hier':
                $sql .= " AND DATE(u.date_creation) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
                break;
            case '7_jours':
                $sql .= " AND u.date_creation >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
                break;
            case '30_jours':
                $sql .= " AND u.date_creation >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
                break;
            case 'ce_mois':
                $sql .= " AND MONTH(u.date_creation) = MONTH(CURDATE()) AND YEAR(u.date_creation) = YEAR(CURDATE())";
                break;
        }
    }

    $sql .= " GROUP BY u.id ORDER BY u.date_creation DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Erreur de base de données : " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = isset($_POST['user_id']) ? (int) $_POST['user_id'] : 0;

    if ($user_id <= 0 || !utilisateurAppartientEntreprise($pdo, $user_id, $filtreEntreprise)) {
        $error_message = "Action non autorisée sur cet utilisateur.";
    } else {
        if (isset($_POST['bloquer_utilisateur'])) {
            try {
                $stmt = $pdo->prepare("UPDATE utilisateurs SET statut = 'bloque' WHERE id = :id");
                $stmt->execute([':id' => $user_id]);
                header('Location: Cityguard-admin-users.php?success=blocked');
                exit();
            } catch (PDOException $e) {
                $error_message = "Erreur : " . $e->getMessage();
            }
        }

        if (isset($_POST['debloquer_utilisateur'])) {
            try {
                $stmt = $pdo->prepare("UPDATE utilisateurs SET statut = 'actif' WHERE id = :id");
                $stmt->execute([':id' => $user_id]);
                header('Location: Cityguard-admin-users.php?success=unblocked');
                exit();
            } catch (PDOException $e) {
                $error_message = "Erreur : " . $e->getMessage();
            }
        }

        if (isset($_POST['supprimer_utilisateur'])) {
            try {
                $stmt = $pdo->prepare("DELETE FROM rapports WHERE utilisateur_id = :id");
                $stmt->execute([':id' => $user_id]);

                $stmt = $pdo->prepare("DELETE FROM utilisateurs WHERE id = :id");
                $stmt->execute([':id' => $user_id]);

                header('Location: Cityguard-admin-users.php?success=deleted');
                exit();
            } catch (PDOException $e) {
                $error_message = "Erreur : " . $e->getMessage();
            }
        }
    }
}

function getInitiales($nom)
{
    if (!$nom)
        return 'U';
    $parties = explode(' ', trim($nom));
    if (count($parties) >= 2) {
        return strtoupper(substr($parties[0], 0, 1) . substr($parties[1], 0, 1));
    }
    return strtoupper(substr($nom, 0, 2));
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
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CityGuard - Gestion Utilisateurs</title>
    <link rel="shortcut icon" href="images/logo-admin.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="style/Cityguard-admin-users.css">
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
        <div class="entreprise-badge"><i class="fas fa-building"></i><?php echo htmlspecialchars($labelEntreprise); ?>
        </div>
        <ul class="nav">
            <a href="Cityguard-admin.php">
                <li><i class="fas fa-box"></i>Tableau de Bord</li>
            </a>
            <a href="Cityguard-admin-rapports.php">
                <li><i class="fas fa-file-lines"></i>Rapports</li>
            </a>
            <a href="Cityguard-admin-carte.php">
                <li><i class="fas fa-map-location-dot"></i>Carte</li>
            </a>
            <a href="Cityguard-admin-users.php">
                <li class="active"><i class="fas fa-users"></i>Utilisateurs</li>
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
                <h1>Gestion des Utilisateurs</h1>
                <p>Console <?php echo htmlspecialchars($labelEntreprise); ?> // Sécurité urbaine</p>
            </div>
        </div>

        <div class="page-description">
            <i class="fas fa-info-circle"></i>
            <p>Cette liste affiche uniquement les citoyens ayant créé au moins un signalement concernant
                <?php echo htmlspecialchars($labelEntreprise); ?>.
            </p>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php
                if ($_GET['success'] == 'blocked')
                    echo "Utilisateur bloqué avec succès";
                if ($_GET['success'] == 'unblocked')
                    echo "Utilisateur débloqué avec succès";
                if ($_GET['success'] == 'deleted')
                    echo "Utilisateur supprimé avec succès";
                ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error_message)): ?>
            <div class="alert alert-error">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <div class="stat-grid">
            <div class="stat-card">
                <div class="stat-icon-wrap cyan"><i class="fas fa-users"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Total utilisateurs</div>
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
            <div class="stat-card">
                <div class="stat-icon-wrap purple"><i class="fas fa-user-plus"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Nouveaux aujourd'hui</div>
                    <div class="stat-value purple"><?php echo $nouveauxAujourdhui; ?></div>
                </div>
            </div>
            <div class="stat-card warning">
                <div class="stat-icon-wrap orange"><i class="fas fa-calendar-week"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Nouveaux (7 jours)</div>
                    <div class="stat-value orange"><?php echo $nouveaux7Jours; ?></div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon-wrap blue"><i class="fas fa-calendar-alt"></i></div>
                <div class="stat-body">
                    <div class="stat-label">Nouveaux (30 jours)</div>
                    <div class="stat-value blue"><?php echo $nouveaux30Jours; ?></div>
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head"><i class="fas fa-filter"></i>Filtres</div>
            <form method="GET" action="">
                <div class="filter-group">
                    <select name="statut">
                        <option style="background:#0A1620;" value="">Tous les statuts</option>
                        <option style="background:#0A1620;" value="actif" <?php echo $filtre_statut == 'actif' ? 'selected' : ''; ?>>Actifs</option>
                        <option style="background:#0A1620;" value="bloque" <?php echo $filtre_statut == 'bloque' ? 'selected' : ''; ?>>Bloqués</option>
                    </select>

                    <select name="date">
                        <option style="background:#0A1620;" value="">Toutes les périodes</option>
                        <option style="background:#0A1620;" value="aujourd_hui" <?php echo $filtre_date == 'aujourd_hui' ? 'selected' : ''; ?>>Aujourd'hui</option>
                        <option style="background:#0A1620;" value="hier" <?php echo $filtre_date == 'hier' ? 'selected' : ''; ?>>Hier</option>
                        <option style="background:#0A1620;" value="7_jours" <?php echo $filtre_date == '7_jours' ? 'selected' : ''; ?>>7 derniers jours</option>
                        <option style="background:#0A1620;" value="30_jours" <?php echo $filtre_date == '30_jours' ? 'selected' : ''; ?>>30 derniers jours</option>
                        <option style="background:#0A1620;" value="ce_mois" <?php echo $filtre_date == 'ce_mois' ? 'selected' : ''; ?>>Ce mois-ci</option>
                    </select>

                    <button type="submit"><i class="fas fa-search"></i> Filtrer</button>
                    <button type="button" onclick="window.location.href='Cityguard-admin-users.php'">
                        <i class="fas fa-redo"></i> Réinitialiser
                    </button>
                </div>
            </form>
        </div>

        <div class="panel">
            <div class="panel-head"><i class="fas fa-search"></i>Recherche rapide</div>
            <div class="search-container">
                <div class="search-input-wrapper">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" id="searchUsersInput" class="search-input"
                        placeholder="Rechercher par nom, email, téléphone, carte nationale..." autocomplete="off">
                    <button id="clearSearchBtn" class="clear-search">
                        <i class="fas fa-times"></i>
                    </button>
                    <button id="searchBtn" class="search-btn">
                        <i class="fas fa-search"></i> Rechercher
                    </button>
                </div>
                <div class="search-info">
                    <span class="search-count">
                        <i class="fas fa-list"></i>
                        <span id="searchResultCount"><?php echo count($utilisateurs); ?></span> utilisateur(s)
                        affiché(s)
                    </span>
                    <span class="search-tips">
                        <i class="fas fa-info-circle"></i>
                        Tapez au moins 2 caractères
                    </span>
                </div>
            </div>
        </div>

        <div class="results-count">
            <i class="fas fa-list" style="color: var(--accent);"></i>
            <p><strong><?php echo count($utilisateurs); ?></strong> utilisateur(s) trouvé(s)</p>
        </div>

        <div class="no-results-message" id="noResultsMessage">
            <i class="fas fa-search"></i>
            <p>Aucun utilisateur trouvé pour "<span class="search-term" id="searchTermDisplay"></span>"</p>
            <p style="font-size: 0.9rem; margin-top: 1rem;">
                <i class="fas fa-lightbulb"></i>
                Essayez avec d'autres mots-clés ou réinitialisez la recherche
            </p>
        </div>

        <h2 class="section-title"><i class="fas fa-users"></i> Liste des utilisateurs</h2>
        <div class="users-grid">
            <?php if (empty($utilisateurs)): ?>
                <div class="empty-state">
                    <i class="fas fa-users-slash"></i>
                    <p>Aucun utilisateur n'a encore signalé un incident pour
                        <?php echo htmlspecialchars($labelEntreprise); ?>
                    </p>
                </div>
            <?php else: ?>
                <?php foreach ($utilisateurs as $user): ?>
                    <div class="user-card" data-user-id="<?php echo $user['id']; ?>">
                        <div class="user-card-header">
                            <div class="user-avatar">
                                <?php echo getInitiales($user['nom']); ?>
                            </div>
                            <div class="user-status <?php echo $user['statut']; ?>">
                                <i class="fas fa-circle"></i>
                                <?php echo ucfirst($user['statut']); ?>
                            </div>
                        </div>

                        <div class="user-card-body">
                            <h3 class="user-name"><?php echo htmlspecialchars($user['nom']); ?></h3>

                            <div class="user-info-item">
                                <i class="fas fa-id-card"></i>
                                <span><?php echo htmlspecialchars($user['numero_carte_nationale']); ?></span>
                            </div>

                            <div class="user-info-item">
                                <i class="fas fa-envelope"></i>
                                <span><?php echo htmlspecialchars($user['email']); ?></span>
                            </div>

                            <div class="user-info-item">
                                <i class="fas fa-phone"></i>
                                <span><?php echo htmlspecialchars($user['telephone']); ?></span>
                            </div>

                            <div class="user-info-item">
                                <i class="fas fa-calendar"></i>
                                <span>Inscrit <?php echo tempsEcoule($user['date_creation']); ?></span>
                            </div>

                            <div class="user-reports-count">
                                <i class="fas fa-file-alt"></i>
                                <strong><?php echo $user['nombre_rapports']; ?></strong> rapport(s) pour
                                <?php echo htmlspecialchars($labelEntreprise); ?>
                            </div>
                        </div>

                        <div class="user-card-footer">
                            <button class="btn-details" onclick="voirDetailsUtilisateur(<?php echo $user['id']; ?>)">
                                <i class="fas fa-eye"></i> Détails
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <footer>
            © 2025 CityGuard Admin // Console sécurisée — v1.1 (multi-entreprise)
        </footer>
    </div>

    <div class="modal-overlay" id="modalOverlay">
        <div class="modal-container">
            <div class="modal-header">
                <h2>
                    <i class="fas fa-user"></i>
                    <span id="modalTitle">Détails de l'utilisateur</span>
                </h2>
                <button class="modal-close" id="modalClose">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body" id="modalBody">
            </div>
        </div>
    </div>

    <script>
        const utilisateursData = <?php echo json_encode($utilisateurs); ?>;
    </script>
    <script src="script/Cityguard-admin-users.js"></script>
</body>

</html>