<?php
require 'connexion.php';

if (!isset($_SESSION['user']) || !is_array($_SESSION['user']) || !isset($_SESSION['user']['id'])) {
    header("Location: CityGuard-login-users.php");
    exit;
}

$user_id = $_SESSION['user']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $titre = $_POST['titre'];
    $categorie_id = $_POST['type'];
    $priorite = $_POST['priorite'];
    $description = $_POST['description'];
    $latitude = $_POST['latitude'];
    $longitude = $_POST['longitude'];

    
    $media_paths = [];
    if (!empty($_FILES['media']['name'][0])) {

        foreach ($_FILES['media']['tmp_name'] as $i => $tmp) {

            $ext = pathinfo($_FILES['media']['name'][$i], PATHINFO_EXTENSION);
            $filename = time() . "_" . uniqid() . "." . $ext;
            $target = "uploads/" . $filename;

            if (move_uploaded_file($tmp, $target)) {
                $media_paths[] = $target;
            }
        }
    }

    $media_json = !empty($media_paths)
        ? json_encode($media_paths, JSON_UNESCAPED_UNICODE)
        : null;

    
    $sql = "INSERT INTO rapports 
            (utilisateur_id, categorie_id, titre, description, latitude, longitude, statut, priorite)
            VALUES 
            (:utilisateur_id, :categorie_id, :titre, :description, :latitude, :longitude, 'en_attente', :priorite)";

    $stmt = $pdo->prepare($sql);

    $result = $stmt->execute([
        ':utilisateur_id' => $user_id,
        ':categorie_id' => $categorie_id,
        ':titre' => $titre,
        ':priorite' => $priorite,
        ':description' => $description,
        ':latitude' => $latitude,
        ':longitude' => $longitude
    ]);

    if ($result) {
        header("Location: CityGuard-users-rapport.php?success=1");
        exit;
    } else {
        header("Location: CityGuard-users-rapport.php?error=1");
        exit;
    }
}
?>
