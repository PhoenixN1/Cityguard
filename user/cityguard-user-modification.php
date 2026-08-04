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
        $new_email = trim($_POST['email'] ?? '');
        $new_telephone = trim($_POST['telephone'] ?? '');

        if (empty($new_email) || empty($new_telephone)) {
            $error_message = "Tous les champs sont obligatoires.";
        } elseif (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
            $error_message = "L'adresse email n'est pas valide.";
        } elseif (!preg_match('/^[0-9+\s().-]{6,20}$/', $new_telephone)) {
            $error_message = "Le numéro de téléphone n'est pas valide.";
        } else {
            try {
                $check_stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = :email AND id != :id");
                $check_stmt->execute([':email' => $new_email, ':id' => $user_id]);

                if ($check_stmt->fetch()) {
                    $error_message = "Cette adresse email est déjà utilisée.";
                } else {
                    $update_stmt = $pdo->prepare("UPDATE utilisateurs SET email = :email, telephone = :telephone WHERE id = :id");
                    $update_stmt->execute([
                        ':email' => $new_email,
                        ':telephone' => $new_telephone,
                        ':id' => $user_id
                    ]);

                    $success_message = "Vos informations ont été mises à jour avec succès !";

                    $_SESSION['user']['email'] = $new_email;
                    $_SESSION['user']['telephone'] = $new_telephone;
                }
            } catch (PDOException $e) {
                error_log("Erreur mise à jour utilisateur #$user_id : " . $e->getMessage());
                $error_message = "Une erreur est survenue lors de la mise à jour. Veuillez réessayer.";
            }
        }
    }
}

$stmt = $pdo->prepare("SELECT nom, email, telephone, date_creation FROM utilisateurs WHERE id = :id");
$stmt->execute([":id" => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier mes informations - CityGuard</title>
    <link rel="shortcut icon" href="logo.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">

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
            <h1><i class="fas fa-user-edit"></i>Modifier mes informations</h1>
            <p>Mettez à jour vos coordonnées de contact</p>
        </div>

        <?php if ($success_message): ?>
            <div class="status-box success"><i class="fas fa-check-circle"></i><?php echo htmlspecialchars($success_message); ?></div>
        <?php endif; ?>

        <?php if ($error_message): ?>
            <div class="status-box error"><i class="fas fa-exclamation-circle"></i><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>

        <div class="panel">
            <h2><i class="fas fa-id-card"></i>Informations du compte</h2>

            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-user"></i>Nom complet</label>
                        <input type="text" value="<?php echo htmlspecialchars($user['nom']); ?>" disabled>
                    </div>

                    <div class="form-group">
                        <label><i class="fas fa-calendar"></i>Membre depuis</label>
                        <input type="text" value="<?php echo htmlspecialchars(date('d/m/Y', strtotime($user['date_creation']))); ?>" disabled>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="email"><i class="fas fa-envelope"></i>Email *</label>
                        <input type="email" id="email" name="email" autocomplete="email"
                            value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="telephone"><i class="fas fa-phone"></i>Téléphone *</label>
                        <input type="tel" id="telephone" name="telephone" autocomplete="tel"
                            value="<?php echo htmlspecialchars($user['telephone']); ?>" required>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn">
                        <i class="fas fa-save"></i>Enregistrer les modifications
                    </button>
                    <a href="CityGuard-users-profil.php" class="btn ghost">
                        <i class="fas fa-times"></i>Annuler
                    </a>
                </div>
            </form>

            <div class="info-box">
                <p><i class="fas fa-info-circle"></i>Votre nom et votre date d'inscription ne peuvent pas être modifiés pour des raisons de sécurité.</p>
                <p><i class="fas fa-lock"></i>Pour modifier votre mot de passe, utilisez le bouton ci-dessous.</p>
            </div>
            <div class="form-actions" style="margin-top:1rem;">
                <a href="cityguard-user-motpasse.php" class="btn ghost">
                    <i class="fas fa-key"></i>Modifier le mot de passe
                </a>
            </div>
        </div>

        <footer>© 2025 CityGuard // Mentions légales — CGU // v1.0 // support@cityguard.com</footer>
    </div>

    <script src="script/cityguard-user-modification.js"></script>
</body>

</html>