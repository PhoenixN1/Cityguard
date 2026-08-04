<?php
require 'connexion.php';
if (!isset($_SESSION['user']) || !is_array($_SESSION['user']) || !isset($_SESSION['user']['id'])) {
    header("Location: CityGuard-login-users.php");
    exit;
}
require "connexion.php";
$user_id = $_SESSION['user']['id'];
$stmt = $pdo->prepare("SELECT nom, email, telephone, numero_carte_nationale, date_creation FROM utilisateurs WHERE id = :id");
$stmt->execute([":id" => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT COUNT(*) FROM rapports WHERE utilisateur_id = :id");
$stmt->execute([":id" => $user_id]);
$total = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM rapports WHERE utilisateur_id = :id AND statut = 'resolu'");
$stmt->execute([":id" => $user_id]);
$resolus = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM rapports WHERE utilisateur_id = :id AND statut = 'en_cours'");
$stmt->execute([":id" => $user_id]);
$encours = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM rapports WHERE utilisateur_id = :id AND statut = 'en_attente'");
$stmt->execute([":id" => $user_id]);
$attente = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CityGuard - Mon Profil</title>
    <link rel="shortcut icon" href="logo.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style/CityGuard-users-profil.css">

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
            <a href="CityGuard-users.php"><li><i class="fas fa-grid-2"></i>Tableau de Bord</li></a>
            <a href="CityGuard-users-rapport.php"><li><i class="fas fa-file-lines"></i>Rapport</li></a>
            <a href="CityGuard-users-carte.php"><li><i class="fas fa-map-location-dot"></i>Carte</li></a>
            <a href="CityGuard-users-suivi.php"><li><i class="fas fa-route"></i>Suivi</li></a>
            <a href="CityGuard-users-profil.php"><li class="li-active"><i class="fas fa-user"></i>Profil</li></a>
            <a href="CityGuard-users-logout.php"><li><i class="fas fa-arrow-right-from-bracket"></i>Déconnexion</li></a>
        </ul>
    </div>

    <div class="main-content">
        <div class="page-head">
            <h1><i class="fas fa-user-circle"></i>Mon Profil</h1>
            <p>Vos informations et votre activité sur CityGuard</p>
        </div>

        <div class="panel">
            <div class="profile-banner"></div>
            <div class="profile-header">
                <div class="profile-avatar"><i class="fas fa-user"></i></div>
                <div class="profile-info">
                    <h3><?php echo htmlspecialchars($user['nom']); ?></h3>
                    <div class="profile-details">
                        <div class="profile-detail-item"><i class="fas fa-envelope"></i><span><?php echo htmlspecialchars($user['email']); ?></span></div>
                        <div class="profile-detail-item"><i class="fas fa-phone"></i><span><?php echo htmlspecialchars($user['telephone']); ?></span></div>
                        <div class="profile-detail-item"><i class="fa-solid fa-address-card"></i><span><?php echo htmlspecialchars($user['numero_carte_nationale']); ?></span></div>
                        <div class="profile-detail-item"><i class="fas fa-calendar-alt"></i><span>Membre depuis <?php echo htmlspecialchars(date('d/m/Y', strtotime($user['date_creation']))); ?></span></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="signalements">
                <h2><i class="fas fa-chart-line"></i>Statistiques de mes signalements</h2>
                <a href="cityGuard-users-c-r.php"><h2><i class="fas fa-plus-circle"></i>Signaler un problème</h2></a>
            </div>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-card-header">
                        <div><h3><?php echo (int) $total; ?></h3><p>Total des signalements</p></div>
                        <i class="fas fa-flag"></i>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-header">
                        <div><h3><?php echo (int) $resolus; ?></h3><p>Signalements résolus</p></div>
                        <i class="fas fa-check-circle"></i>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-header">
                        <div><h3><?php echo (int) $encours; ?></h3><p>En cours de traitement</p></div>
                        <i class="fas fa-spinner"></i>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-header">
                        <div><h3><?php echo (int) $attente; ?></h3><p>En attente</p></div>
                        <i class="fas fa-clock"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="panel">
            <h2><i class="fas fa-edit"></i>Mes informations</h2>
            <div class="form-row">
                <div class="form-group">
                    <label><i class="fas fa-envelope"></i>Email</label>
                    <div class="show-field"><?php echo htmlspecialchars($user['email']); ?></div>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-phone"></i>Téléphone</label>
                    <div class="show-field"><?php echo htmlspecialchars($user['telephone']); ?></div>
                </div>
            </div>
            <div class="form-actions">
                <a href="Cityguard-user-modification.php" class="btn">
                    <i class="fas fa-edit"></i>Modifier
                </a>
            </div>
        </div>

        <div class="panel">
            <h2><i class="fas fa-lock"></i>Sécurité du compte</h2>
            <div class="security-card">
                <p>Protégez votre compte en utilisant un mot de passe fort et unique. Nous vous recommandons de le changer régulièrement.</p>
                <a href="cityguard-user-motpasse.php" class="btn">
                    <i class="fas fa-key"></i>Modifier mon mot de passe
                </a>
            </div>
        </div>

        <footer>© 2025 CityGuard // Mentions légales — CGU // v1.0 // support@cityguard.com</footer>
    </div>

    <script src="script/cityguard-users-profil.js"></script>
</body>

</html>