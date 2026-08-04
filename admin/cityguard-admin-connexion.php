<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CityGuard - Connexion Administrateur</title>
    <link rel="shortcut icon" href="images/logo-admin.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link
        href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap"
        rel="stylesheet">

<link rel="stylesheet" href="style/cityguard-admin-connexion.css">
</head>

<body>

    <div class="noise"></div>
    <div class="fog"><span></span><span></span></div>

    <div class="brand">
        <div class="brand-badge">
            <img src="images/logo-admin.png" alt="">
        </div>
        <div class="brand-name">CITY<span class="accent">GUARD</span></div>
    </div>

    <div class="login-container">
        <div class="login-header">
            <div class="eyebrow"><span class="eyebrow-dot"></span>Accès restreint</div>
            <h2><i class="fa-solid fa-user-tie"></i>Centre de contrôle</h2>
            <p>Connectez-vous pour accéder au tableau de bord</p>
        </div>

        <div class="login-body">
            <?php
            $erreur = $_GET['error'] ?? null;
            $messageErreur = null;
            if ($erreur === '1') {
                $messageErreur = 'Email ou mot de passe incorrect.';
            } elseif (($_GET['erreur'] ?? null) === 'session_invalide') {
                $messageErreur = 'Votre session a expiré ou est invalide. Merci de vous reconnecter.';
            }
            ?>
            <div class="alert error <?php echo $messageErreur ? 'show' : ''; ?>" id="alertBox">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo htmlspecialchars($messageErreur ?? 'Email ou mot de passe incorrect'); ?></span>
            </div>

            <form id="loginForm" method="POST" action="login_process.php">
                <div class="form-group">
                    <label for="email">Adresse email</label>
                    <div class="input-wrapper">
                        <i class="fas fa-envelope"></i>
                        <input type="email" id="email" name="email" class="form-control"
                            placeholder="exemple@cityguard.com" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="password" name="mot_de_passe" class="form-control"
                            placeholder="••••••••" required>
                    </div>
                </div>

                <div class="form-options">
                    <label class="remember-me">
                        <input type="checkbox" name="remember"> Se souvenir de moi
                    </label>
                    <a href="#" class="forgot-password">Mot de passe oublié ?</a>
                </div>

                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i> Se connecter
                </button>
            </form>
        </div>
    </div>

    <div class="footer-note">CityGuard &copy; 2026 — Réseau de sécurité urbaine</div>

</body>

</html>