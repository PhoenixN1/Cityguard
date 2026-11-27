<?php
// Configuration de la base de données et helpers partagés

session_start();

$host = getenv('DB_HOST') ?: 'localhost';
$dbname = getenv('DB_NAME') ?: 'cityguard';
$dbuser = getenv('DB_USER') ?: 'root';
$dbpass = getenv('DB_PASS') ?: '';

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
        $dbuser,
        $dbpass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('Erreur de connexion à la base de données.');
}

// Génère un token CSRF unique par session
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function verifyCsrf(?string $token): bool
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token ?? '');
}

// Un seul type de service par entreprise, clé => libellé affiché
$typesEntreprise = [
    'eau'               => 'Eau',
    'electricite'       => 'Électricité',
    'routes'            => 'Routes',
    'dechets'           => 'Déchets',
    'police'            => 'Police',
    'pompiers'          => 'Pompiers',
    'sante'             => 'Santé',
    'telecommunication' => 'Télécommunication',
    'transport'         => 'Transport',
    'eclairage_public'  => 'Éclairage public',
    'environnement'     => 'Environnement',
];

function flash(string $key, $value = null)
{
    if ($value !== null) {
        $_SESSION[$key] = $value;
        return null;
    }
    $data = $_SESSION[$key] ?? null;
    unset($_SESSION[$key]);
    return $data;
}