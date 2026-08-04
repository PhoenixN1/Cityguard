<?php
session_start();
$loginError = $_SESSION['login_error'] ?? null;
unset($_SESSION['login_error']);

$loginSuccess = $_SESSION['login_success'] ?? null;
unset($_SESSION['login_success']);
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CityGuard - Connexion / Inscription Utilisateur</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="shortcut icon" href="logo.png" type="image/png">
    <link
        href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="style/CityGuard-login-users.css">
</head>

<body>

    <div class="noise"></div>
    <div class="fog"><span></span><span></span></div>
    <div class="particles" id="particles"></div>

    <div class="brand">
        <div class="brand-badge">
            <img src="logo.png" alt="">
        </div>
        <div class="brand-name">CITY<span class="accent">GUARD</span></div>
    </div>

    <!-- <div class="eyebrow-tag"><span></span>Espace citoyen</div> -->

    <div class="container">
        <div class="head">
            <h1>Signaler, suivre, protéger</h1>
            <p>Votre accès au réseau de sécurité urbaine</p>
        </div>

        <div class="tabs">
            <div class="tab active" id="tab-login">Connexion</div>
            <div class="tab" id="tab-signup">Inscription</div>
        </div>
        <?php if ($loginError): ?>
            <div class="alert-error">
                <i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($loginError) ?>
            </div>
        <?php endif; ?>
        <?php if ($loginSuccess): ?>
            <div class="alert-success">
                <i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars($loginSuccess) ?>
            </div>
        <?php endif; ?>

        <form id="form-login" action="login_user.php" method="POST">

            <div class="input-group">
                <input type="text" name="email" oninput="this.value = this.value.replace(/[^A-Za-zÀ-ÿ0-9@. ]/g, '');"
                    placeholder="Email" required autocomplete="Email" />
                <i class="fa fa-envelope"></i>
            </div>
            <div class="input-group">
                <input type="password" oninput="this.value = this.value.replace(/[^A-Za-zÀ-ÿ0-9@.]/g, '');"
                    name="password" placeholder="Mot de passe" required autocomplete="current-password" />
                <i class="fa fa-lock"></i>
            </div>
            <button type="submit">Se connecter</button>
            <div class="form-footer">
                Pas de compte ? <a id="show-signup">Inscrivez-vous</a>
            </div>
        </form>

        <form id="form-signup" class="hidden" action="signup_user.php" method="POST">
            <div class="input-group">
                <input type="text" oninput="this.value = this.value.replace(/[^A-Za-zÀ-ÿ0-9@. ]/g, '');" name="username"
                    placeholder="Nom et Prenom" required autocomplete="username" />
                <i class="fa fa-user"></i>
            </div>
            <div class="input-group">
                <input type="email" oninput="this.value = this.value.replace(/[^A-Za-zÀ-ÿ0-9@. ]/g, '');" name="email"
                    placeholder="Email" required autocomplete="email" />
                <i class="fa fa-envelope"></i>
            </div>
            <div class="input-group">
                <input type="text" name="carte" oninput="this.value = this.value.replace(/[^A-Za-zÀ-ÿ0-9@. ]/g, '');"
                    placeholder="Carte nationale" required autocomplete="carte" />
                <i class="fa fa-solid fa-address-card"></i>
            </div>
            <div class="input-group">
                <input type="tel" id="telephone" name="telephone" placeholder="06XXXXXXXX" required>

                <script>
                    const tel = document.getElementById("telephone");

                    tel.addEventListener("input", function () {
                        this.value = this.value.replace(/[^0-9+]/g, "");
                    });

                    tel.addEventListener("blur", function () {
                        const regex = /^(\+212|0)[2567][0-9]{8}$/;

                        if (!regex.test(this.value)) {
                            this.setCustomValidity("Veuillez saisir un numéro de téléphone marocain valide.");
                        } else {
                            this.setCustomValidity("");
                        }
                    });
                </script>
                <i class="fa-solid fa-phone"></i>
            </div>
            <div class="input-group">
                <input type="password" name="password"
                    oninput="this.value = this.value.replace(/[^A-Za-zÀ-ÿ0-9@. ]/g, '');" placeholder="Mot de passe"
                    required autocomplete="new-password" />
                <i class="fa fa-lock"></i>
            </div>
            <div class="input-group">
                <input type="password" oninput="this.value = this.value.replace(/[^A-Za-zÀ-ÿ0-9@. ]/g, '');"
                    name="confirm_password" placeholder="Confirmer mot de passe" required autocomplete="new-password" />
                <i class="fa fa-lock"></i>
            </div>
            <button type="submit">S'inscrire</button>
            <div class="form-footer">
                Déjà un compte ? <a id="show-login">Connectez-vous</a>
            </div>
        </form>
    </div>

    <a class="back-link" href="../CityGuard.php"><i class="fa-solid fa-arrow-left"></i>Retour à l'accueil</a>
    <?php if ($loginSuccess): ?>
        <script>
            setTimeout(() => {
                window.location.href = "cityguard-users.php";
            }, 1500);
        </script>
    <?php endif; ?>
    <script src="script/CityGuard-login-users.js"></script>
</body>

</html>