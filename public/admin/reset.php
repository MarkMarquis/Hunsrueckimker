<?php
declare(strict_types=1);

/**
 * Admin-Passwort zurücksetzen.
 *
 * Die Seite ist nur aktiv, solange auf dem Server die Datei
 *   data/passwort-reset.txt
 * liegt. Sie enthält einen selbst gewählten Code (mind. 12 Zeichen), den man
 * hier eingeben muss. Die Datei kann nur anlegen, wer Zugriff auf den Webspace
 * hat (SFTP oder Dateimanager des Hosters); per Browser ist der Ordner data/
 * gesperrt. Nach erfolgreichem Zurücksetzen wird die Datei automatisch gelöscht.
 */

use App\Csrf;
use App\Flash;

/** @var App\App $app */
$app = require dirname(__DIR__) . '/boot.php';

header('X-Frame-Options: DENY');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');

$codeFile = APP_ROOT . '/data/passwort-reset.txt';
$ip       = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$code     = is_file($codeFile) ? trim((string) file_get_contents($codeFile)) : '';
$active   = mb_strlen($code) >= 12;
$errors   = [];
$username = '';

if ($active && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!Csrf::check()) {
        $errors[] = 'Ihre Sitzung ist abgelaufen. Bitte versuchen Sie es erneut.';
    } elseif ($app->auth->isLockedOut($ip)) {
        $errors[] = 'Zu viele Fehlversuche. Bitte warten Sie einige Minuten.';
    } elseif (!hash_equals($code, trim((string) ($_POST['code'] ?? '')))) {
        // Fehlversuch zählt wie ein falscher Login (gleiche Sperre)
        $app->db->prepare('INSERT INTO login_attempts (ip, attempted_at) VALUES (?, ?)')->execute([$ip, time()]);
        $errors[] = 'Der Code ist falsch.';
    } else {
        $stmt = $app->db->prepare('SELECT id FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $userId = $stmt->fetchColumn();

        if ($userId === false) {
            $names    = $app->db->query('SELECT username FROM users ORDER BY id')->fetchAll(PDO::FETCH_COLUMN);
            $errors[] = 'Diesen Benutzer gibt es nicht. Vorhandene Benutzer: ' . implode(', ', $names);
        }
        if (mb_strlen($password) < 10) {
            $errors[] = 'Das Passwort muss mindestens 10 Zeichen lang sein.';
        }
        if ($password !== ($_POST['password_confirm'] ?? '')) {
            $errors[] = 'Die Passwörter stimmen nicht überein.';
        }
        if (!$errors) {
            $app->auth->changePassword((int) $userId, $password);
            $app->db->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([$ip]);
            $deleted = @unlink($codeFile);
            Flash::add('success', 'Das Passwort wurde geändert. Bitte melden Sie sich jetzt an.'
                . ($deleted ? '' : ' Hinweis: Die Datei data/passwort-reset.txt konnte nicht gelöscht werden – bitte von Hand löschen.'));
            header('Location: index.php?page=login');
            exit;
        }
    }
}

$app->render('admin/reset.tpl', [
    'active'   => $active,
    'errors'   => $errors,
    'username' => $username,
]);
