<?php
/**
 * verify_email.php
 * ---------------------------------------------------------------------
 * Endpoint AJAX appelé par verify.php.
 * Compare le code saisi au code enregistré, vérifie l'expiration et
 * limite le nombre de tentatives.
 *
 * Réponse JSON : { success: bool, message: string, redirect?: string }
 * ---------------------------------------------------------------------
 */

require_once __DIR__ . '/connexion.php';

header('Content-Type: application/json; charset=utf-8');

function respond(bool $success, string $message, array $extra = []): void
{
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $extra));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Méthode non autorisée.');
}

$email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
$code  = trim($_POST['code'] ?? '');

if ($email === false || $code === '') {
    respond(false, 'Requête invalide.');
}

if (!preg_match('/^\d{6}$/', $code)) {
    respond(false, 'Le code doit contenir exactement 6 chiffres.');
}

// -----------------------------------------------------------------------
// Récupération de l'utilisateur
// -----------------------------------------------------------------------
$stmt = $pdo->prepare(
    'SELECT id, verification_code, verification_expire, verification_attempts, email_verified
       FROM utilisateurs
      WHERE email = :email
      LIMIT 1'
);
$stmt->execute(['email' => $email]);
$user = $stmt->fetch();

if (!$user) {
    respond(false, 'Aucun compte associé à cette adresse email.');
}

if ((int) $user['email_verified'] === 1) {
    respond(true, 'Votre email est déjà vérifié. Vous pouvez vous connecter.', ['redirect' => 'cityguard-users.php']);
}

// -----------------------------------------------------------------------
// Limitation des tentatives (anti brute-force)
// -----------------------------------------------------------------------
if ((int) $user['verification_attempts'] >= OTP_MAX_ATTEMPTS) {
    respond(false, 'Trop de tentatives incorrectes. Merci de demander un nouveau code.');
}

// -----------------------------------------------------------------------
// Vérification de l'expiration
// -----------------------------------------------------------------------
$now = new DateTime();
$expire = $user['verification_expire'] ? new DateTime($user['verification_expire']) : null;

if (!$user['verification_code'] || !$expire || $now > $expire) {
    respond(false, 'Ce code a expiré. Merci de demander un nouveau code.');
}

// -----------------------------------------------------------------------
// Comparaison du code (comparaison stricte, en temps constant)
// -----------------------------------------------------------------------
if (!hash_equals((string) $user['verification_code'], $code)) {
    $pdo->prepare(
        'UPDATE utilisateurs SET verification_attempts = verification_attempts + 1 WHERE id = :id'
    )->execute(['id' => $user['id']]);

    $remaining = OTP_MAX_ATTEMPTS - ((int) $user['verification_attempts'] + 1);
    $remaining = max(0, $remaining);

    respond(false, "Code incorrect. Tentatives restantes : {$remaining}.");
}

// -----------------------------------------------------------------------
// Succès : on active le compte et on nettoie les données de vérification
// -----------------------------------------------------------------------
$pdo->prepare(
    'UPDATE utilisateurs
        SET email_verified = 1,
            verification_code = NULL,
            verification_expire = NULL,
            verification_attempts = 0
      WHERE id = :id'
)->execute(['id' => $user['id']]);

unset($_SESSION['pending_verification_email']);

respond(true, 'Votre adresse email a été vérifiée avec succès !', ['redirect' => 'cityguard-users.php?verified=1']);