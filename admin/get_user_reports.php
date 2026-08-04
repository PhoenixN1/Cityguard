<?php
session_start();
require_once 'connexion.php';
require_once 'config_entreprises.php';

// Toujours répondre en JSON, même en cas d'erreur
header('Content-Type: application/json; charset=utf-8');

// --- Vérification de la session admin ---
if (!isset($_SESSION['admin_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Non authentifié']);
    exit();
}

$typeEntreprise = $_SESSION['type_entreprise'] ?? null;
if (!$typeEntreprise) {
    http_response_code(403);
    echo json_encode(['error' => 'Session invalide']);
    exit();
}

// --- Validation du paramètre user_id ---
$userId = isset($_GET['user_id']) ? (int) $_GET['user_id'] : 0;
if ($userId <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'user_id invalide']);
    exit();
}

// --- Construction du filtre par entreprise (même logique que la page principale) ---
$filtreEntreprise = construire_filtre_categorie($typeEntreprise, 'r');
$filtreSql = $filtreEntreprise['sql'];
$filtreParams = $filtreEntreprise['params'];

try {
    $sql = "SELECT r.*
            FROM rapports r
            WHERE r.utilisateur_id = ?
            AND $filtreSql
            ORDER BY r.date_creation DESC";

    $params = array_merge([$userId], $filtreParams);

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rapports = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($rapports);
    exit();

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur de base de données', 'details' => $e->getMessage()]);
    exit();
}