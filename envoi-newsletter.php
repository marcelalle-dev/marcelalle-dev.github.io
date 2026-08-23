<?php
/**
 * Endpoint d'inscription à la newsletter.
 * Notifie le propriétaire par email (aucune base de données requise).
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

$email = trim((string) ($_POST['email'] ?? ''));

if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    repondre(false, 400, 'Adresse email invalide.');
}
if (mb_strlen($email) > 190) {
    repondre(false, 400, 'Adresse email trop longue.');
}

// Une inscription par minute et par adresse IP
$fichierThrottle = sys_get_temp_dir() . '/portfolio_newsletter_' . md5($_SERVER['REMOTE_ADDR'] ?? 'x') . '.txt';
if (is_file($fichierThrottle) && (time() - (int) file_get_contents($fichierThrottle)) < 60) {
    repondre(false, 429, 'Veuillez patienter une minute.');
}

$corps = '<html><body style="font-family:Arial,Helvetica,sans-serif;max-width:600px;margin:auto;">'
    . '<h2 style="color:#4F46E5;">Nouvelle inscription à la newsletter</h2>'
    . '<p><strong>Email :</strong> ' . e($email) . '</p>'
    . '<p style="color:#71717A;font-size:12px;">Inscrit le ' . date('d/m/Y à H:i') . ' — portfolio ALLE Sourou Marcel</p>'
    . '</body></html>';

$envoye = envoyerEmail(CONTACT_EMAIL, 'Portfolio — nouvelle inscription newsletter', $corps);

if (!$envoye) {
    error_log('[newsletter] Échec d’envoi SMTP pour ' . $email);
    repondre(false, 500, 'Inscription impossible pour le moment.');
}

@file_put_contents($fichierThrottle, (string) time());
repondre(true, 200, 'Inscription enregistrée.');
