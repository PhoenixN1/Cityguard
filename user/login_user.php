<?php
session_start();
require 'connexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user) {

        if ($user['statut'] === 'bloque' || $user['actif'] == 0) {
            $_SESSION['login_error'] = "Votre compte est bloqué. Veuillez contacter l'administration.";
            header("Location: CityGuard-login-users.php"); // <-- remplace par le nom réel de ta page de login
            exit;
        }
        if (password_verify($password, $user['mot_de_passe'])) {
            $_SESSION['user'] = [
                'id' => $user['id'],
                'username' => $user['nom'],
                'email' => $user['email']
            ];
            $_SESSION['login_success'] = "Connexion réussie. Bienvenue " . $user['nom'] . " !";
            header("Location: CityGuard-login-users.php");
            exit;
        }
    }

    $_SESSION['login_error'] = "Email ou mot de passe incorrect.";
    header("Location: CityGuard-login-users.php"); // <-- même chose ici
    exit;
}
?>