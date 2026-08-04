<?php
require 'connexion.php';
if (!isset($_SESSION['user'])) {
    header("Location: CityGuard-login-users.php");
    exit;
}



$user = $_SESSION['user'];
$user_id = $user['id'];


$sql_notif = "SELECT COUNT(*) as non_lues FROM notifications WHERE utilisateur_id = ? AND lu = 0";
$stmt_notif = $pdo->prepare($sql_notif);
$stmt_notif->execute([$user_id]);
$notif = $stmt_notif->fetch();
$notif_non_lues = $notif['non_lues'];
$sql_stats = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN statut = 'en_attente' THEN 1 ELSE 0 END) as en_attente,
    SUM(CASE WHEN statut = 'en_cours' THEN 1 ELSE 0 END) as en_cours,
    SUM(CASE WHEN statut = 'resolu' THEN 1 ELSE 0 END) as resolu
    FROM rapports WHERE utilisateur_id = ?";
$stmt_stats = $pdo->prepare($sql_stats);
$stmt_stats->execute([$user_id]);
$stats = $stmt_stats->fetch();

$filtre_statut = isset($_GET['statut']) ? $_GET['statut'] : '';
$filtre_priorite = isset($_GET['priorite']) ? $_GET['priorite'] : '';
$filtre_categorie = isset($_GET['categorie']) ? $_GET['categorie'] : '';

$sql = "SELECT * FROM rapports WHERE utilisateur_id = ?";
$params = [$user_id];

if ($filtre_statut) {
    $sql .= " AND statut = ?";
    $params[] = $filtre_statut;
}
if ($filtre_priorite) {
    $sql .= " AND priorite = ?";
    $params[] = $filtre_priorite;
}
if ($filtre_categorie) {
    $sql .= " AND categorie_id = ?";
    $params[] = $filtre_categorie;
}

$sql .= " ORDER BY date_creation DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rapports = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CityGuard - Suivi des Rapports</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="shortcut icon" href="logo.png" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="style/CityGuard-users-suivi.css">
    <link
        href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap"
        rel="stylesheet">

</head>

