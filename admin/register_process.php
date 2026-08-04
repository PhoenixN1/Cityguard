<?php
require_once __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: register.php');
    exit;
}

$errors = [];

$nom = trim($_POST['nom'] ?? '');
$email = trim($_POST['email'] ?? '');
$typeEntreprise = $_POST['type_entreprise'] ?? '';
$motDePasse = $_POST['mot_de_passe'] ?? '';
$confirmPassword = $_POST['confirm_password'] ?? '';
$terms = isset($_POST['terms']);

$old = [
    'nom'             => $nom,
    'email'           => $email,
    'type_entreprise' => $typeEntreprise,
];

if (!verifyCsrf($_POST['csrf_token'] ?? null)) {
    $errors[] = "Session invalide, merci de réessayer.";
}

if ($nom === '') {
    $errors[] = "Le nom de l'entreprise est requis.";
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = "L'adresse email n'est pas valide.";
}

if (!array_key_exists($typeEntreprise, $typesEntreprise)) {
    $errors[] = "Merci de sélectionner un type d'entreprise valide.";
}

if (strlen($motDePasse) < 8) {
    $errors[] = "Le mot de passe doit contenir au moins 8 caractères.";
}

if ($motDePasse !== $confirmPassword) {
    $errors[] = "Les mots de passe ne correspondent pas.";
}

if (!$terms) {
    $errors[] = "Vous devez accepter les conditions d'utilisation.";
}

if (empty($errors) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $stmt = $pdo->prepare("SELECT id FROM admins WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $errors[] = "Cette adresse email est déjà utilisée.";
    }
}

if (empty($errors) && array_key_exists($typeEntreprise, $typesEntreprise)) {
    $stmt = $pdo->prepare("SELECT id FROM admins WHERE type_entreprise = ?");
    $stmt->execute([$typeEntreprise]);
    if ($stmt->fetch()) {
        $errors[] = "Cette catégorie possède déjà une entreprise enregistrée.";
    }
}

if (!empty($errors)) {
    flash('errors', $errors);
    flash('old', $old);
    header('Location: register.php');
    exit;
}

$hashedPassword = password_hash($motDePasse, PASSWORD_DEFAULT);

try {
    $stmt = $pdo->prepare(
        "INSERT INTO admins (nom, email, mot_de_passe, type_entreprise) VALUES (?, ?, ?, ?)"
    );
    $stmt->execute([$nom, $email, $hashedPassword, $typeEntreprise]);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        flash('errors', ["Cette catégorie ou cet email est déjà enregistré."]);
    } else {
        flash('errors', ["Une erreur est survenue, merci de réessayer."]);
    }
    flash('old', $old);
    header('Location: register.php');
    exit;
}

unset($_SESSION['csrf_token']);
flash('success', 'Compte créé avec succès. Vous pouvez maintenant vous connecter.');
header('Location: cityguard-admin.php');
exit;