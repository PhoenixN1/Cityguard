<?php
/**
 * verify.php
 * ---------------------------------------------------------------------
 * Page de vérification d'adresse email par code OTP.
 * L'email attendu en GET ?email=... ou en session (pending_verification_email).
 * La vérification et le renvoi se font en AJAX vers verify_email.php / resend_code.php.
 * ---------------------------------------------------------------------
 */

require_once __DIR__ . '/connexion.php';

$email = filter_var($_GET['email'] ?? ($_SESSION['pending_verification_email'] ?? ''), FILTER_VALIDATE_EMAIL);

if ($email === false || $email === '') {
    header('Location: index.php');
    exit;
}

// Récupère le temps restant réel côté serveur pour initialiser le compte à rebours
$stmt = $pdo->prepare('SELECT verification_expire, email_verified FROM utilisateurs WHERE email = :email LIMIT 1');
$stmt->execute(['email' => $email]);
$user = $stmt->fetch();

if (!$user) {
    header('Location: index.php');
    exit;
}

if ((int) $user['email_verified'] === 1) {
    header('Location: index.php?verified=1');
    exit;
}

$remainingSeconds = OTP_EXPIRATION_MINUTES * 60;
if ($user['verification_expire']) {
    $diff = (new DateTime($user['verification_expire']))->getTimestamp() - time();
    $remainingSeconds = max(0, $diff);
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CityGuard — Vérification de l'email</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="shortcut icon" href="logo.png" type="image/png">
    <link
        href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&family=Inter:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap"
        rel="stylesheet">
    <style>
        :root {
            --pink: #F5426C;
            --navy: #0A1620;
            --bg: #050B11;
            --white: #F5FAFC;
            --muted: rgba(245, 250, 252, .5);
            --glow-pink: #f5426cb5;
            --card-bg: rgba(255, 255, 255, .04);
            --card-border: rgba(255, 255, 255, .08);
            --input-bg: rgba(255, 255, 255, .03);
            --transition: .3s cubic-bezier(.2, 1, .3, 1);
        }

        [data-theme="light"] {
            --navy: #F5FAFC;
            --bg: #EFEFF3;
            --white: #0A1620;
            --muted: rgba(10, 22, 32, .55);
            --card-bg: rgba(10, 22, 32, .035);
            --card-border: rgba(10, 22, 32, .1);
            --input-bg: rgba(10, 22, 32, .03);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html,
        body {
            width: 100%;
            min-height: 100vh;
            background: radial-gradient(120% 120% at 50% 40%, var(--navy) 0%, var(--bg) 60%, var(--bg) 100%);
            font-family: 'Inter', sans-serif;
            color: var(--white);
            overflow-x: hidden;
            transition: background var(--transition), color var(--transition);
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 6rem 1.5rem 3rem;
            position: relative;
        }

        .noise {
            position: fixed;
            inset: 0;
            pointer-events: none;
            opacity: .035;
            mix-blend-mode: overlay;
            background-image:
                radial-gradient(circle at 20% 30%, #fff .5px, transparent .5px),
                radial-gradient(circle at 70% 80%, #fff .5px, transparent .5px),
                radial-gradient(circle at 40% 60%, #fff .5px, transparent .5px);
            background-size: 3px 3px, 4px 4px, 5px 5px;
            animation: grain 1.2s steps(4) infinite;
            z-index: 5;
        }

        @keyframes grain {
            0% { transform: translate(0, 0); }
            25% { transform: translate(-1%, 1%); }
            50% { transform: translate(1%, -1%); }
            75% { transform: translate(-1%, -1%); }
            100% { transform: translate(0, 0); }
        }

        .particles {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 0;
        }

        .particle {
            position: absolute;
            width: 2px;
            height: 2px;
            border-radius: 50%;
            background: var(--pink);
            opacity: 0;
            box-shadow: 0 0 6px 1px var(--glow-pink);
            animation: floatUp linear infinite;
        }

        @keyframes floatUp {
            0% { transform: translateY(0) translateX(0); opacity: 0; }
            10% { opacity: .6; }
            90% { opacity: .35; }
            100% { transform: translateY(-120px) translateX(var(--dx, 10px)); opacity: 0; }
        }

        .brand {
            position: fixed;
            top: 2.4rem;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            align-items: center;
            gap: .7rem;
            z-index: 3;
            opacity: 0;
            animation: brandIn .8s cubic-bezier(.2, 1, .3, 1) .1s forwards;
        }

        @keyframes brandIn { to { opacity: 1; } }

        .brand-badge { width: 28px; height: 28px; position: relative; }
        .brand-badge img { position: absolute; height: 100%; width: 100%; }

        .brand-name {
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 600;
            letter-spacing: .18em;
            font-size: .95rem;
            text-transform: uppercase;
        }

        .brand-name .accent { color: var(--pink); }

        .theme-toggle {
            position: fixed;
            top: 2.2rem;
            right: 2.2rem;
            z-index: 3;
            width: 42px;
            height: 42px;
            border-radius: 50%;
            border: 1px solid var(--card-border);
            background: var(--card-bg);
            backdrop-filter: blur(12px);
            color: var(--white);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all var(--transition);
            opacity: 0;
            animation: brandIn .8s cubic-bezier(.2, 1, .3, 1) .3s forwards;
        }

        .theme-toggle:hover {
            border-color: var(--pink);
            color: var(--pink);
            transform: translateY(-2px);
        }

        .container {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 460px;
            background: var(--card-bg);
            backdrop-filter: blur(24px);
            border: 1px solid var(--card-border);
            border-radius: 22px;
            overflow: hidden;
            box-shadow: 0 30px 70px -20px rgba(0, 0, 0, .5);
            opacity: 0;
            transform: translateY(24px);
            animation: cardIn .9s cubic-bezier(.2, 1, .3, 1) .35s forwards;
            transition: background var(--transition), border-color var(--transition);
        }

        @keyframes cardIn { to { opacity: 1; transform: translateY(0); } }

        .container::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3px;
            background: linear-gradient(90deg, transparent, var(--pink), transparent);
            background-size: 200% 100%;
            animation: glowMove 3s ease-in-out infinite;
        }

        @keyframes glowMove {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        .icon-wrap {
            width: 64px;
            height: 64px;
            margin: 2.2rem auto .6rem;
            border-radius: 18px;
            background: linear-gradient(135deg, var(--pink), #ff4a7586);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: var(--navy);
            box-shadow: 0 12px 30px -10px var(--glow-pink);
            animation: pulseIcon 2.4s ease-in-out infinite;
        }

        @keyframes pulseIcon {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.06); }
        }

        .head { padding: 0 2rem .4rem; text-align: center; }

        .head h1 {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1.35rem;
            font-weight: 600;
            margin-bottom: .5rem;
        }

        .head p {
            font-size: .85rem;
            color: var(--muted);
            line-height: 1.6;
        }

        .head .email-pill {
            display: inline-flex;
            align-items: center;
            gap: .4rem;
            margin-top: .6rem;
            padding: .35rem .8rem;
            background: var(--input-bg);
            border: 1px solid var(--card-border);
            border-radius: 999px;
            font-family: 'JetBrains Mono', monospace;
            font-size: .78rem;
            color: var(--pink);
        }

        .otp-section { padding: 1.8rem 2rem 0; }

        .otp-inputs {
            display: flex;
            justify-content: center;
            gap: .55rem;
            margin-bottom: 1.1rem;
        }

        .otp-inputs input {
            width: 46px;
            height: 56px;
            text-align: center;
            font-size: 1.4rem;
            font-family: 'JetBrains Mono', monospace;
            font-weight: 700;
            border: 1px solid var(--card-border);
            border-radius: 10px;
            background: var(--input-bg);
            color: var(--white);
            outline: none;
            transition: all .22s ease;
        }

        .otp-inputs input:focus {
            border-color: var(--pink);
            box-shadow: 0 0 0 3px rgba(245, 66, 108, .16);
            transform: translateY(-2px);
        }

        .otp-inputs input.filled { border-color: var(--pink); }

        .otp-inputs input.shake { animation: shake .4s ease; border-color: #ff5c5c; }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            20% { transform: translateX(-6px); }
            40% { transform: translateX(6px); }
            60% { transform: translateX(-4px); }
            80% { transform: translateX(4px); }
        }

        .timer-row {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: .5rem;
            font-family: 'JetBrains Mono', monospace;
            font-size: .82rem;
            color: var(--muted);
            margin-bottom: 1.4rem;
        }

        .timer-row #countdown { color: var(--pink); font-weight: 600; }
        .timer-row #countdown.expiring { color: #ff5c5c; }

        button {
            width: 100%;
            padding: .9rem;
            border: none;
            border-radius: 9px;
            font-family: 'Space Grotesk', sans-serif;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all .3s ease;
            position: relative;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--pink), #ff4a7586);
            color: var(--navy);
        }

        .btn-primary:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 10px 26px -8px var(--glow-pink);
        }

        .btn-primary:disabled { opacity: .55; cursor: not-allowed; transform: none; }

        .btn-secondary {
            margin-top: .7rem;
            background: transparent;
            border: 1px solid var(--card-border);
            color: var(--muted);
        }

        .btn-secondary:hover:not(:disabled) {
            border-color: var(--pink);
            color: var(--pink);
        }

        .btn-secondary:disabled { opacity: .5; cursor: not-allowed; }

        .spinner {
            width: 16px;
            height: 16px;
            border: 2px solid rgba(10, 22, 32, .3);
            border-top-color: var(--navy);
            border-radius: 50%;
            display: inline-block;
            vertical-align: middle;
            margin-right: .5rem;
            animation: spin .7s linear infinite;
        }

        @keyframes spin { to { transform: rotate(360deg); } }

        .message {
            margin: 1rem 0 0;
            padding: .75rem 1rem;
            border-radius: 9px;
            font-size: .84rem;
            line-height: 1.5;
            display: none;
            align-items: flex-start;
            gap: .55rem;
            animation: msgIn .3s ease;
        }

        @keyframes msgIn { from { opacity: 0; transform: translateY(-6px); } to { opacity: 1; transform: translateY(0); } }

        .message.show { display: flex; }
        .message.success { background: rgba(46, 204, 113, .1); border: 1px solid rgba(46, 204, 113, .3); color: #4fe08c; }
        .message.error { background: rgba(255, 92, 92, .1); border: 1px solid rgba(255, 92, 92, .3); color: #ff8080; }

        .footer-note {
            padding: 1.6rem 2rem 2.2rem;
            text-align: center;
            font-size: .8rem;
            color: var(--muted);
        }

        .footer-note a { color: var(--pink); text-decoration: none; font-weight: 600; cursor: pointer; }
        .footer-note a:hover { text-decoration: underline; }

        .back-link {
            position: fixed;
            bottom: 2rem;
            left: 50%;
            transform: translateX(-50%);
            font-family: 'JetBrains Mono', monospace;
            font-size: .72rem;
            letter-spacing: .14em;
            text-transform: uppercase;
            color: var(--muted);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: .5rem;
            z-index: 3;
            opacity: 0;
            animation: brandIn .8s cubic-bezier(.2, 1, .3, 1) .5s forwards;
            transition: color .3s ease;
        }

        .back-link:hover { color: var(--pink); }

        @media (max-width: 420px) {
            .otp-inputs { gap: .35rem; }
            .otp-inputs input { width: 38px; height: 50px; font-size: 1.2rem; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: .001ms !important; animation-iteration-count: 1 !important; }
        }
    </style>
</head>

<body data-theme="dark">

    <div class="noise"></div>
    <div class="particles" id="particles"></div>

    <div class="brand">
        <div class="brand-badge"><img src="logo.png" alt=""></div>
        <div class="brand-name">CITY<span class="accent">GUARD</span></div>
    </div>

    <button class="theme-toggle" id="themeToggle" type="button" aria-label="Basculer le thème clair / sombre">
        <i class="fa-solid fa-moon" id="themeIcon"></i>
    </button>

    <div class="container">
        <div class="icon-wrap"><i class="fa-solid fa-shield-halved"></i></div>

        <div class="head">
            <h1>Vérifiez votre adresse email</h1>
            <p>Entrez le code à 6 chiffres que nous venons d'envoyer à</p>
            <div class="email-pill"><i class="fa-solid fa-envelope"></i><span
                    id="userEmail"><?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?></span></div>
        </div>

        <div class="otp-section">
            <form id="verifyForm" autocomplete="off">
                <div class="otp-inputs" id="otpInputs">
                    <input type="text" inputmode="numeric" maxlength="1" class="otp-digit" data-index="0">
                    <input type="text" inputmode="numeric" maxlength="1" class="otp-digit" data-index="1">
                    <input type="text" inputmode="numeric" maxlength="1" class="otp-digit" data-index="2">
                    <input type="text" inputmode="numeric" maxlength="1" class="otp-digit" data-index="3">
                    <input type="text" inputmode="numeric" maxlength="1" class="otp-digit" data-index="4">
                    <input type="text" inputmode="numeric" maxlength="1" class="otp-digit" data-index="5">
                </div>

                <div class="timer-row">
                    <i class="fa-regular fa-clock"></i>
                    <span>Ce code expire dans <span id="countdown">10:00</span></span>
                </div>

                <button type="submit" class="btn-primary" id="verifyBtn">
                    <span id="verifyBtnLabel"><i class="fa-solid fa-circle-check"></i> Vérifier</span>
                </button>
                <button type="button" class="btn-secondary" id="resendBtn">
                    <i class="fa-solid fa-rotate-right"></i> Renvoyer le code
                </button>

                <div class="message" id="formMessage"></div>
            </form>
        </div>

        <div class="footer-note">
            Mauvaise adresse email ? <a href="index.php">Recommencer l'inscription</a>
        </div>
    </div>

    <a class="back-link" href="index.php"><i class="fa-solid fa-arrow-left"></i>Retour à la connexion</a>

    <script>
        // ---------------------------------------------------------------
        // Particules d'ambiance (identique au design de la page login)
        // ---------------------------------------------------------------
        const field = document.getElementById('particles');
        for (let i = 0; i < 24; i++) {
            const p = document.createElement('div');
            p.className = 'particle';
            p.style.left = (Math.random() * 100) + 'vw';
            p.style.top = (40 + Math.random() * 60) + 'vh';
            p.style.setProperty('--dx', (Math.random() * 60 - 30) + 'px');
            p.style.animationDuration = (6 + Math.random() * 10) + 's';
            p.style.animationDelay = (Math.random() * 10) + 's';
            field.appendChild(p);
        }

        // ---------------------------------------------------------------
        // Thème clair / sombre
        // ---------------------------------------------------------------
        const themeToggle = document.getElementById('themeToggle');
        const themeIcon = document.getElementById('themeIcon');
        const body = document.body;

        function applyTheme(theme) {
            body.setAttribute('data-theme', theme);
            themeIcon.className = theme === 'dark' ? 'fa-solid fa-moon' : 'fa-solid fa-sun';
            localStorage.setItem('cityguard_theme', theme);
        }
        applyTheme(localStorage.getItem('cityguard_theme') || 'dark');
        themeToggle.addEventListener('click', () => {
            applyTheme(body.getAttribute('data-theme') === 'dark' ? 'light' : 'dark');
        });

        // ---------------------------------------------------------------
        // Saisie du code OTP : auto-avance, retour arrière, collage
        // ---------------------------------------------------------------
        const digits = Array.from(document.querySelectorAll('.otp-digit'));
        const userEmail = document.getElementById('userEmail').textContent.trim();

        digits.forEach((input, i) => {
            input.addEventListener('input', () => {
                input.value = input.value.replace(/[^0-9]/g, '');
                if (input.value) {
                    input.classList.add('filled');
                    if (digits[i + 1]) digits[i + 1].focus();
                } else {
                    input.classList.remove('filled');
                }
                clearMessage();
                maybeAutoSubmit();
            });

            input.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && !input.value && digits[i - 1]) {
                    digits[i - 1].focus();
                }
            });

            input.addEventListener('paste', (e) => {
                e.preventDefault();
                const pasted = (e.clipboardData.getData('text') || '').replace(/[^0-9]/g, '').slice(0, 6);
                pasted.split('').forEach((ch, idx) => {
                    if (digits[idx]) {
                        digits[idx].value = ch;
                        digits[idx].classList.add('filled');
                    }
                });
                if (digits[pasted.length - 1]) digits[pasted.length - 1].focus();
                maybeAutoSubmit();
            });
        });

        function getCode() {
            return digits.map(d => d.value).join('');
        }

        function maybeAutoSubmit() {
            if (getCode().length === 6) {
                document.getElementById('verifyForm').requestSubmit();
            }
        }

        function shakeInputs() {
            digits.forEach(d => {
                d.classList.add('shake');
                setTimeout(() => d.classList.remove('shake'), 400);
            });
        }

        // ---------------------------------------------------------------
        // Messages de succès / erreur
        // ---------------------------------------------------------------
        const msgBox = document.getElementById('formMessage');
        function showMessage(type, text) {
            msgBox.className = 'message show ' + type;
            const icon = type === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation';
            msgBox.innerHTML = `<i class="fa-solid ${icon}"></i><span>${text}</span>`;
        }
        function clearMessage() {
            msgBox.className = 'message';
            msgBox.innerHTML = '';
        }

        // ---------------------------------------------------------------
        // Compte à rebours (10 minutes, initialisé depuis le serveur)
        // ---------------------------------------------------------------
        let remaining = <?= (int) $remainingSeconds ?>;
        const countdownEl = document.getElementById('countdown');
        const verifyBtn = document.getElementById('verifyBtn');

        function renderCountdown() {
            const m = Math.floor(remaining / 60).toString().padStart(2, '0');
            const s = (remaining % 60).toString().padStart(2, '0');
            countdownEl.textContent = `${m}:${s}`;
            countdownEl.classList.toggle('expiring', remaining <= 30);
        }
        renderCountdown();

        const timerInterval = setInterval(() => {
            remaining--;
            if (remaining <= 0) {
                remaining = 0;
                clearInterval(timerInterval);
                showMessage('error', "Votre code a expiré. Cliquez sur « Renvoyer le code » pour en recevoir un nouveau.");
            }
            renderCountdown();
        }, 1000);

        // ---------------------------------------------------------------
        // Soumission du formulaire de vérification (AJAX)
        // ---------------------------------------------------------------
        const form = document.getElementById('verifyForm');
        const verifyLabel = document.getElementById('verifyBtnLabel');

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const code = getCode();
            if (code.length !== 6) {
                showMessage('error', 'Merci de saisir les 6 chiffres du code.');
                shakeInputs();
                return;
            }

            verifyBtn.disabled = true;
            verifyLabel.innerHTML = '<span class="spinner"></span> Vérification...';

            try {
                const res = await fetch('verify_email.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({ email: userEmail, code })
                });
                const data = await res.json();

                if (data.success) {
                    clearInterval(timerInterval);
                    showMessage('success', data.message);
                    verifyLabel.innerHTML = '<i class="fa-solid fa-circle-check"></i> Vérifié !';
                    setTimeout(() => {
                        window.location.href = data.redirect || 'index.php';
                    }, 1200);
                } else {
                    showMessage('error', data.message);
                    shakeInputs();
                    verifyBtn.disabled = false;
                    verifyLabel.innerHTML = '<i class="fa-solid fa-circle-check"></i> Vérifier';
                }
            } catch (err) {
                showMessage('error', "Une erreur réseau est survenue. Merci de réessayer.");
                verifyBtn.disabled = false;
                verifyLabel.innerHTML = '<i class="fa-solid fa-circle-check"></i> Vérifier';
            }
        });

        // ---------------------------------------------------------------
        // Renvoi du code (AJAX, avec cooldown 60s)
        // ---------------------------------------------------------------
        const resendBtn = document.getElementById('resendBtn');
        let cooldownInterval = null;

        function startCooldown(seconds) {
            let left = seconds;
            resendBtn.disabled = true;
            clearInterval(cooldownInterval);
            cooldownInterval = setInterval(() => {
                resendBtn.innerHTML = `<i class="fa-solid fa-rotate-right"></i> Renvoyer (${left}s)`;
                left--;
                if (left < 0) {
                    clearInterval(cooldownInterval);
                    resendBtn.disabled = false;
                    resendBtn.innerHTML = '<i class="fa-solid fa-rotate-right"></i> Renvoyer le code';
                }
            }, 1000);
        }

        resendBtn.addEventListener('click', async () => {
            resendBtn.disabled = true;
            const originalLabel = resendBtn.innerHTML;
            resendBtn.innerHTML = '<span class="spinner" style="border-top-color:var(--pink);border-color:rgba(245,66,108,.25)"></span> Envoi...';

            try {
                const res = await fetch('resend_code.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({ email: userEmail })
                });
                const data = await res.json();

                if (data.success) {
                    showMessage('success', data.message);
                    digits.forEach(d => { d.value = ''; d.classList.remove('filled'); });
                    digits[0].focus();
                    remaining = 10 * 60;
                    renderCountdown();
                    startCooldown(data.cooldown || 60);
                } else {
                    showMessage('error', data.message);
                    if (data.wait) {
                        startCooldown(data.wait);
                    } else {
                        resendBtn.disabled = false;
                        resendBtn.innerHTML = originalLabel;
                    }
                }
            } catch (err) {
                showMessage('error', "Une erreur réseau est survenue. Merci de réessayer.");
                resendBtn.disabled = false;
                resendBtn.innerHTML = originalLabel;
            }
        });

        digits[0].focus();
    </script>
</body>

</html>