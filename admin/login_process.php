<?php
session_start();
require_once 'connexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $mot_de_passe = $_POST['mot_de_passe'] ?? '';

    if ($email === '' || $mot_de_passe === '') {
        header('Location: Cityguard-admin-connexion.php?error=1');
        exit();
    }

    $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ?");
    $stmt->execute([$email]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($mot_de_passe, $admin['mot_de_passe'])) {

        // Régénérer l'ID de session à chaque connexion (protection fixation de session)
        session_regenerate_id(true);

        // ⚠️ C'était ici le bug : type_entreprise (et email) n'étaient jamais
        // enregistrés en session, alors que TOUT le dashboard multi-entreprise
        // en dépend pour filtrer les données.
        $_SESSION['admin_id']        = $admin['id'];
        $_SESSION['nom']             = $admin['nom'];
        $_SESSION['email']           = $admin['email'];
        $_SESSION['type_entreprise'] = $admin['type_entreprise'];

        header('Location: Cityguard-admin.php');
        exit(); // toujours stopper l'exécution après un header Location

    } else {
        header('Location: Cityguard-admin-connexion.php?error=1');
        exit();
    }
}

// Accès direct au script sans POST -> retour au formulaire
header('Location: Cityguard-admin-connexion.php');
exit();