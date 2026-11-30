<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';
requirePost();
header('Cache-Control: no-store');
$json = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

function enrollmentResult(bool $success, string $message, int $status): never
{
    global $json;
    if ($json) {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['success' => $success, 'message' => $message], JSON_UNESCAPED_UNICODE);
        exit;
    }
    startSession();
    $_SESSION['enrollment_feedback'] = ['success' => $success, 'message' => $message];
    redirect('/#inscricao');
}

if (!validCsrf()) {
    enrollmentResult(false, 'Recarregue a página e tente novamente.', 403);
}

$name = input('name');
$email = strtolower(input('email'));
$area = input('area');
session_write_close();

if ($name === '' || mb_strlen($name) > 120 || strlen($email) > 254
    || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($area) > 100) {
    enrollmentResult(false, 'Confira o nome, o e-mail e a área de atuação.', 422);
}

try {
    $query = db()->prepare('INSERT INTO enrollments (name, email, area) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE id = id');
    $query->execute([$name, $email, $area]);
    enrollmentResult(true, 'Inscrição recebida. Seu interesse nas aulas foi registrado.', 200);
} catch (Throwable $error) {
    error_log('PetroEnglish: ' . $error->getMessage());
    enrollmentResult(false, 'Não foi possível registrar a inscrição agora. Tente novamente em instantes.', 503);
}
