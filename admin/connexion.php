<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = getenv("DB_HOST") ?: "localhost";
$dbname = getenv("DB_NAME") ?: "cityguard";
$user = getenv("DB_USER") ?: "root";
$pass = getenv("DB_PASS") ?: "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}
?>