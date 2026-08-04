<?php
require_once __DIR__ . '/config.php';

$usedTypes = $pdo->query("SELECT type_entreprise FROM admins")->fetchAll(PDO::FETCH_COLUMN);

$errors = flash('errors') ?? [];
$old = flash('old') ?? [];
$success = flash('success');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CityGuard - Inscription Entreprise</title>
    <link rel="shortcut icon" href="images/logo-admin.png" type="image/png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #0a1930 0%, #1a4d6e 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .register-container {
            background: #1a4d6e;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4);
            overflow: hidden;
            max-width: 500px;
            width: 100%;
        }

        .register-header {
            background: linear-gradient(135deg, #0a1930, #1a4d6e);
            padding: 40px 30px;
            text-align: center;
            border-bottom: 3px solid #00bcd4;
        }

        .logo {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .logo i {
            font-size: 3rem;
            color: #00bcd4;
        }

        .logo span {
            font-size: 2rem;
            font-weight: bold;
            color: #00bcd4;
        }

        .register-header h2 {
            color: #e0e0e0;
            font-size: 1.5rem;
            margin-bottom: 10px;
        }

        .register-header p {
            color: #b0b0b0;
            font-size: 0.95rem;
        }

        .register-body {
            padding: 40px 30px;
        }

        .form-group {
            margin-bottom: 25px;
        }

        .form-group label {
            display: block;
            color: #e0e0e0;
            margin-bottom: 8px;
            font-weight: 500;
            font-size: 0.95rem;
        }

        .form-group label .required {
            color: #f06191;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #00bcd4;
            font-size: 1.1rem;
            pointer-events: none;
        }

        .form-control {
            width: 100%;
            padding: 14px 15px 14px 45px;
            background: #0a1930;
            border: 2px solid rgba(0, 188, 212, 0.3);
            border-radius: 10px;
            color: #e0e0e0;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #00bcd4;
            box-shadow: 0 0 0 3px rgba(0, 188, 212, 0.1);
        }

        .form-control::placeholder {
            color: #808080;
        }

        select.form-control {
            appearance: none;
            cursor: pointer;
        }

        select.form-control option:disabled {
            color: #6b7280;
            background: #0a1930;
        }

        .field-hint {
            margin-top: 6px;
            font-size: 0.82rem;
            color: #8aa2b5;
        }

        .password-strength {
            margin-top: 8px;
            display: none;
        }

        .strength-bar {
            height: 4px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 2px;
            overflow: hidden;
            margin-bottom: 5px;
        }

        .strength-fill {
            height: 100%;
            width: 0%;
            transition: all 0.3s ease;
            border-radius: 2px;
        }

        .strength-text {
            font-size: 0.85rem;
            color: #b0b0b0;
        }

        .terms {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: 25px;
            color: #b0b0b0;
            font-size: 0.9rem;
        }

        .terms input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #00bcd4;
            margin-top: 2px;
            flex-shrink: 0;
        }

        .terms a {
            color: #00bcd4;
            text-decoration: none;
        }

        .terms a:hover {
            color: #0097a7;
        }

        .btn-register {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #00bcd4, #0097a7);
            border: none;
            border-radius: 10px;
            color: white;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 188, 212, 0.3);
        }

        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 188, 212, 0.4);
        }

        .btn-register:active {
            transform: translateY(0);
        }

        .btn-register:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        .divider {
            text-align: center;
            margin: 25px 0;
            position: relative;
        }

        .divider::before,
        .divider::after {
            content: '';
            position: absolute;
            top: 50%;
            width: 40%;
            height: 1px;
            background: rgba(255, 255, 255, 0.2);
        }

        .divider::before {
            left: 0;
        }

        .divider::after {
            right: 0;
        }

        .divider span {
            color: #b0b0b0;
            padding: 0 15px;
            background: #1a4d6e;
        }

        .login-link {
            text-align: center;
            color: #b0b0b0;
            font-size: 0.95rem;
        }

        .login-link a {
            color: #00bcd4;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .login-link a:hover {
            color: #0097a7;
        }

        .alert {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .alert.error {
            background: rgba(240, 97, 145, 0.2);
            border: 1px solid #f06191;
            color: #f06191;
        }

        .alert.success {
            background: rgba(50, 213, 131, 0.2);
            border: 1px solid #32d583;
            color: #32d583;
        }

        .alert ul {
            margin: 6px 0 0 20px;
        }

        @media (max-width: 480px) {
            .register-container {
                margin: 10px;
            }

            .register-header {
                padding: 30px 20px;
            }

            .register-body {
                padding: 30px 20px;
            }

            .logo span {
                font-size: 1.75rem;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-header">
            <div class="logo">
                <i class="fas fa-shield-alt"></i>
                <span>CityGuard</span>
            </div>
            <h2>Créer un compte entreprise</h2>
            <p>Rejoignez l'équipe d'administration</p>
        </div>

        <div class="register-body">
            <?php if ($success): ?>
                <div class="alert success">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert error" id="alertBox">
                    <i class="fas fa-exclamation-circle"></i> Merci de corriger les erreurs suivantes :
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form id="registerForm" method="POST" action="register_process.php" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                <div class="form-group">
                    <label for="nom">Nom de l'entreprise <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-user"></i>
                        <input type="text" id="nom" name="nom" class="form-control"
                               placeholder="Entrez le nom de l'entreprise"
                               value="<?php echo htmlspecialchars($old['nom'] ?? ''); ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="email">Adresse email <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-envelope"></i>
                        <input type="email" id="email" name="email" class="form-control"
                               placeholder="exemple@cityguard.com"
                               value="<?php echo htmlspecialchars($old['email'] ?? ''); ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="type_entreprise">Type d'entreprise <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-building"></i>
                        <select id="type_entreprise" name="type_entreprise" class="form-control" required>
                            <option value="" disabled <?php echo empty($old['type_entreprise']) ? 'selected' : ''; ?>>Sélectionnez un type</option>
                            <?php foreach ($typesEntreprise as $key => $label): ?>
                                <?php $isUsed = in_array($key, $usedTypes, true); ?>
                                <option value="<?php echo $key; ?>"
                                    <?php echo $isUsed ? 'disabled' : ''; ?>
                                    <?php echo (($old['type_entreprise'] ?? '') === $key) ? 'selected' : ''; ?>>
                                    <?php echo $isUsed ? '🔒 ' . $label . ' (Déjà attribué)' : $label; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field-hint">Chaque entreprise ne peut représenter qu'un seul type de service.</div>
                </div>

                <div class="form-group">
                    <label for="password">Mot de passe <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="password" name="mot_de_passe" class="form-control" placeholder="••••••••" required>
                    </div>
                    <div class="password-strength" id="passwordStrength">
                        <div class="strength-bar">
                            <div class="strength-fill" id="strengthFill"></div>
                        </div>
                        <div class="strength-text" id="strengthText">Force du mot de passe</div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirmer le mot de passe <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock"></i>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="••••••••" required>
                    </div>
                </div>

                <div class="terms">
                    <input type="checkbox" id="terms" name="terms" required>
                    <label for="terms">
                        J'accepte les <a href="#">conditions d'utilisation</a> et la <a href="#">politique de confidentialité</a> de CityGuard
                    </label>
                </div>

                <button type="submit" class="btn-register" id="submitBtn">
                    <i class="fas fa-user-plus"></i> Créer mon compte
                </button>
            </form>

            <div class="divider">
                <span>OU</span>
            </div>

            <div class="login-link">
                Vous avez déjà un compte ? <a href="cityguard-admin-connexion.php">Se connecter</a>
            </div>
        </div>
    </div>

    <script>
        const passwordInput = document.getElementById('password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        const strengthIndicator = document.getElementById('passwordStrength');
        const strengthFill = document.getElementById('strengthFill');
        const strengthText = document.getElementById('strengthText');
        const submitBtn = document.getElementById('submitBtn');
        const form = document.getElementById('registerForm');

        passwordInput.addEventListener('input', function () {
            const password = this.value;

            if (password.length > 0) {
                strengthIndicator.style.display = 'block';

                let strength = 0;
                if (password.length >= 8) strength++;
                if (password.match(/[a-z]/)) strength++;
                if (password.match(/[A-Z]/)) strength++;
                if (password.match(/[0-9]/)) strength++;
                if (password.match(/[^a-zA-Z0-9]/)) strength++;

                const percentage = (strength / 5) * 100;
                strengthFill.style.width = percentage + '%';

                if (strength <= 2) {
                    strengthFill.style.background = '#f06191';
                    strengthText.textContent = 'Mot de passe faible';
                    strengthText.style.color = '#f06191';
                } else if (strength <= 3) {
                    strengthFill.style.background = '#ffc700';
                    strengthText.textContent = 'Mot de passe moyen';
                    strengthText.style.color = '#ffc700';
                } else {
                    strengthFill.style.background = '#32d583';
                    strengthText.textContent = 'Mot de passe fort';
                    strengthText.style.color = '#32d583';
                }
            } else {
                strengthIndicator.style.display = 'none';
            }
        });

        form.addEventListener('submit', function (e) {
            const typeSelect = document.getElementById('type_entreprise');
            const password = passwordInput.value;
            const confirmPassword = confirmPasswordInput.value;
            const terms = document.getElementById('terms').checked;

            if (!typeSelect.value) {
                e.preventDefault();
                alert("Veuillez sélectionner un type d'entreprise.");
                return;
            }

            if (!terms) {
                e.preventDefault();
                alert("Vous devez accepter les conditions d'utilisation.");
                return;
            }

            if (password.length < 8) {
                e.preventDefault();
                alert('Le mot de passe doit contenir au moins 8 caractères.');
                return;
            }

            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Les mots de passe ne correspondent pas.');
                return;
            }

            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Création en cours...';
        });
    </script>
</body>
</html>