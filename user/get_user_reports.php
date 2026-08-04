<?php
session_start();
require_once 'connexion.php';
require_once 'config_entreprises.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_id']) || !isset($_SESSION['type_entreprise'])) {
    http_response_code(403);
    echo json_encode([]);
    exit();
}

$userId = isset($_GET['user_id']) ? (int) $_GET['user_id'] : 0;

if ($userId <= 0) {
    echo json_encode([]);
    exit();
}

$filtre = construire_filtre_categorie($_SESSION['type_entreprise'], 'r');

$sql = "SELECT r.id, r.titre, r.description, r.statut, r.priorite, r.categorie_id, r.date_creation, r.latitude, r.longitude
        FROM rapports r
        WHERE r.utilisateur_id = ? AND {$filtre['sql']}
        ORDER BY r.date_creation DESC";

$params = array_merge([$userId], $filtre['params']);

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rapports = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($rapports);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([]);
}