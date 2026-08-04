<?php
/**
 * resend_code.php
 * ---------------------------------------------------------------------
 * Endpoint AJAX appelé par le bouton "Renvoyer le code" de verify.php.
 * Génère un nouveau code OTP, à condition que le délai de
 * OTP_RESEND_COOLDOWN_SECONDS depuis le dernier envoi soit écoulé.
 *
 * Réponse JSON : { success: bool, message: string, wait?: int }
 * ---------------------------------------------------------------------
 */

require_once __DIR__ . '/connexion.php';
require_once __DIR__ . '/send_mail.php';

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

if ($email === false) {
    respond(false, 'Adresse email invalide.');
}

$stmt = $pdo->prepare(
    'SELECT id, nom, email_verified, last_code_sent_at FROM utilisateurs WHERE email = :email LIMIT 1'
);
$stmt->execute(['email' => $email]);
$user = $stmt->fetch();

if (!$user) {
    respond(false, 'Aucun compte associé à cette adresse email.');
}

if ((int) $user['email_verified'] === 1) {
    respond(true, 'Cet email est déjà vérifié.', ['redirect' => 'cityguard-users.php']);
}

// -----------------------------------------------------------------------
// Anti-spam : un envoi toutes les OTP_RESEND_COOLDOWN_SECONDS secondes max
// -----------------------------------------------------------------------
if ($user['last_code_sent_at']) {
    $lastSent   = new DateTime($user['last_code_sent_at']);
    $secondsAgo = (new DateTime())->getTimestamp() - $lastSent->getTimestamp();

    if ($secondsAgo < OTP_RESEND_COOLDOWN_SECONDS) {
        $wait = OTP_RESEND_COOLDOWN_SECONDS - $secondsAgo;
        respond(false, "Merci de patienter {$wait} secondes avant de redemander un code.", ['wait' => $wait]);
    }
}

// -----------------------------------------------------------------------
// Génération et envoi du nouveau code
// -----------------------------------------------------------------------
$code      = (string) random_int(100000, 999999);
$expiresAt = (new DateTime())->modify('+' . OTP_EXPIRATION_MINUTES . ' minutes')->format('Y-m-d H:i:s');

$pdo->prepare(
    'UPDATE utilisateurs
        SET verification_code = :code,
            verification_expire = :expire,
            verification_attempts = 0,
            last_code_sent_at = NOW()
      WHERE id = :id'
)->execute([
    'code'   => $code,
    'expire' => $expiresAt,
    'id'     => $user['id'],
]);

$sent = sendVerificationEmail($email, $code, $user['nom'] ?? '');

if (!$sent) {
    respond(false, "L'envoi de l'email a échoué. Merci de réessayer dans quelques instants.");
}

respond(true, 'Un nouveau code vous a été envoyé.', ['cooldown' => OTP_RESEND_COOLDOWN_SECONDS]);