<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';
requirePost();
if (!validCsrf()) {
    http_response_code(403);
    exit('Recarregue a página e tente novamente.');
}
$_SESSION = [];
$params = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires' => time() - 3600,
    'path' => $params['path'],
    'secure' => $params['secure'],
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_destroy();
redirect('/login.php');
