<?php
// concact.php - traitement propre du formulaire de contact

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo 'Accès refusé. Méthode POST requise.';
    exit;
}

// Récupération et nettoyage
$nom = isset($_POST['nom']) ? trim($_POST['nom']) : '';
$telephone = isset($_POST['tel']) ? trim($_POST['tel']) : '';
$besoin = isset($_POST['besoin']) ? trim($_POST['besoin']) : '';
$timing = isset($_POST['timing']) ? trim($_POST['timing']) : '';

$nom = filter_var($nom, FILTER_SANITIZE_STRING);
$telephone = filter_var($telephone, FILTER_SANITIZE_STRING);
$besoin = filter_var($besoin, FILTER_SANITIZE_STRING);
$timing = filter_var($timing, FILTER_SANITIZE_STRING);

// Validation minimale
$erreurs = [];
if ($nom === '') {
    $erreurs[] = 'Le nom est obligatoire.';
}
if ($telephone === '') {
    $erreurs[] = 'Le téléphone est obligatoire.';
}
if (!empty($telephone) && !preg_match('/^[0-9 +().-]{6,20}$/', $telephone)) {
    $erreurs[] = 'Le format du téléphone est invalide.';
}

if (!empty($erreurs)) {
    http_response_code(400);
    echo implode(' ', $erreurs);
    exit;
}

// Préparation de l'email
$to = 'votre-email@exemple.com'; // Remplacez par votre adresse
$subject = 'Nouvelle demande de devis : ' . $nom;

$body = "Nouvelle demande de contact\n";
$body .= "Nom : {$nom}\n";
$body .= "Téléphone : {$telephone}\n";
$body .= "Besoin : {$besoin}\n";
$body .= "Timing : {$timing}\n";
$body .= "Date : " . date('Y-m-d H:i:s') . "\n";

$headers = [];
$headers[] = 'From: contact@votre-site.com';
$headers[] = 'Reply-To: contact@votre-site.com';
$headers[] = 'MIME-Version: 1.0';
$headers[] = 'Content-Type: text/plain; charset=UTF-8';

// Envoi
$success = mail($to, $subject, $body, implode("\r\n", $headers));

if ($success) {
    http_response_code(200);
    echo 'Merci ! Votre demande a bien été envoyée.';
} else {
    http_response_code(500);
    echo 'Désolé, une erreur est survenue lors de l\'envoi.';
}

