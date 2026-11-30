<?php
declare(strict_types=1);

$app = dirname(__DIR__, 2) . '/app';
require $app . '/bootstrap.php';
require $app . '/infinitepay.php';
header('Cache-Control: private, no-store');
$token = csrf();
$enabled = checkoutEnabled();
$feedback = '';
$name = $email = '';
$activeOrder = null;
$hasAccount = isset($_SESSION['student_id']) && currentStudent() !== null;
$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) {
    header('Allow: GET, HEAD, POST');
    http_response_code(405);
    exit;
}

try {
    if (isset($_SESSION['checkout_order'])) $activeOrder = orderById($_SESSION['checkout_order']);
    if ($activeOrder !== null && $activeOrder['status'] !== 'pending') redirect('/compra/retorno.php');
    if ($activeOrder !== null && (int) $activeOrder['expires_at'] <= time()) $activeOrder = null;

    if ($method === 'POST') {
        if (!$enabled || $hasAccount) {
            http_response_code(403);
            exit;
        }
        if (!validCsrf()) {
            http_response_code(403);
            $feedback = 'Atualize a página antes de tentar novamente.';
        } elseif ($activeOrder !== null) {
            redirect(getCheckoutLink($activeOrder));
        } else {
            $name = input('name');
            $email = strtolower(input('email'));
            $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            if ($name === '' || !mb_check_encoding($name, 'UTF-8') || mb_strlen($name) > 120
                || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)
                || strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
                http_response_code(422);
                $feedback = 'Confira o nome, o e-mail e a senha de 12 a 72 bytes.';
            } else {
                $query = db()->prepare('SELECT 1 FROM students WHERE email = ?');
                $query->execute([$email]);
                if ($query->fetchColumn()) {
                    http_response_code(409);
                    $feedback = 'Já existe uma conta com esse e-mail. Entre na área do aluno ou fale com o suporte.';
                } else {
                    $orderId = bin2hex(random_bytes(16));
                    $query = db()->prepare('INSERT INTO checkout_orders
                        (order_id, name, email, password_hash, amount_cents, expires_at) VALUES (?, ?, ?, ?, ?, ?)');
                    $query->execute([
                        $orderId, $name, $email, password_hash($password, PASSWORD_BCRYPT),
                        paymentSettings()['price_cents'], time() + 1800,
                    ]);
                    $_SESSION['checkout_order'] = $orderId;
                    $activeOrder = orderById($orderId);
                    redirect(getCheckoutLink($activeOrder));
                }
            }
        }
    }
} catch (Throwable $error) {
    error_log('PetroEnglish checkout: ' . $error->getMessage());
    http_response_code(503);
    $feedback = 'Não foi possível abrir o pagamento agora. Tente novamente em instantes.';
}
session_write_close();

$title = 'Matrícula | Inglês de Campo';
$privatePage = true;
require $app . '/templates/head.php';
?>
<header class="site-header"><div class="shell header-inner"><?php require $app . '/templates/brand.php' ?></div></header>
<main class="shell auth-layout">
  <div>
    <h1>Matrícula no Inglês de Campo</h1>
    <?php if ($enabled): ?>
      <?php $amount = (int) ($activeOrder['amount_cents'] ?? paymentSettings()['price_cents']); ?>
      <p class="section-description">R$ <?= e(number_format($amount / 100, 2, ',', '.')) ?> à vista no Pix. O checkout da InfinitePay exibe as opções e o valor total no cartão.</p>
      <p class="section-description">Sua conta é liberada após a InfinitePay confirmar o pagamento.</p>
      <a class="auth-link" href="mailto:<?= e(paymentSettings()['support_email']) ?>">Falar com o suporte</a>
    <?php endif ?>
  </div>
  <?php if (!$enabled): ?>
    <div><p>As matrículas online ainda estão fechadas.</p><a class="auth-link" href="/#inscricao">Registrar interesse</a></div>
  <?php elseif ($hasAccount): ?>
    <div><p>Você já está conectado à sua conta.</p><a class="auth-link" href="/dashboard/">Ir para a área do aluno</a></div>
  <?php else: ?>
    <form class="enrollment-form" method="post" action="/compra/">
      <input type="hidden" name="csrf" value="<?= e($token) ?>">
      <?php if ($activeOrder !== null): ?>
        <p>Você tem uma matrícula aguardando pagamento.</p>
      <?php else: ?>
        <div class="form-field"><label for="name">Nome</label><input id="name" name="name" autocomplete="name" maxlength="120" value="<?= e($name) ?>" required></div>
        <div class="form-field"><label for="email">E-mail da conta</label><input id="email" name="email" type="email" autocomplete="email" maxlength="254" value="<?= e($email) ?>" required></div>
        <div class="form-field"><label for="password">Crie uma senha</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required></div>
        <p class="form-note">Use o mesmo e-mail e a mesma senha para entrar após a aprovação.</p>
      <?php endif ?>
      <button type="submit" class="button button--primary"><?= $activeOrder !== null ? 'Retomar o pagamento' : 'Ir para o pagamento' ?></button>
      <?php if ($feedback !== ''): ?><p class="form-message form-message--error" role="alert"><?= e($feedback) ?></p><?php endif ?>
    </form>
  <?php endif ?>
</main>
<?php require $app . '/templates/footer.php'; require $app . '/templates/end.php'; ?>
