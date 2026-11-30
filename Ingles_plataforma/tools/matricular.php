<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/app/bootstrap.php';

$hashOnly = ($argv[1] ?? '') === '--hash';
$email = strtolower(trim($argv[1] ?? ''));
$name = trim($argv[2] ?? '');
if (!$hashOnly && (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || $name === '' || mb_strlen($name) > 120)) {
    fwrite(STDERR, "Uso: php tools/matricular.php EMAIL \"NOME\" ou php tools/matricular.php --hash\n");
    exit(1);
}

$password = rtrim((string) fgets(STDIN), "\r\n");
if (strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
    fwrite(STDERR, "Informe via entrada padrão uma senha entre 12 e 72 bytes.\n");
    exit(1);
}
$hash = password_hash($password, PASSWORD_BCRYPT);
if ($hashOnly) {
    echo $hash . PHP_EOL;
    exit;
}

try {
    $query = db()->prepare('INSERT INTO students (name, email, password_hash) VALUES (?, ?, ?)');
    $query->execute([$name, $email, $hash]);
    echo "Aluno matriculado.\n";
} catch (PDOException $error) {
    if (($error->errorInfo[1] ?? null) === 1062) {
        fwrite(STDERR, "Já existe uma conta com esse e-mail.\n");
    } else {
        fwrite(STDERR, "Falha no banco ao criar a conta: " . $error->getMessage() . PHP_EOL);
    }
    exit(1);
} catch (RuntimeException $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