<body>
    <div class="noise"></div>
    <div class="fog"><span></span><span></span></div>

    <button class="menu-btn" onclick="toggleMenu()"><i class="fas fa-bars"></i></button>

    <a href="CityGuard-users-notification.php" class="notif-btn" title="Notifications">
        <i class="fas fa-bell"></i>
        <?php if ($notif_non_lues > 0): ?>
            <span class="notif-dot">
                <?php echo $notif_non_lues; ?>
            </span>
        <?php endif; ?>
    </a>

    <div class="sidebar" id="sidebar">
        <a class="brand" href="CityGuard-users.php">
            <div class="brand-badge"><i class="fas fa-shield-halved"></i></div>
            <div class="brand-name">CITY<span class="accent">GUARD</span></div>
        </a>
        <div class="sidebar-tag"><span></span>Réseau actif</div>
        <ul class="nav">
            <a href="CityGuard-users.php">
                <li><i class="fas fa-grid-2"></i>Tableau de Bord</li>
            </a>
            <a href="CityGuard-users-rapport.php">
                <li><i class="fas fa-file-lines"></i>Rapport</li>
            </a>
            <a href="CityGuard-users-carte.php">
                <li><i class="fas fa-map-location-dot"></i>Carte</li>
            </a>
            <a href="CityGuard-users-suivi.php">
                <li class="li-active"><i class="fas fa-route"></i>Suivi</li>
            </a>
            <a href="CityGuard-users-profil.php">
                <li><i class="fas fa-user"></i>Profil</li>
            </a>
            <a href="CityGuard-users-logout.php">
                <li><i class="fas fa-arrow-right-from-bracket"></i>Déconnexion</li>
            </a>
        </ul>
    </div>

    <div class="main-content">
        <div class="page-head">
            <h1><i class="fas fa-route"></i>Suivi de mes Rapports</h1>
            <p>Statuts, priorités et historique en un coup d'œil</p>
        </div>

        <div class="stats-container">
            <div class="stat-card">
                <i class="fas fa-clipboard-list"></i>
                <h3><?php echo $stats['total']; ?></h3>
                <p>Total des rapports</p>
            </div>
            <div class="stat-card attente">
                <i class="fas fa-clock"></i>
                <h3><?php echo $stats['en_attente']; ?></h3>
                <p>En attente</p>
            </div>
            <div class="stat-card cours">
                <i class="fas fa-spinner"></i>
                <h3><?php echo $stats['en_cours']; ?></h3>
                <p>En cours</p>
            </div>
            <div class="stat-card resolu">
                <i class="fas fa-check-circle"></i>
                <h3><?php echo $stats['resolu']; ?></h3>
                <p>Résolus</p>
            </div>
        </div>

        <div class="filters">
            <h2><i class="fas fa-filter"></i>Filtres</h2>
            <form method="GET" action="">
                <div class="filter-group">
                    <select name="statut">
                        <option style="background: #0a1620;" value="">Tous les statuts</option>
                        <option style="background: #0a1620;" value="en_attente" <?php echo $filtre_statut == 'en_attente' ? 'selected' : ''; ?>>En attente</option>
                        <option style="background: #0a1620;" value="en_cours" <?php echo $filtre_statut == 'en_cours' ? 'selected' : ''; ?>>En cours</option>
                        <option style="background: #0a1620;" value="resolu" <?php echo $filtre_statut == 'resolu' ? 'selected' : ''; ?>>Résolu</option>
                    </select>

                    <select name="priorite">
                        <option style="background: #0a1620;" value="">Toutes les priorités</option>
                        <option style="background: #0a1620;" value="faible" <?php echo $filtre_priorite == 'faible' ? 'selected' : ''; ?>>Faible</option>
                        <option style="background: #0a1620;" value="moyenne" <?php echo $filtre_priorite == 'moyenne' ? 'selected' : ''; ?>>Moyenne</option>
                        <option style="background: #0a1620;" value="haute" <?php echo $filtre_priorite == 'haute' ? 'selected' : ''; ?>>Haute</option>
                        <option style="background: #0a1620;" value="critique" <?php echo $filtre_priorite == 'critique' ? 'selected' : ''; ?>>Critique</option>
                    </select>

                    <select name="categorie">
                        <option style="background: #0a1620;" value="">Toutes les catégories</option>
                        <option style="background: #0a1620;" value="Eau" <?php echo $filtre_categorie == 'Eau' ? 'selected' : ''; ?>>Eau</option>
                        <option style="background: #0a1620;" value="Transport" <?php echo $filtre_categorie == 'Transport' ? 'selected' : ''; ?>>Transport</option>
                        <option style="background: #0a1620;" value="Electricité" <?php echo $filtre_categorie == 'Electricité' ? 'selected' : ''; ?>>Electricité</option>
                        <option style="background: #0a1620;" value="incendie" <?php echo $filtre_categorie == 'incendie' ? 'selected' : ''; ?>>Incendie</option>
                        <option style="background: #0a1620;" value="accident" <?php echo $filtre_categorie == 'accident' ? 'selected' : ''; ?>>Accident</option>
                        <option style="background: #0a1620;" value="probleme_routier" <?php echo $filtre_categorie == 'probleme_routier' ? 'selected' : ''; ?>>Problème routier</option>
                        <option style="background: #0a1620;" value="urgence_medicale" <?php echo $filtre_categorie == 'urgence_medicale' ? 'selected' : ''; ?>>Urgence médicale</option>
                    </select>

                    <button type="submit"><i class="fas fa-search"></i> Filtrer</button>
                    <button type="button" onclick="resetFilters()"><i class="fas fa-redo"></i> Réinitialiser</button>
                </div>
            </form>
        </div>

        <div class="rapports-container">
            <?php if (count($rapports) > 0): ?>
                <?php foreach ($rapports as $rapport): ?>
                    <div class="rapport-card">
                        <div class="rapport-header">
                            <div class="rapport-title">
                                <i class="fas fa-file-alt"></i><?php echo htmlspecialchars($rapport['titre']); ?>
                            </div>
                            <div class="rapport-badges">
                                <span class="badge <?php echo $rapport['statut']; ?>">
                                    <?php
                                    if ($rapport['statut'] == 'en_attente')
                                        echo 'En attente';
                                    elseif ($rapport['statut'] == 'en_cours')
                                        echo 'En cours';
                                    elseif ($rapport['statut'] == 'resolu')
                                        echo 'Résolu';
                                    ?>
                                </span>
                                <span class="badge <?php echo $rapport['priorite']; ?>">
                                    <?php echo ucfirst($rapport['priorite']); ?>
                                </span>
                            </div>
                        </div>

                        <div class="rapport-info">
                            <p><strong>Catégorie</strong> <?php echo htmlspecialchars($rapport['categorie_id']); ?></p>
                            <?php if ($rapport['latitude'] && $rapport['longitude']): ?>
                                <p><strong>Localisation</strong> <?php echo $rapport['latitude']; ?>,
                                    <?php echo $rapport['longitude']; ?>
                                </p>
                            <?php endif; ?>
                        </div>

                        <div class="rapport-description">
                            <strong>Description</strong>
                            <?php echo nl2br(htmlspecialchars($rapport['description'])); ?>
                        </div>

                        <div class="rapport-footer">
                            <span class="rapport-date">
                                <i class="fas fa-calendar-alt"></i>
                                <?php echo date('d/m/Y à H:i', strtotime($rapport['date_creation'])); ?>
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-rapports">
                    <i class="fas fa-inbox"></i>
                    <h2>Aucun rapport trouvé</h2>
                    <p>Vous n'avez pas encore créé de rapport ou aucun rapport ne correspond à vos filtres.</p>
                    <a href="cityguard-users-c-r.php" class="btn-create"><i class="fas fa-plus"></i>Créer un rapport</a>
                </div>
            <?php endif; ?>
        </div>

        <footer>
            © 2025 CityGuard // Vos rapports sont sécurisés et traités avec confidentialité
        </footer>
    </div>

    <script src="script/CityGuard-users-suivi.js"></script>
    <script>
        const rapports = <?php echo json_encode($rapports); ?>;</script>
</body>

</html>