<?php
require 'connexion.php';
if (!isset($_SESSION['user'])) {
    header("Location: CityGuard-login-users.php");
    exit;
}
$user = $_SESSION['user']['username'];

$statsSql = "SELECT statut, COUNT(*) as total FROM rapports GROUP BY statut";
$statsStmt = $pdo->prepare($statsSql);
$statsStmt->execute();
$statsRows = $statsStmt->fetchAll();

$statTotal = 0;
$statPending = 0;
$statProgress = 0;
$statResolved = 0;
foreach ($statsRows as $row) {
    $statTotal += $row['total'];
    if ($row['statut'] == 'en_attente') $statPending = $row['total'];
    if ($row['statut'] == 'en_cours') $statProgress = $row['total'];
    if ($row['statut'] == 'resolu') $statResolved = $row['total'];
}

$sql = "SELECT * FROM rapports ORDER BY date_creation DESC LIMIT 3";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$rapports = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CityGuard - Tableau de Bord</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="shortcut icon" href="logo.png" type="image/png">
    <link rel="stylesheet" href="style/CityGuard-users.css">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">

</head>

<body>
    <div class="noise"></div>
    <div class="fog"><span></span><span></span></div>

    <button class="menu-btn" onclick="toggleMenu()"><i class="fas fa-bars"></i></button>

    <div class="sidebar" id="sidebar">
        <div class="brand">
            <div class="brand-badge"><img src="logo.png" alt=""></div>
            <div class="brand-name">CITY<span class="accent">GUARD</span></div>
        </div>
        <div class="sidebar-tag"><span></span>Réseau actif</div>
        <ul class="nav">
            <a href="CityGuard-users.php"><li class="active"><i class="fas fa-grid-2"></i>Tableau de Bord</li></a>
            <a href="CityGuard-users-rapport.php"><li><i class="fas fa-file-lines"></i>Rapport</li></a>
            <a href="CityGuard-users-carte.php"><li><i class="fas fa-map-location-dot"></i>Carte</li></a>
            <a href="CityGuard-users-suivi.php"><li><i class="fas fa-route"></i>Suivi</li></a>
            <a href="CityGuard-users-profil.php"><li><i class="fas fa-user"></i>Profil</li></a>
            <a href="CityGuard-users-logout.php"><li><i class="fas fa-arrow-right-from-bracket"></i>Déconnexion</li></a>
        </ul>
    </div>

    <div class="main-content">
        <div class="topbar">
            <div class="topbar-left">
                <h1>Bienvenue, <?php echo htmlspecialchars($user); ?></h1>
                <p>Réseau de sécurité urbaine // Meknès</p>
            </div>
            <div class="topbar-right">
                <div class="clock" id="clock">--:--:--</div>
                <div class="avatar"><?php echo strtoupper(substr($user, 0, 1)); ?></div>
            </div>
        </div>

        <div class="stat-grid">
            <div class="stat-card">
                <div class="stat-label">Total signalements</div>
                <div class="stat-value"><?php echo $statTotal; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">En attente</div>
                <div class="stat-value"><?php echo $statPending; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">En cours</div>
                <div class="stat-value"><?php echo $statProgress; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Résolus</div>
                <div class="stat-value pink"><?php echo $statResolved; ?></div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Carte Interactive</h2>
                    <p>Incidents signalés autour de vous</p>
                </div>
                <div class="panel-tag">Géolocalisation live</div>
            </div>
            <div id="mapContainer">
                <div id="map"></div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Signalement rapide</h2>
                    <p>Décrivez et localisez un incident en quelques secondes</p>
                </div>
            </div>
            <a href="cityguard-users-c-r.php" class="btn"><i class="fas fa-location-dot"></i>Signaler un problème</a>
        </div>

        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Historique des signalements</h2>
                    <p>Vos 3 derniers signalements</p>
                </div>
                <div class="panel-tag">Journal</div>
            </div>
            <ul class="log">
                <?php
                $index = 1;
                foreach ($rapports as $rapport) {
                    $titre = htmlspecialchars($rapport['titre']);
                    $categorie = htmlspecialchars($rapport['categorie_id']);
                    $statut = $rapport['statut'];
                    $priorite = htmlspecialchars($rapport['priorite']);
                    $date = htmlspecialchars($rapport['date_creation']);
                    $code = 'SIG-' . str_pad($index, 4, '0', STR_PAD_LEFT);

                    if ($statut == 'en_attente') {
                        $status_text = 'En attente';
                        $status_class = 'pending';
                    } elseif ($statut == 'en_cours') {
                        $status_text = 'En cours';
                        $status_class = 'progress';
                    } elseif ($statut == 'resolu') {
                        $status_text = 'Résolu';
                        $status_class = 'resolved';
                    }

                    echo "
                    <li class='log-item'>
                        <span class='log-id'>$code</span>
                        <div class='log-body'>
                            <strong>$titre</strong>
                            <div class='log-meta'><span>$categorie</span><span>Priorité $priorite</span><span>$date</span></div>
                        </div>
                        <span class='status $status_class'>$status_text</span>
                    </li>";
                    $index++;
                }
                ?>
            </ul>
        </div>

        <div class="panel">
            <div class="panel-head">
                <div>
                    <h2>Liens & Services</h2>
                    <p>Assistance et contacts utiles</p>
                </div>
            </div>
            <div class="services-grid">
                <a class="service-tile" href="tel:19">
                    <i class="fas fa-phone"></i>
                    <span>Contacter les autorités</span>
                </a>
                <a class="service-tile" href="mailto:support@cityguard.com">
                    <i class="fas fa-headset"></i>
                    <span>Support CityGuard</span>
                </a>
            </div>
        </div>

        <footer>
            © 2025 CityGuard // Mentions légales — CGU // v1.0 // support@cityguard.com
        </footer>
    </div>

    <script src="script/CityGuard-users.js"></script>
</body>

</html>