<?php
require 'connexion.php';
if (!isset($_SESSION['user']) || !is_array($_SESSION['user']) || !isset($_SESSION['user']['id'])) {
    header("Location: CityGuard-login-users.php");
    exit;
}

$rapport_id = isset($_GET['rapport_id']) ? intval($_GET['rapport_id']) : null;

if (!$rapport_id) {
    header("Location: CityGuard-users-rapport.php");
    exit;
}

$sql = "SELECT * FROM rapports WHERE id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$rapport_id]);
$rapport = $stmt->fetch();

if (!$rapport) {
    header("Location: CityGuard-users-rapport.php");
    exit;
}

$titre       = htmlspecialchars($rapport['titre']);
$description = htmlspecialchars($rapport['description']);
$categorie   = htmlspecialchars($rapport['categorie_id']);
$date        = htmlspecialchars(date('d F Y', strtotime($rapport['date_creation'])));

// Coordonnées : on s'assure qu'elles sont bien numériques avant de les réutiliser
// dans une URL (iframe OpenStreetMap) ou un calcul arithmétique.
$latRaw = is_numeric($rapport['latitude']) ? (float) $rapport['latitude'] : null;
$lngRaw = is_numeric($rapport['longitude']) ? (float) $rapport['longitude'] : null;
$latitude  = htmlspecialchars((string) $rapport['latitude']);
$longitude = htmlspecialchars((string) $rapport['longitude']);

// Le statut et la priorité viennent de la base : on les échappe avant tout
// affichage HTML (attribut de classe compris), pour éviter une injection si ces
// valeurs deviennent un jour éditables sans validation stricte.
$statut_raw     = htmlspecialchars($rapport['statut']);
$priorite_raw   = htmlspecialchars($rapport['priorite']);
$statut_label   = htmlspecialchars(ucfirst(str_replace('_', ' ', $rapport['statut'])));
$priorite_label = htmlspecialchars(ucfirst($rapport['priorite']));

$priorite_class = match (strtolower($rapport['priorite'] ?? '')) {
    'haute'   => 'haute',
    'moyenne' => 'moyenne',
    'basse'   => 'basse',
    default   => 'basse'
};

$statut_class = match ($rapport['statut'] ?? '') {
    'en_attente' => 'en_attente',
    'en_cours'   => 'en_cours',
    'resolu'     => 'resolu',
    'critique'   => 'critique',
    default      => 'en_attente'
};
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>CityGuard - Détail du Rapport</title>
    <link rel="shortcut icon" href="logo.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="style/CityGuard-users-voirplus.css">

</head>

<body>
    <div class="noise"></div>

    <button class="menu-btn" onclick="toggleMenu()"><i class="fas fa-bars"></i></button>
    <div class="overlay" id="overlay" onclick="closeMenu()"></div>

    <div class="sidebar" id="sidebar">
        <a class="brand" href="CityGuard-users.php">
            <div class="brand-badge"><i class="fas fa-shield-halved"></i></div>
            <div class="brand-name">CITY<span class="accent">GUARD</span></div>
        </a>
        <div class="sidebar-tag"><span></span>Réseau actif</div>
        <ul class="nav">
            <a href="CityGuard-users.php" onclick="closeMenu()"><li><i class="fas fa-grid-2"></i>Tableau de Bord</li></a>
            <a href="CityGuard-users-rapport.php" onclick="closeMenu()"><li class="li-active"><i class="fas fa-file-lines"></i>Rapport</li></a>
            <a href="CityGuard-users-carte.php" onclick="closeMenu()"><li><i class="fas fa-map-location-dot"></i>Carte</li></a>
            <a href="CityGuard-users-suivi.php" onclick="closeMenu()"><li><i class="fas fa-route"></i>Suivi</li></a>
            <a href="CityGuard-users-profil.php" onclick="closeMenu()"><li><i class="fas fa-user"></i>Profil</li></a>
            <a href="CityGuard-users-logout.php" onclick="closeMenu()"><li><i class="fas fa-arrow-right-from-bracket"></i>Déconnexion</li></a>
        </ul>
    </div>

    <div class="main-content">
        <div class="page-head">
            <h1><i class="fas fa-magnifying-glass"></i>Détail du Rapport</h1>
            <p>Informations complètes sur le signalement</p>
        </div>

        <a href="CityGuard-users-rapport.php" class="back-btn">
            <i class="fas fa-arrow-left"></i>Retour aux rapports
        </a>

        <div class="detail-card">
            <h2><i class="fas fa-file-lines"></i><?php echo $titre; ?></h2>

            <div class="badges-row">
                <span class="status <?php echo $statut_class; ?>"><?php echo $statut_label; ?></span>
                <span class="priorite <?php echo $priorite_class; ?>">
                    <i class="fas fa-flag"></i>Priorité : <?php echo $priorite_label; ?>
                </span>
            </div>

            <div class="detail-grid">
                <div class="detail-item">
                    <div class="label"><i class="fas fa-calendar-alt"></i>Date de création</div>
                    <div class="value"><?php echo $date; ?></div>
                </div>

                <div class="detail-item">
                    <div class="label"><i class="fas fa-tag"></i>Catégorie</div>
                    <div class="value"><?php echo $categorie; ?></div>
                </div>

                <div class="detail-item">
                    <div class="label"><i class="fas fa-map-pin"></i>Latitude</div>
                    <div class="value"><?php echo $latitude; ?></div>
                </div>

                <div class="detail-item">
                    <div class="label"><i class="fas fa-map-pin"></i>Longitude</div>
                    <div class="value"><?php echo $longitude; ?></div>
                </div>

                <div class="detail-item full-width">
                    <div class="label"><i class="fas fa-align-left"></i>Description</div>
                    <div class="value description-text"><?php echo nl2br($description); ?></div>
                </div>
            </div>

            <?php if ($latRaw !== null && $lngRaw !== null): ?>
            <div class="map-section">
                <div class="map-label">
                    <i class="fas fa-map-marked-alt"></i>Localisation du rapport
                </div>
                <iframe
                    src="https://www.openstreetmap.org/export/embed.html?bbox=<?php echo urlencode($lngRaw - 0.01); ?>,<?php echo urlencode($latRaw - 0.01); ?>,<?php echo urlencode($lngRaw + 0.01); ?>,<?php echo urlencode($latRaw + 0.01); ?>&layer=mapnik&marker=<?php echo urlencode($latRaw); ?>,<?php echo urlencode($lngRaw); ?>"
                    allowfullscreen
                    loading="lazy">
                </iframe>
            </div>
            <?php endif; ?>

            <div class="action-buttons">
                <a href="CityGuard-users-carte.php?rapport_id=<?php echo (int) $rapport_id; ?>" class="btn">
                    <i class="fas fa-map-marker-alt"></i>Voir sur la carte
                </a>
                <a href="CityGuard-users-rapport.php" class="btn ghost">
                    <i class="fas fa-list"></i>Tous les rapports
                </a>
            </div>
        </div>

        <footer>© 2025 CityGuard // Mentions légales — CGU // v1.0 // support@cityguard.com</footer>
    </div>

    <script>
        function toggleMenu() {
            document.getElementById("sidebar").classList.toggle("active");
            document.getElementById("overlay").classList.toggle("active");
        }

        function closeMenu() {
            document.getElementById("sidebar").classList.remove("active");
            document.getElementById("overlay").classList.remove("active");
        }

        window.addEventListener('resize', function () {
            if (window.innerWidth > 900) closeMenu();
        });
    </script>
</body>

</html>