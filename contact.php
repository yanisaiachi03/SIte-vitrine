<?php
/**
 * contact.php — Traitement du formulaire de demande de devis
 */

// ─── Configuration ────────────────────────────────────────────────────────────
const RECIPIENT_EMAIL = 'votre-email@exemple.com';   // ← À modifier
const SENDER_DOMAIN   = 'votre-site.com';             // ← À modifier
const ALLOWED_BESOINS = ['Aide à l\'autonomie', 'Compagnie / Sorties', 'Aide aux repas'];
const ALLOWED_TIMINGS = ['Dès que possible', 'Dans le mois', 'Anticipation'];

// ─── Sécurité de base ─────────────────────────────────────────────────────────
header('Content-Type: text/plain; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Méthode non autorisée.');
}

// Protection CSRF simple via vérification de l'origine
$origin = $_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '';
if (!str_contains($origin, SENDER_DOMAIN) && !in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1'])) {
    http_response_code(403);
    exit('Origine non autorisée.');
}

// ─── Récupération des champs ──────────────────────────────────────────────────
$nom       = trim($_POST['nom']    ?? '');
$telephone = trim($_POST['tel']    ?? '');
$besoin    = trim($_POST['besoin'] ?? '');
$timing    = trim($_POST['timing'] ?? '');

// ─── Nettoyage ────────────────────────────────────────────────────────────────
// htmlspecialchars pour éviter toute injection dans l'email HTML
$nom       = htmlspecialchars($nom,       ENT_QUOTES, 'UTF-8');
$telephone = htmlspecialchars($telephone, ENT_QUOTES, 'UTF-8');

// ─── Validation ───────────────────────────────────────────────────────────────
$erreurs = [];

if ($nom === '' || mb_strlen($nom) < 2) {
    $erreurs[] = 'Le nom est obligatoire (2 caractères minimum).';
} elseif (mb_strlen($nom) > 100) {
    $erreurs[] = 'Le nom ne peut pas dépasser 100 caractères.';
}

if ($telephone === '') {
    $erreurs[] = 'Le numéro de téléphone est obligatoire.';
} elseif (!preg_match('/^[0-9 +().\\-]{6,20}$/', $telephone)) {
    $erreurs[] = 'Le format du téléphone est invalide.';
}

if ($besoin !== '' && !in_array($besoin, ALLOWED_BESOINS, true)) {
    $erreurs[] = 'Besoin sélectionné non valide.';
}

if ($timing !== '' && !in_array($timing, ALLOWED_TIMINGS, true)) {
    $erreurs[] = 'Timing sélectionné non valide.';
}

if (!empty($erreurs)) {
    http_response_code(422);
    exit(implode("\n", $erreurs));
}

// ─── Protection anti-header-injection ────────────────────────────────────────
function sanitize_header(string $value): string {
    return preg_replace('/[\r\n\t]/', '', $value);
}

// ─── Construction de l'email HTML ────────────────────────────────────────────
$date         = date('d/m/Y à H:i');
$besoinAff    = $besoin !== '' ? htmlspecialchars($besoin) : '<em>Non précisé</em>';
$timingAff    = $timing !== '' ? htmlspecialchars($timing) : '<em>Non précisé</em>';

$htmlBody = <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <style>
    body      { font-family: Arial, sans-serif; background: #f5f5f5; margin: 0; padding: 20px; }
    .card     { background: #fff; border-radius: 10px; max-width: 560px; margin: 0 auto;
                padding: 32px; border-top: 4px solid #2A6496; }
    h2        { color: #2A6496; margin: 0 0 24px; font-size: 1.2rem; }
    .row      { display: flex; gap: 12px; margin-bottom: 16px; }
    .label    { color: #888; font-size: 0.78rem; text-transform: uppercase;
                letter-spacing: .06em; margin-bottom: 4px; }
    .value    { color: #222; font-size: 1rem; font-weight: 500; }
    .badge    { display: inline-block; background: #e8f1f8; color: #2A6496;
                border-radius: 100px; padding: 4px 12px; font-size: 0.85rem; }
    .footer   { margin-top: 28px; font-size: 0.78rem; color: #bbb; border-top: 1px solid #eee;
                padding-top: 16px; }
  </style>
</head>
<body>
  <div class="card">
    <h2>📋 Nouvelle demande de devis</h2>

    <div>
      <div class="label">Nom &amp; Prénom</div>
      <div class="value">{$nom}</div>
    </div>

    <br>

    <div>
      <div class="label">Téléphone</div>
      <div class="value"><a href="tel:{$telephone}">{$telephone}</a></div>
    </div>

    <br>

    <div>
      <div class="label">Besoin</div>
      <div class="value"><span class="badge">{$besoinAff}</span></div>
    </div>

    <br>

    <div>
      <div class="label">Timing souhaité</div>
      <div class="value"><span class="badge">{$timingAff}</span></div>
    </div>

    <div class="footer">Demande reçue le {$date}</div>
  </div>
</body>
</html>
HTML;

// Version texte brut (fallback)
$besoinTxt = $besoin !== '' ? $besoin : 'Non précisé';
$timingTxt = $timing !== '' ? $timing : 'Non précisé';
$textBody = implode("\n", [
    'Nouvelle demande de devis',
    str_repeat('-', 30),
    "Nom       : {$nom}",
    "Téléphone : {$telephone}",
    "Besoin    : {$besoinTxt}",
    "Timing    : {$timingTxt}",
    "Date      : {$date}",
]);

// ─── En-têtes email multipart ─────────────────────────────────────────────────
$boundary = '----=_Part_' . md5(uniqid((string)mt_rand(), true));
$senderEmail = 'contact@' . SENDER_DOMAIN;
$nomSanitized = sanitize_header($nom);

$headers = implode("\r\n", [
    'From: Formulaire Site <' . $senderEmail . '>',
    'Reply-To: ' . $senderEmail,
    'MIME-Version: 1.0',
    'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
    'X-Mailer: PHP/' . phpversion(),
]);

$message  = "--{$boundary}\r\n";
$message .= "Content-Type: text/plain; charset=UTF-8\r\n";
$message .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
$message .= $textBody . "\r\n\r\n";
$message .= "--{$boundary}\r\n";
$message .= "Content-Type: text/html; charset=UTF-8\r\n";
$message .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
$message .= $htmlBody . "\r\n\r\n";
$message .= "--{$boundary}--";

$subject = '=?UTF-8?B?' . base64_encode("Demande de devis – {$nom}") . '?=';

// ─── Envoi ────────────────────────────────────────────────────────────────────
$sent = mail(RECIPIENT_EMAIL, $subject, $message, $headers);

if ($sent) {
    http_response_code(200);
    exit('Merci ! Votre demande a bien été envoyée. Je vous recontacterai très prochainement.');
} else {
    error_log('[contact.php] Échec envoi mail – Nom: ' . $nom . ' – Tel: ' . $telephone);
    http_response_code(500);
    exit('Une erreur est survenue lors de l\'envoi. Veuillez réessayer ou nous appeler directement.');
}
