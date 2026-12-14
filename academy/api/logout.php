<?php
require dirname(__DIR__) . '/lib/bootstrap.php';

require_post_with_csrf();

$_SESSION = [];
// Delete the session cookie too, so the browser cannot bring the old session back
$params = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires' => time() - 3600,
    'path' => $params['path'],
    'domain' => $params['domain'],
    'secure' => $params['secure'],
    'httponly' => $params['httponly'],
    'samesite' => $params['samesite'] ?: 'Lax',
]);
session_destroy();
redirect('../index.php');
