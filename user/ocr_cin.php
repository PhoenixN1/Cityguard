<?php
header("Content-Type: application/json; charset=UTF-8");
error_reporting(E_ALL);
ini_set("display_errors", 1);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["error" => "Method not allowed"]);
    exit;
}

if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(["error" => "Aucune image reçue ou erreur d'upload"]);
    exit;
}

$api_key = "K83926738888957";
$file_path = $_FILES['file']['tmp_name'];
$originalName = $_FILES['file']['name'];

$allowed = ['jpg','jpeg','png','bmp','gif','tif','tiff','webp'];
$ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
if (!in_array($ext, $allowed)) {
    echo json_encode(["error"=>"Extension non autorisée"]);
    exit;
}
$cfile = curl_file_create($file_path, mime_content_type($file_path), $originalName);
$data = [
    'apikey'   => $api_key,
    'language' => 'fre',
    'file'     => $cfile
];

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "https://api.ocr.space/parse/image");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
$response = curl_exec($ch);
curl_close($ch);

$result = json_decode($response, true);
$parsed = $result["ParsedResults"][0] ?? null;
$text = $parsed["ParsedText"] ?? "";


file_put_contents("raw_debug.txt", $text);

if (trim($text) === "") {
    echo json_encode(["error" => "Aucun texte extrait"]);
    exit;
}

// Nettoyage
$clean = preg_replace('/\r\n|\r/', "\n", trim($text));
$lines = array_filter(array_map('trim', explode("\n", $clean)));

$forbidden = [
    "ROYAUME", "MAROC", "OU", "DU",
    "CARTE", "NATIONALE", "IDENTITE",
    "VALABLE", "JUSQU", "NEE", "A",
    "•", "-", ".", ":", "J"
];

// CIN
$cin = "Introuvable";
foreach ($lines as $line) {
    if (preg_match('/^[A-Z]{1,2}\d{4,10}$/', $line)) {
        $cin = $line;
        break;
    }
}

// Nom / prénom
$nom = "Non détecté";
$prenom = "Non détecté";

$onlyLetters = [];

foreach ($lines as $line) {

    // Supprimer les dates, lieux, numéros
    if (preg_match('/\d/', $line)) continue;

    // Supprimer les mots interdits
    $words = explode(" ", $line);
    $cleanWords = array_filter($words, function($w) use ($forbidden) {
        return strlen($w) > 2 && !in_array(strtoupper($w), $forbidden);
    });

    if (empty($cleanWords)) continue;

    // Si la ligne contient uniquement des lettres
    if (preg_match('/^[A-ZÉÈÊÎÔÛÄËÏÖÜÇ ]+$/u', implode(" ", $cleanWords))) {
        $onlyLetters[] = implode(" ", $cleanWords);
    }
}

// Si on trouve au moins 2 lignes, ce sont prénom + nom
if (count($onlyLetters) >= 2) {
    $prenom = trim($onlyLetters[0]);
    $nom    = trim($onlyLetters[1]);
}

echo json_encode([
    "cin"    => $cin,
    "prenom" => $prenom,
    "nom"    => $nom,
    "raw"    => $text,
    "debug"  => $onlyLetters
], JSON_UNESCAPED_UNICODE);
