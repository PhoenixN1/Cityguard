<?php


require_once __DIR__ . '/config.php';
require_once __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as PHPMailerException;

/**
 * Envoie l'email de vérification contenant le code OTP.
 * Le code est la SEULE donnée sensible transmise — jamais le mot de passe.
 *
 * @param string $email Adresse email du destinataire
 * @param string $code  Code OTP à 6 chiffres
 * @param string $nom   Nom de l'utilisateur (pour personnaliser le message)
 * @return bool True si l'envoi a réussi, false sinon
 */
function sendVerificationEmail(string $email, string $code, string $nom = ''): bool
{
  $mail = new PHPMailer(true);

  try {
    $mail->isSMTP();
    $mail->Host = SMTP_HOST;
    $mail->SMTPAuth = true;
    $mail->Username = SMTP_USERNAME;
    $mail->Password = SMTP_PASSWORD;
    $mail->SMTPSecure = SMTP_ENCRYPTION === 'ssl' ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = SMTP_PORT;
    $mail->CharSet = 'UTF-8';

    $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
    $mail->addAddress($email, $nom);
    $mail->addReplyTo(SMTP_SUPPORT_EMAIL, SITE_NAME . ' Support');

    $mail->isHTML(true);
    $mail->Subject = 'Votre code de vérification ' . SITE_NAME;
    $mail->Body = buildVerificationEmailHtml($code, $nom);
    $mail->AltBody = "Votre code de vérification " . SITE_NAME . " est : {$code}\n"
      . "Ce code expire dans " . OTP_EXPIRATION_MINUTES . " minutes.\n"
      . "Si vous n'êtes pas à l'origine de cette demande, ignorez cet email.";

    $mail->send();
    return true;
  } catch (PHPMailerException $e) {
    die("Erreur PHPMailer : " . $mail->ErrorInfo);
  }
}

function buildVerificationEmailHtml(string $code, string $nom = ''): string
{
  $prenom = htmlspecialchars($nom ?: 'là', ENT_QUOTES, 'UTF-8');
  $codeDigits = str_split($code);
  $logo = SITE_LOGO_URL;
  $expireMin = OTP_EXPIRATION_MINUTES;
  $support = SMTP_SUPPORT_EMAIL;

  $digitsHtml = '';
  foreach ($codeDigits as $d) {
    $digitsHtml .= '<td style="width:44px;height:54px;background:#0A1620;border:1px solid #F5426C33;
            border-radius:8px;text-align:center;vertical-align:middle;font-family:\'Courier New\',monospace;
            font-size:26px;font-weight:700;color:#F5426C;">' . htmlspecialchars($d) . '</td>
            <td style="width:8px;"></td>';
  }

  return <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#050B11;font-family:Arial,Helvetica,sans-serif;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#050B11;padding:32px 0;">
    <tr>
      <td align="center">
        <table role="presentation" width="480" cellpadding="0" cellspacing="0"
          style="background:#0A1620;border:1px solid #ffffff14;border-radius:18px;overflow:hidden;">
          <tr>
            <td style="background:linear-gradient(90deg,#F5426C,#ff4a75);height:4px;"></td>
          </tr>
          <tr>
            <td style="padding:32px 32px 8px;text-align:center;">
              <img src="{$logo}" alt="CityGuard" width="40" height="40" style="border-radius:8px;" />
              <div style="margin-top:10px;font-family:Arial,sans-serif;font-size:15px;letter-spacing:3px;
                text-transform:uppercase;color:#F5FAFC;font-weight:700;">
                City<span style="color:#F5426C;">Guard</span>
              </div>
            </td>
          </tr>
          <tr>
            <td style="padding:8px 32px 0;text-align:center;">
              <h1 style="font-size:20px;color:#F5FAFC;margin:16px 0 4px;">Vérifiez votre adresse email</h1>
              <p style="color:#F5FAFCB3;font-size:14px;line-height:1.6;margin:0 0 24px;">
                Bonjour {$prenom}, voici votre code de vérification à usage unique.
                Il expire dans {$expireMin} minutes.
              </p>
            </td>
          </tr>
          <tr>
            <td style="padding:0 32px 24px;text-align:center;">
              <table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 auto;">
                <tr>{$digitsHtml}</tr>
              </table>
            </td>
          </tr>
          <tr>
            <td style="padding:0 32px 28px;text-align:center;">
              <p style="color:#F5FAFC80;font-size:12px;line-height:1.6;margin:0;">
                Ne partagez jamais ce code. L'équipe CityGuard ne vous le demandera jamais par téléphone ou par email.
              </p>
            </td>
          </tr>
          <tr>
            <td style="padding:0 32px 32px;text-align:center;">
              <a href="mailto:{$support}" style="display:inline-block;background:linear-gradient(135deg,#F5426C,#ff4a7586);
                color:#0A1620;text-decoration:none;font-weight:700;font-size:13px;padding:12px 28px;border-radius:9px;">
                Contacter l'assistance
              </a>
            </td>
          </tr>
          <tr>
            <td style="padding:16px 32px;border-top:1px solid #ffffff14;text-align:center;">
              <p style="color:#F5FAFC59;font-size:11px;margin:0;">
                © CityGuard — Signaler, suivre, protéger.<br>
                Si vous n'êtes pas à l'origine de cette demande, ignorez simplement cet email.
              </p>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
}