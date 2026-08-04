<?php

require "connexion.php";
if (!isset($_SESSION['user']) || !is_array($_SESSION['user']) || !isset($_SESSION['user']['id'])) {
    header("Location: CityGuard-login-users.php");
    exit;
}

$user_id = $_SESSION['user']['id'];
$success_message = "";
$error_message = "";

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error_message = "Session invalide, veuillez réessayer.";
    } else {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error_message = "Tous les champs sont obligatoires.";
        } elseif (strlen($new_password) < 8) {
            $error_message = "Le nouveau mot de passe doit contenir au moins 8 caractères.";
        } elseif ($new_password !== $confirm_password) {
            $error_message = "Les nouveaux mots de passe ne correspondent pas.";
        } elseif ($new_password === $current_password) {
            $error_message = "Le nouveau mot de passe doit être différent de l'actuel.";
        } else {
            try {
                $stmt = $pdo->prepare("SELECT mot_de_passe FROM utilisateurs WHERE id = :id");
                $stmt->execute([':id' => $user_id]);
                $userRow = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$userRow || !password_verify($current_password, $userRow['mot_de_passe'])) {
                    $error_message = "Le mot de passe actuel est incorrect.";
                } else {
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

                    $update_stmt = $pdo->prepare("UPDATE utilisateurs SET mot_de_passe = :password WHERE id = :id");
                    $update_stmt->execute([
                        ':password' => $hashed_password,
                        ':id' => $user_id
                    ]);

                    $success_message = "Votre mot de passe a été modifié avec succès !";
                }
            } catch (PDOException $e) {
                error_log("Erreur changement mot de passe utilisateur #$user_id : " . $e->getMessage());
                $error_message = "Une erreur est survenue lors de la mise à jour. Veuillez réessayer.";
            }
        }
    }
}

$stmt = $pdo->prepare("SELECT nom, email FROM utilisateurs WHERE id = :id");
$stmt->execute([":id" => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Changer mon mot de passe - CityGuard</title>
    <link rel="shortcut icon" href="logo.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style/cityguard-user-motpasse.css">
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
            <h1><i class="fas fa-key"></i>Changer mon mot de passe</h1>
            <p>Sécurisez l'accès à votre compte</p>
        </div>

        <?php if ($success_message): ?>
            <div class="status-box success"><i class="fas fa-check-circle"></i><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>

        <?php if ($error_message): ?>
            <div class="status-box error"><i class="fas fa-exclamation-circle"></i><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <div class="panel">
            <h2><i class="fas fa-lock"></i>Sécurité du compte</h2>
            <p class="panel-sub">Utilisateur connecté : <strong><?php echo htmlspecialchars($user['nom']); ?></strong> (<?php echo htmlspecialchars($user['email']); ?>)</p>

            <form method="POST" action="" id="passwordForm">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                <div class="form-group">
                    <label for="current_password"><i class="fas fa-lock"></i>Mot de passe actuel *</label>
                    <div class="password-input-wrap">
                        <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
                        <button type="button" class="toggle-password" onclick="togglePassword('current_password')">
                            <i class="fas fa-eye" id="current_password-icon"></i>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="new_password"><i class="fas fa-key"></i>Nouveau mot de passe *</label>
                    <div class="password-input-wrap">
                        <input type="password" id="new_password" name="new_password" autocomplete="new-password" required>
                        <button type="button" class="toggle-password" onclick="togglePassword('new_password')">
                            <i class="fas fa-eye" id="new_password-icon"></i>
                        </button>
                    </div>
                    <div class="password-strength">
                        <div class="password-strength-bar" id="strengthBar"></div>
                    </div>
                    <div class="password-requirements">
                        <strong>Exigences du mot de passe :</strong>
                        <ul id="requirements">
                            <li id="req-length" class="requirement-unmet"><i class="fas fa-times-circle"></i>Au moins 8 caractères</li>
                            <li id="req-uppercase" class="requirement-unmet"><i class="fas fa-times-circle"></i>Au moins une lettre majuscule</li>
                            <li id="req-lowercase" class="requirement-unmet"><i class="fas fa-times-circle"></i>Au moins une lettre minuscule</li>
                            <li id="req-number" class="requirement-unmet"><i class="fas fa-times-circle"></i>Au moins un chiffre</li>
                        </ul>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password"><i class="fas fa-check-circle"></i>Confirmer le nouveau mot de passe *</label>
                    <div class="password-input-wrap">
                        <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" required>
                        <button type="button" class="toggle-password" onclick="togglePassword('confirm_password')">
                            <i class="fas fa-eye" id="confirm_password-icon"></i>
                        </button>
                    </div>
                    <p id="match-message"></p>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn">
                        <i class="fas fa-save"></i>Changer le mot de passe
                    </button>
                    <a href="CityGuard-users-profil.php" class="btn ghost">
                        <i class="fas fa-times"></i>Annuler
                    </a>
                </div>
            </form>
        </div>

        <div class="panel">
            <h2><i class="fas fa-shield-alt"></i>Conseils de sécurité</h2>
            <div class="tips-list">
                <p><i class="fas fa-check"></i>Utilisez un mot de passe unique que vous n'utilisez nulle part ailleurs.</p>
                <p><i class="fas fa-check"></i>Évitez d'utiliser des informations personnelles faciles à deviner.</p>
                <p><i class="fas fa-check"></i>Combinez lettres majuscules, minuscules, chiffres et symboles.</p>
                <p><i class="fas fa-check"></i>Changez votre mot de passe régulièrement.</p>
                <p><i class="fas fa-exclamation-triangle warn"></i>Ne partagez jamais votre mot de passe avec qui que ce soit.</p>
            </div>
        </div>

        <footer>© 2025 CityGuard // Mentions légales — CGU // v1.0 // support@cityguard.com</footer>
    </div>

    <script src="script/cityguard-user-motpasse.js"></script>
</body>

</html>