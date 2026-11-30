<?php
declare(strict_types=1);

$app = dirname(__DIR__, 2) . '/app';
require $app . '/bootstrap.php';
require $app . '/infinitepay.php';
header('Cache-Control: private, no-store');
header('Referrer-Policy: no-referrer');

startSession();
$orderId = $_SESSION['checkout_order'] ?? '';
session_write_close();
$order = null;
$unavailable = false;
try {
    $order = orderById($orderId);
    if ($order !== null && $order['status'] === 'pending' && ($_GET['order_nsu'] ?? null) === $orderId
        && confirmPayment([
            'order_nsu' => $orderId,
            'transaction_nsu' => $_GET['transaction_nsu'] ?? null,
            'slug' => $_GET['slug'] ?? null,
        ])) {
        $order = orderById($orderId);
    }
} catch (Throwable $error) {
    error_log('PetroEnglish checkout: ' . $error->getMessage());
    $unavailable = true;
}

$title = 'Status da matrícula | Inglês de Campo';
$privatePage = true;
$support = paymentSettings()['support_email'] ?? '';
require $app . '/templates/head.php';
?>
<header class="site-header"><div class="shell header-inner"><?php require $app . '/templates/brand.php' ?></div></header>
<main class="shell auth-layout">
  <div>
    <?php if (($order['status'] ?? null) === 'paid'): ?>
      <h1>Pagamento confirmado</h1>
      <p class="section-description">Sua matrícula está ativa. Entre com o e-mail e a senha que você criou na compra.</p>
      <a class="auth-link" href="/login.php">Entrar na área do aluno</a>
    <?php elseif (($order['status'] ?? null) === 'review'): ?>
      <h1>Pagamento confirmado</h1>
      <p class="section-description">O e-mail já tem uma conta. Fale com o suporte para verificar sua matrícula.</p>
    <?php elseif ($unavailable): ?>
      <h1>Confirmação indisponível</h1>
      <p class="section-description">Recarregue em instantes para consultar a matrícula.</p>
    <?php elseif ($order !== null): ?>
      <h1>Aguardando confirmação</h1>
      <p class="section-description">Se já pagou, aguarde alguns instantes e atualize esta página. Se precisar retomar o pagamento, volte à matrícula.</p>
      <a class="auth-link" href="/compra/">Voltar à matrícula</a>
    <?php else: ?>
      <h1>Consultar matrícula</h1>
      <p class="section-description">Abra a página no navegador usado na compra ou tente entrar com seus dados.</p>
      <a class="auth-link" href="/login.php">Entrar na área do aluno</a>
    <?php endif ?>
    <?php if (filter_var($support, FILTER_VALIDATE_EMAIL)): ?><p><a class="auth-link" href="mailto:<?= e($support) ?>">Falar com o suporte</a></p><?php endif ?>
  </div>
</main>
<?php require $app . '/templates/footer.php'; require $app . '/templates/end.php'; ?>
