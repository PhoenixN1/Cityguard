<?php
require 'connexion.php';
if (!isset($_SESSION['user']) || !is_array($_SESSION['user']) || !isset($_SESSION['user']['id'])) {
    header("Location: CityGuard-login-users.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>CityGuard - Rapports Utilisateur</title>
    <link rel="shortcut icon" href="logo.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style/CityGuard-users-rapport.css">

</head>

<body>
    <div class="noise"></div>
    <div class="fog"><span></span><span></span></div>

    <button class="menu-btn" onclick="toggleMenu()"><i class="fas fa-bars"></i></button>
    <div class="overlay" id="overlay" onclick="closeMenu()"></div>

    <div class="sidebar" id="sidebar">
        <div class="brand">
            <a href="CityGuard-users.php" style="display:flex;align-items:center;gap:.7rem;text-decoration:none;">
                <div class="brand-badge"><i class="fas fa-shield-halved"></i></div>
                <div class="brand-name">CITY<span class="accent">GUARD</span></div>
            </a>
        </div>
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

    <header>
        <h1><i class="fas fa-file-lines"></i>Mes Rapports</h1>
        <p>Historique complet de vos signalements</p>
    </header>

    <div class="toolbar">
        <div class="filter-buttons">
            <button class="filter-btn active" onclick="filterReports('tous')">Tous</button>
            <button class="filter-btn" onclick="filterReports('en_attente')">En attente</button>
            <button class="filter-btn" onclick="filterReports('en_cours')">En cours</button>
            <button class="filter-btn" onclick="filterReports('resolu')">Résolu</button>
        </div>
        <a class="btn" href="cityGuard-users-c-r.php"><i class="fas fa-plus"></i>Ajouter un rapport</a>
    </div>

    <div class="rapport-container" id="rapportContainer">
        <?php

        $rapport_id = isset($_GET['id']) ? intval($_GET['id']) : null;

        if ($rapport_id) {
            $sql = "SELECT * FROM rapports WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$rapport_id]);
            $rapports = $stmt->fetchAll();
        } else {
            $sql = "SELECT * FROM rapports ORDER BY date_creation DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $rapports = $stmt->fetchAll();
        }

        foreach ($rapports as $rapport) {
            $titre = htmlspecialchars($rapport['titre']);
            $description = htmlspecialchars($rapport['description']);
            $longitude = htmlspecialchars($rapport['longitude']);
            $latitude = htmlspecialchars($rapport['latitude']);
            $categorie = htmlspecialchars($rapport['categorie_id']);
            $statut = $rapport['statut'];
            $priorite = htmlspecialchars($rapport['priorite']);
            $date = date('d F Y', strtotime($rapport['date_creation']));

            echo "
    <div class='rapport' data-status='$statut'>
        <h3><i class='fas fa-triangle-exclamation'></i>$titre</h3>
        <p><strong>Date</strong>$date</p>
        <p><strong>Catégorie</strong>$categorie</p>
        <p><strong>Priorité</strong>$priorite</p>
        <p><strong>Description</strong><span class='description'>$description</span></p>
        <p><strong>Latitude</strong>$latitude</p>
        <p><strong>Longitude</strong>$longitude</p>

        <span class='status $statut'>" . ucfirst(str_replace('_', ' ', $statut)) . "</span>
        <span class='localisation'>
            <a class='localisation_a' href='CityGuard-users-carte.php?rapport_id=" . $rapport['id'] . "'>voir localisation</a>
        </span>
        <span class='voirplus'>
            <a class='voirplus_a' href='CityGuard-users-voirplus.php?rapport_id=" . $rapport['id'] . "'>voir plus</a>
        </span>
    </div>
    ";
        }
        ?>
    </div>

    <footer>
        © 2025 CityGuard // Mentions légales // v1.0
    </footer>

    <script src="script/cityguard-users-rapport.js"></script>
</body>

</html>