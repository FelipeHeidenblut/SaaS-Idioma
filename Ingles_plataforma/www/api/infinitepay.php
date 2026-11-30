<?php
declare(strict_types=1);

$app = dirname(__DIR__, 2) . '/app';
require $app . '/bootstrap.php';
require $app . '/infinitepay.php';
requirePost();
header('Cache-Control: no-store');
header('Content-Type: application/json; charset=UTF-8');

try {
    $body = file_get_contents('php://input', false, null, 0, 32769);
    if (!is_string($body) || strlen($body) > 32768) {
        http_response_code(400);
        echo '{"ok":false}';
        exit;
    }
    $notice = json_decode($body, true, 32);
    $confirmed = is_array($notice) && confirmPayment($notice);
    http_response_code($confirmed ? 200 : 400);
    echo $confirmed ? '{"ok":true}' : '{"ok":false}';
} catch (Throwable $error) {
    error_log('PetroEnglish checkout: ' . $error->getMessage());
    http_response_code(503);
    echo '{"ok":false}';
}
