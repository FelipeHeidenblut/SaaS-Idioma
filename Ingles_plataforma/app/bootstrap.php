<?php
declare(strict_types=1);

function appConfig(): array
{
    static $config;
    $path = __DIR__ . '/config.php';
    return $config ??= is_file($path) ? require $path : [];
}

function db(): PDO
{
    static $connection;
    if ($connection instanceof PDO) {
        return $connection;
    }

    $config = appConfig();
    if ($config === []) {
        throw new RuntimeException('Configure app/config.php antes de usar o banco.');
    }
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $config['host'], $config['port'], $config['database']);
    $connection = new PDO($dsn, $config['user'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $connection;
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function input(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function startSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    ini_set('session.use_strict_mode', '1');
    session_name('petroenglish');
    session_set_cookie_params(['path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    if (!@session_start()) {
        failUnavailable(new RuntimeException('Não foi possível iniciar a sessão. Verifique session.save_path.'));
    }
}

function csrf(): string
{
    startSession();
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function validCsrf(): bool
{
    startSession();
    return isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], input('csrf'));
}

function redirect(string $path): never
{
    header('Location: ' . $path, true, 303);
    exit;
}

function requirePost(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        exit;
    }
}

function failUnavailable(Throwable $error): never
{
    error_log('PetroEnglish: ' . $error->getMessage());
    http_response_code(503);
    $title = 'Serviço indisponível';
    require __DIR__ . '/templates/head.php';
    echo '<main class="shell enrollment"><h1>Serviço temporariamente indisponível</h1><p>Tente novamente em instantes.</p></main>';
    require __DIR__ . '/templates/end.php';
    exit;
}

function currentStudent(): ?array
{
    startSession();
    if (!isset($_SESSION['student_id'])) {
        return null;
    }
    try {
        $query = db()->prepare('SELECT s.id, s.name, s.email, t.student_id IS NOT NULL AS teacher
                                FROM students s LEFT JOIN teacher_accounts t ON t.student_id = s.id
                                WHERE s.id = ? AND s.active = 1');
        $query->execute([$_SESSION['student_id']]);
        $student = $query->fetch();
        if (!$student) {
            unset($_SESSION['student_id']);
            return null;
        }
        return $student;
    } catch (Throwable $error) {
        failUnavailable($error);
    }
}

function requireStudent(): array
{
    header('Cache-Control: private, no-store');
    $student = currentStudent();
    if ($student === null) {
        redirect('/login.php');
    }
    return $student;
}

function lessonUrl(string $id, string $track): string
{
    return '/aula/?' . http_build_query(['id' => $id, 'trilha' => $track]);
}

function trackUrl(string $track): string
{
    return '/dashboard/?' . http_build_query(['trilha' => $track]);
}

function lessonVideoId(array $lesson): ?string
{
    $id = $lesson['youtube_id'] ?? '';
    return preg_match('/\A[A-Za-z0-9_-]{11}\z/', $id) === 1 ? $id : null;
}

function lessonAvailable(array $lesson): bool
{
    return ($lesson['description'] ?? '') !== '' || lessonVideoId($lesson) !== null;
}

function requireTeacher(): array
{
    $account = requireStudent();
    if (!$account['teacher']) {
        http_response_code(403);
        $title = 'Acesso restrito | PetroEnglish';
        require __DIR__ . '/templates/head.php';
        echo '<main class="shell enrollment"><h1>Acesso restrito ao professor</h1><p><a href="/dashboard/">Voltar à área do aluno</a></p></main>';
        require __DIR__ . '/templates/end.php';
        exit;
    }
    return $account;
}
