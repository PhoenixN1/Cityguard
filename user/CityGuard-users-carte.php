<?php
require 'connexion.php';
if (!isset($_SESSION['user'])) {
    header("Location: CityGuard-login-users.php");
    exit;
}
$user = $_SESSION['user']['username'];

$sql = "SELECT * FROM rapports WHERE latitude IS NOT NULL AND longitude IS NOT NULL ORDER BY date_creation DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute();
$rapports = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CityGuard - Carte Interactive</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="shortcut icon" href="logo.png" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap"
        rel="stylesheet">

    <link rel="stylesheet" href="style/CityGuard-users-carte.css">
</head>

<body>
    <div class="noise"></div>

    <button class="menu-btn" onclick="toggleMenu()"><i class="fas fa-bars"></i></button>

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
                <li class="li-active"><i class="fas fa-map-location-dot"></i>Carte</li>
            </a>
            <a href="CityGuard-users-suivi.php">
                <li><i class="fas fa-route"></i>Suivi</li>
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
            <h1><i class="fas fa-map-marked-alt"></i>Carte Interactive</h1>
            <p>Visualisation des problèmes signalés dans la ville</p>
        </div>

        <div class="panel">
            <div class="info-box">
                <p><i class="fas fa-info-circle"></i><strong>Visualisez tous les problèmes signalés dans votre
                        ville.</strong></p>
                <p><i class="fa-solid fa-circle"></i>Chaque marqueur indique l'emplacement d'un problème.</p>
                <p><i class="fas fa-mouse-pointer"></i>Cliquez sur un marqueur pour voir les détails.</p>
                <p><i class="fas fa-crosshairs"></i>Utilisez le bouton ci-dessous pour vous localiser sur la carte.</p>
            </div>

            <div id="map"></div>

            <div class="map-controls">
                <button class="btn" onclick="locateMe()"><i class="fas fa-crosshairs"></i>Me localiser</button>
                <a class="btn ghost" href="CityGuard-users-trajet-carte.php"><i class="fa-solid fa-route"></i>Trajet de
                    voiture</a>
            </div>

            <div class="legend">
                <h3><i class="fas fa-list"></i>Légende des statuts</h3>
                <div class="legend-item">
                    <div class="legend-color status-pending"></div>En attente
                </div>
                <div class="legend-item">
                    <div class="legend-color status-progress"></div>En cours
                </div>
                <div class="legend-item">
                    <div class="legend-color status-resolved"></div>Résolu
                </div>
            </div>
        </div>

        <footer>© 2025 CityGuard // Mentions légales — CGU // v1.0 // support@cityguard.com</footer>
    </div>

    <script>
        const rapports = <?php echo json_encode($rapports); ?>;
    </script>
    <script src="script/cityguard-users-carte.js"></script>
</body>

</html>