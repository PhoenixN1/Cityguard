<?php
    require 'connexion.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm'])) {
    if (hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        session_unset();
        session_destroy();
        header("Location: ../cityguard.php");
        exit;
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    $csrf_token = $_SESSION['csrf_token'];
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Déconnexion - CityGuard</title>
    <link rel="shortcut icon" href="logo.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style/CityGuard-users-logout.css">
</head>

<body>
    <div class="noise"></div>

    <div class="logout-container" id="logoutContainer">
        <div class="brand-mark" id="brandMark">
            <i class="fas fa-shield-halved" id="brandIcon"></i>
        </div>
        <div class="brand-name">CITY<span class="accent">GUARD</span></div>

        <h1 id="mainTitle">Déconnexion</h1>
        <div class="logout-message" id="mainMessage">
            Êtes-vous sûr de vouloir vous déconnecter de votre session ?
        </div>

        <form action="" method="POST" id="logoutForm">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
            <input type="hidden" name="confirm" value="1">
            <div class="logout-actions" id="actionButtons">
                <button type="submit" class="btn btn-primary" id="confirmBtn">
                    <i class="fas fa-right-from-bracket"></i>Oui, me déconnecter
                </button>
                <a href="cityguard-users.php" class="btn btn-secondary" id="cancelBtn">
                    <i class="fas fa-arrow-left"></i>Retour à CityGuard
                </a>
            </div>
        </form>

        <div class="countdown" id="countdownBox">
            <span class="dot"></span>
            Redirection dans <span id="countdownNumber">2</span>s...
        </div>
    </div>

    <script src="script/cityguard-users-logout.js"></script>
</body>

</html>