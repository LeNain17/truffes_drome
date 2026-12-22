<?php
/**
 * TRUFFES DU PARADIS — traitement sécurisé du formulaire de réservation
 *
 * À PERSONNALISER : les 3 constantes ci-dessous.
 * Protections : méthode POST uniquement, contrôle de l'origine, champ piège,
 * limitation de débit par IP, validation stricte côté serveur, neutralisation
 * de l'injection d'en-têtes e-mail, échappement, aucune donnée stockée sur disque
 * (hors compteur anonymisé de limitation).
 */

declare(strict_types=1);

// ---------- CONFIGURATION ----------
const DESTINATAIRE = 'contact@VOTRE-DOMAINE.fr';   // adresse qui reçoit les demandes
const EXPEDITEUR   = 'no-reply@VOTRE-DOMAINE.fr';  // adresse de VOTRE domaine (évite le classement en spam)
const DOMAINE      = 'www.VOTRE-DOMAINE.fr';       // domaine du site (contrôle d'origine)
const MAX_PAR_HEURE = 5;                           // demandes max par adresse IP et par heure
// -----------------------------------

header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

$wantsJson = isset($_SERVER['HTTP_ACCEPT']) && str_contains((string) $_SERVER['HTTP_ACCEPT'], 'application/json');

function reponse(bool $ok, string $message, int $code, bool $json): never
{
    http_response_code($code);
    if ($json) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($ok ? ['ok' => true] : ['ok' => false, 'error' => $message], JSON_UNESCAPED_UNICODE);
    } else {
        header('Location: /' . ($ok ? '?envoye=1' : '?erreur=1') . '#reservation', true, 303);
    }
    exit;
}

// 1. POST uniquement
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    reponse(false, 'Méthode non autorisée.', 405, $wantsJson);
}

// 2. Contrôle de l'origine (anti-CSRF pour un formulaire public)
$source = $_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '';
if ($source !== '') {
    $hote = parse_url($source, PHP_URL_HOST);
    $autorises = [DOMAINE, preg_replace('/^www\./', '', DOMAINE)];
    if (!is_string($hote) || !in_array($hote, $autorises, true)) {
        reponse(false, 'Requête refusée.', 403, $wantsJson);
    }
}

// 3. Champ piège : un humain ne le remplit jamais. On répond « ok » pour ne rien révéler au robot.
if (trim((string) ($_POST['site_web'] ?? '')) !== '') {
    reponse(true, '', 200, $wantsJson);
}

// 4. Limitation de débit par IP (identifiant haché, aucune IP stockée en clair)
$ip     = $_SERVER['REMOTE_ADDR'] ?? 'inconnue';
$cle    = hash('sha256', $ip . '|' . DOMAINE);
$fichier = sys_get_temp_dir() . '/tdp_rl_' . $cle;
$maintenant = time();
$horodatages = [];
if (is_file($fichier)) {
    $lu = @file_get_contents($fichier);
    if ($lu !== false) {
        $horodatages = array_filter(array_map('intval', explode(',', $lu)), static fn (int $t): bool => $t > $maintenant - 3600);
    }
}
if (count($horodatages) >= MAX_PAR_HEURE) {
    reponse(false, 'Trop de demandes. Réessayez plus tard ou appelez Yann.', 429, $wantsJson);
}

// 5. Nettoyage / validation stricte
function propre(string $valeur, int $max): string
{
    $valeur = trim($valeur);
    $valeur = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $valeur) ?? '';
    return mb_substr($valeur, 0, $max);
}
function une_ligne(string $valeur): string
{
    return trim(preg_replace('/[\r\n\t]+/', ' ', $valeur) ?? '');
}

$nom          = une_ligne(propre((string) ($_POST['nom'] ?? ''), 100));
$email        = une_ligne(propre((string) ($_POST['email'] ?? ''), 150));
$telephone    = une_ligne(propre((string) ($_POST['telephone'] ?? ''), 30));
$date         = une_ligne(propre((string) ($_POST['date'] ?? ''), 10));
$participants = filter_var($_POST['participants'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 20]]);
$message      = propre((string) ($_POST['message'] ?? ''), 1500);

$erreur = null;
if (mb_strlen($nom) < 2) {
    $erreur = 'Indiquez votre nom et prénom.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $erreur = 'Adresse e-mail invalide.';
} elseif (!preg_match('/^[0-9+().\s-]{6,25}$/', $telephone)) {
    $erreur = 'Numéro de téléphone invalide.';
} elseif ($participants === false || $participants === null) {
    $erreur = 'Nombre de participants invalide (1 à 20).';
} else {
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    $ok = $d && $d->format('Y-m-d') === $date;
    if (!$ok) {
        $erreur = 'Date invalide.';
    } elseif ((int) $d->format('N') !== 6) {
        $erreur = 'Choisissez un samedi.';
    } elseif ($d <= new DateTimeImmutable('today') || $d > new DateTimeImmutable('+1 year')) {
        $erreur = 'Choisissez un samedi à venir (dans l\'année).';
    }
}
if ($erreur !== null) {
    reponse(false, $erreur, 422, $wantsJson);
}

// 6. Construction du mail (l'e-mail du visiteur n'est JAMAIS mis dans From, seulement Reply-To, après validation)
$sujet = 'Demande de réservation — ' . $d->format('d/m/Y') . ' — ' . $participants . ' pers.';
$corps = "Nouvelle demande de réservation :\n\n"
       . "Nom : $nom\n"
       . "E-mail : $email\n"
       . "Téléphone : $telephone\n"
       . "Samedi souhaité : " . $d->format('d/m/Y') . "\n"
       . "Participants : $participants\n\n"
       . "Message :\n" . ($message !== '' ? $message : '(aucun)') . "\n";

$entetes = [
    'From'         => 'Truffes du Paradis <' . EXPEDITEUR . '>',
    'Reply-To'     => $email,
    'MIME-Version' => '1.0',
    'Content-Type' => 'text/plain; charset=UTF-8',
    'X-Mailer'     => 'PHP',
];
$entetesTexte = '';
foreach ($entetes as $k => $v) {
    $entetesTexte .= $k . ': ' . une_ligne($v) . "\r\n";
}

$envoye = mail(
    DESTINATAIRE,
    mb_encode_mimeheader(une_ligne($sujet), 'UTF-8', 'B'),
    $corps,
    $entetesTexte,
    '-f' . EXPEDITEUR
);

if (!$envoye) {
    error_log('contact.php : échec de mail()');
    reponse(false, 'Envoi impossible pour le moment. Appelez Yann.', 500, $wantsJson);
}

// 7. Enregistre la demande dans le compteur de limitation
$horodatages[] = $maintenant;
@file_put_contents($fichier, implode(',', $horodatages), LOCK_EX);

reponse(true, '', 200, $wantsJson);
