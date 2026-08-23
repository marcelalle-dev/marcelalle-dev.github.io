<?php
/**
 * Endpoint d'envoi du formulaire de contact.
 * Reçoit : nom, email, sujet, message (+ champ piège "site_web" laissé vide).
 * N'utilise PAS la base de données — uniquement le SMTP (includes/mailer.php).
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/mailer.php';

// Échappement HTML local (functions.php non inclus : évite toute dépendance MySQL)
if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

header('Content-Type: application/json; charset=UTF-8');

function repondre(bool $ok, int $codeHttp, string $message): void
{
    http_response_code($codeHttp);
    echo json_encode(['ok' => $ok, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    repondre(false, 405, 'Méthode non autorisée.');
}

// Champ piège anti-robots : doit rester vide
if (!empty($_POST['site_web'])) {
    repondre(true, 200, 'Message envoyé.'); // réponse neutre, aucun envoi réel
}

$nom    = trim((string) ($_POST['nom'] ?? ''));
$email  = trim((string) ($_POST['email'] ?? ''));
$sujet  = trim((string) ($_POST['sujet'] ?? ''));
$message = trim((string) ($_POST['message'] ?? ''));

if ($nom === '' || $email === '' || $sujet === '' || $message === '') {
    repondre(false, 400, 'Veuillez remplir tous les champs.');
}
if (mb_strlen($nom) > 100 || mb_strlen($sujet) > 150) {
    repondre(false, 400, 'Nom ou sujet trop long.');
}
if (mb_strlen($message) > 5000) {
    repondre(false, 400, 'Message trop long (5000 caractères maximum).');
}
if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    repondre(false, 400, 'Adresse email invalide.');
}

// Anti-spam : un message par minute et par adresse IP
$fichierThrottle = sys_get_temp_dir() . '/portfolio_contact_' . md5($_SERVER['REMOTE_ADDR'] ?? 'x') . '.txt';
if (is_file($fichierThrottle) && (time() - (int) file_get_contents($fichierThrottle)) < 60) {
    repondre(false, 429, 'Veuillez patienter une minute avant un nouvel envoi.');
}

$corps = '<html><body style="font-family:Arial,Helvetica,sans-serif;max-width:600px;margin:auto;">'
    . '<h2 style="color:#4F46E5;">Nouveau message depuis le portfolio</h2>'
    . '<table cellpadding="6" style="border-collapse:collapse;">'
    . '<tr><td style="font-weight:bold;">Nom :</td><td>' . e($nom) . '</td></tr>'
    . '<tr><td style="font-weight:bold;">Email :</td><td>' . e($email) . '</td></tr>'
    . '<tr><td style="font-weight:bold;">Sujet :</td><td>' . e($sujet) . '</td></tr>'
    . '</table>'
    . '<p style="background:#F4F4F5;padding:12px;border-radius:8px;white-space:pre-wrap;">' . e($message) . '</p>'
    . '<p style="color:#71717A;font-size:12px;">Envoyé le ' . date('d/m/Y à H:i') . ' — portfolio ALLE Sourou Marcel</p>'
    . '</body></html>';

$envoye = envoyerEmail(
    CONTACT_EMAIL,
    'Portfolio — contact : ' . $sujet,
    $corps,
    ['replyTo' => $email, 'replyToNom' => $nom]
);

if (!$envoye) {
    error_log('[contact] Échec d’envoi SMTP depuis ' . $email);
    repondre(false, 500, 'Erreur technique lors de l’envoi. Réessayez ou écrivez directement à ' . CONTACT_EMAIL . '.');
}

@file_put_contents($fichierThrottle, (string) time());
repondre(true, 200, 'Message envoyé.');
