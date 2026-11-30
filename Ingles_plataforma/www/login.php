<?php
declare(strict_types=1);

$app = dirname(__DIR__) . '/app';
require $app . '/bootstrap.php';
header('Cache-Control: private, no-store');

$current = currentStudent();
if ($current !== null) {
    redirect($current['teacher'] ? '/professor/' : '/dashboard/');
}
$token = csrf();
$feedback = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(input('email'));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    if (!validCsrf()) {
        http_response_code(403);
        $feedback = 'Recarregue a página e tente novamente.';
    } elseif (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || $password === '' || strlen($password) > 72 || str_contains($password, "\0")) {
        http_response_code(422);
        $feedback = 'Confira seu e-mail e sua senha.';
    } else {
        try {
            $connection = db();
            $period = intdiv(time(), 900);
            $clientKey = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? '');
            $query = $connection->prepare(
                'INSERT INTO login_attempts (client_key, period, attempts) VALUES (?, ?, 1)
                 ON DUPLICATE KEY UPDATE attempts = LEAST(attempts + 1, 13)'
            );
            $query->execute([$clientKey, $period]);
            $query = $connection->prepare('SELECT attempts FROM login_attempts WHERE client_key = ? AND period = ?');
            $query->execute([$clientKey, $period]);
            if ((int) $query->fetchColumn() > 12) {
                http_response_code(429);
                header('Retry-After: ' . (($period + 1) * 900 - time()));
                $feedback = 'Muitas tentativas. Aguarde alguns minutos antes de tentar novamente.';
            } else {
                if (random_int(1, 100) === 1) {
                    $cleanup = $connection->prepare('DELETE FROM login_attempts WHERE period < ?');
                    $cleanup->execute([$period - 1]);
                }
                $query = $connection->prepare('SELECT s.id, s.password_hash, t.student_id IS NOT NULL AS teacher
                                            FROM students s LEFT JOIN teacher_accounts t ON t.student_id = s.id
                                            WHERE s.email = ? AND s.active = 1');
                $query->execute([$email]);
                $account = $query->fetch();
                $dummyHash = '$2y$12$9VJnfIMXlV6gc5MA2aAOgO4uY.RSwDJ/jKD2Kv7uZR0rRxZ7Yf.Iq';
                if (password_verify($password, $account['password_hash'] ?? $dummyHash) && $account) {
                    session_regenerate_id(true);
                    $_SESSION = ['student_id' => (int) $account['id']];
                    session_write_close();
                    redirect($account['teacher'] ? '/professor/' : '/dashboard/');
                }
                http_response_code(401);
                $feedback = 'E-mail ou senha inválidos.';
            }
        } catch (Throwable $error) {
            failUnavailable($error);
        }
    }
}
session_write_close();
$title = 'Acesso do aluno | PetroEnglish';
$privatePage = true;
require $app . '/templates/head.php';
?>
<header class="site-header">
  <div class="shell header-inner"><?php require $app . '/templates/brand.php' ?></div>
</header>
<main class="shell auth-layout">
  <div>
    <h1>Área do aluno</h1>
    <p class="section-description">Entre com os dados da sua matrícula para acessar as trilhas de inglês técnico.</p>
    <a class="auth-link" href="/#inscricao">Quero receber informações sobre o curso</a>
  </div>
  <form class="enrollment-form" method="post" action="/login.php">
    <input type="hidden" name="csrf" value="<?= e($token) ?>">
    <div class="form-field">
      <label for="email">E-mail</label>
      <input id="email" type="email" name="email" value="<?= e($email) ?>" required maxlength="254" autocomplete="username">
    </div>
    <div class="form-field">
      <label for="password">Senha</label>
      <input id="password" type="password" name="password" required maxlength="72" autocomplete="current-password">
    </div>
    <button type="submit" class="button button--primary">Entrar</button>
    <?php if ($feedback !== ''): ?><p class="form-message form-message--error" role="alert"><?= e($feedback) ?></p><?php endif ?>
  </form>
</main>
<?php require $app . '/templates/footer.php'; require $app . '/templates/end.php'; ?>
