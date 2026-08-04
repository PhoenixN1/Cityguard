<?php


require_once __DIR__ . '/config.php';

try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false, // vraies requêtes préparées
    ]);
} catch (PDOException $e) {
    error_log('Erreur de connexion BDD CityGuard : ' . $e->getMessage());
    http_response_code(500);
    die('Une erreur technique est survenue. Merci de réessayer plus tard.');
}