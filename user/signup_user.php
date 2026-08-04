<?php


require_once __DIR__ . '/connexion.php';
require_once __DIR__ . '/send_mail.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: cityguard-users.php');
    exit;
}

function registerFail(string $message): void
{
    $_SESSION['signup_error'] = $message;
    header('Location: cityguard-users.php');
    exit;
}

$nom             = trim($_POST['username'] ?? '');
$email           = trim($_POST['email'] ?? '');
$carte           = trim($_POST['carte'] ?? '');
$telephone       = trim($_POST['telephone'] ?? '');
$password        = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';

if ($nom === '' || $email === '' || $carte === '' || $telephone === '' || $password === '') {
    registerFail('Merci de remplir tous les champs.');
}

$email = filter_var($email, FILTER_VALIDATE_EMAIL);
if ($email === false) {
    registerFail('Adresse email invalide.');
}

if (strlen($password) < 8) {
    registerFail('Le mot de passe doit contenir au moins 8 caractères.');
}

if ($password !== $confirmPassword) {
    registerFail('Les mots de passe ne correspondent pas.');
}

$stmt = $pdo->prepare('SELECT id, email_verified FROM utilisateurs WHERE email = :email LIMIT 1');
$stmt->execute(['email' => $email]);
$existing = $stmt->fetch();

if ($existing) {
    if ((int) $existing['email_verified'] === 1) {
        registerFail('Un compte existe déjà avec cette adresse email.');
    }

    $userId = (int) $existing['id'];
} else {
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    $insert = $pdo->prepare(
        'INSERT INTO utilisateurs
            (nom, email, telephone, numero_carte_nationale, mot_de_passe, role, actif, statut, email_verified)
         VALUES
            (:nom, :email, :telephone, :carte, :password, "utilisateur", 1, "actif", 0)'
    );
    $insert->execute([
        'nom'       => $nom,
        'email'     => $email,
        'telephone' => $telephone,
        'carte'     => $carte,
        'password'  => $hashedPassword,
    ]);

    $userId = (int) $pdo->lastInsertId();
}

$code      = (string) random_int(100000, 999999);
$expiresAt = (new DateTime())->modify('+' . OTP_EXPIRATION_MINUTES . ' minutes')->format('Y-m-d H:i:s');

$update = $pdo->prepare(
    'UPDATE utilisateurs
        SET verification_code = :code,
            verification_expire = :expire,
            verification_attempts = 0,
            last_code_sent_at = NOW()
      WHERE id = :id'
);
$update->execute([
    'code'   => $code,
    'expire' => $expiresAt,
    'id'     => $userId,
]);

$sent = sendVerificationEmail($email, $code, $nom);

if (!$sent) {
    error_log("CityGuard: échec de l'envoi initial de l'OTP pour {$email}");
}

$_SESSION['pending_verification_email'] = $email;
header('Location: verify.php?email=' . urlencode($email));
exit;