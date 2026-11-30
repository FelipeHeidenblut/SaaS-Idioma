<?php
declare(strict_types=1);

function paymentSettings(): array
{
    return appConfig()['infinitepay'] ?? [];
}

function checkoutEnabled(): bool
{
    $settings = paymentSettings();
    $site = $settings['site_url'] ?? '';
    return !empty($settings['enabled'])
        && paymentCredentialsReady()
        && is_int($settings['price_cents'] ?? null) && $settings['price_cents'] >= 100
        && filter_var($settings['support_email'] ?? '', FILTER_VALIDATE_EMAIL) !== false
        && filter_var($site, FILTER_VALIDATE_URL) !== false
        && preg_match('~\Ahttps://[a-z0-9.-]+(?::[0-9]+)?/?\z~i', $site) === 1;
}

function paymentCredentialsReady(): bool
{
    $settings = paymentSettings();
    return preg_match('/\Ainchk_[A-Za-z0-9_-]+\z/', $settings['api_key'] ?? '') === 1
        && preg_match('/\A[A-Za-z0-9_.-]+\z/', $settings['handle'] ?? '') === 1;
}

function infinitePayRequest(string $endpoint, array $payload): array
{
    if (!paymentCredentialsReady()) throw new RuntimeException('Credenciais da InfinitePay ausentes.');
    $curl = curl_init('https://api.checkout.infinitepay.io/' . $endpoint);
    curl_setopt_array($curl, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Accept: application/json',
            'X-Api-Key: ' . paymentSettings()['api_key'],
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_THROW_ON_ERROR),
    ]);
    $body = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    if (!is_string($body) || $status < 200 || $status >= 300 || strlen($body) > 65536) {
        throw new RuntimeException('A API da InfinitePay não respondeu à operação ' . $endpoint . ' (HTTP ' . $status . ').');
    }
    $result = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
    if (!is_array($result)) throw new RuntimeException('Resposta inválida da InfinitePay.');
    return $result;
}

function orderById(string $id): ?array
{
    if (preg_match('/\A[a-f0-9]{32}\z/', $id) !== 1) return null;
    $query = db()->prepare('SELECT * FROM checkout_orders WHERE order_id = ?');
    $query->execute([$id]);
    return $query->fetch() ?: null;
}

function getCheckoutLink(array $order): string
{
    if ($order['checkout_url'] !== null) return $order['checkout_url'];

    $settings = paymentSettings();
    $site = rtrim($settings['site_url'], '/');
    $result = infinitePayRequest('links', [
        'handle' => $settings['handle'],
        'order_nsu' => $order['order_id'],
        'redirect_url' => $site . '/compra/retorno.php',
        'webhook_url' => $site . '/api/infinitepay.php',
        'items' => [['quantity' => 1, 'price' => (int) $order['amount_cents'], 'description' => 'Inglês de Campo']],
        'customer' => ['name' => $order['name'], 'email' => $order['email']],
        'options' => [
            'single_payment' => true,
            'valid_until' => gmdate(DATE_ATOM, (int) $order['expires_at']),
            'require_delivery_address' => false,
            'payment_methods_enabled' => ['credit_card', 'pix'],
        ],
    ]);
    $url = $result['url'] ?? null;
    if (!is_string($url) || strlen($url) > 2048
        || preg_match('~\Ahttps://(?:checkout|buy)\.infinitepay\.io/[^\s\\\\]+\z~i', $url) !== 1) {
        throw new RuntimeException('A InfinitePay não retornou um link de checkout válido.');
    }
    $query = db()->prepare('UPDATE checkout_orders SET checkout_url = ? WHERE order_id = ? AND checkout_url IS NULL');
    $query->execute([$url, $order['order_id']]);
    return $url;
}

function confirmPayment(array $notice): bool
{
    $id = $notice['order_nsu'] ?? null;
    $transaction = $notice['transaction_nsu'] ?? null;
    $slug = $notice['invoice_slug'] ?? $notice['slug'] ?? null;
    if (!is_string($id) || !validPaymentReference($transaction) || !validPaymentReference($slug)) return false;
    $order = orderById($id);
    if ($order === null || $order['checkout_url'] === null) return false;
    if ($order['status'] !== 'pending') return $order['transaction_nsu'] === $transaction;

    $result = infinitePayRequest('payment_check', [
        'handle' => paymentSettings()['handle'],
        'order_nsu' => $id,
        'transaction_nsu' => $transaction,
        'slug' => $slug,
    ]);
    $paidAmount = $result['paid_amount'] ?? null;
    if (($result['success'] ?? null) !== true || ($result['paid'] ?? null) !== true
        || ($result['amount'] ?? null) !== (int) $order['amount_cents']
        || !is_int($paidAmount) || $paidAmount < (int) $order['amount_cents'] || $paidAmount > 4294967295) {
        return false;
    }

    $connection = db();
    $connection->beginTransaction();
    try {
        $query = $connection->prepare('SELECT status, transaction_nsu FROM checkout_orders WHERE order_id = ? FOR UPDATE');
        $query->execute([$id]);
        $current = $query->fetch();
        if ($current['status'] !== 'pending') {
            $connection->commit();
            return $current['transaction_nsu'] === $transaction;
        }

        $query = $connection->prepare('INSERT INTO students (name, email, password_hash)
            VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE id = id');
        $query->execute([$order['name'], $order['email'], $order['password_hash']]);
        $status = $query->rowCount() === 1 ? 'paid' : 'review';

        $query = $connection->prepare('UPDATE checkout_orders
            SET transaction_nsu = ?, paid_amount_cents = ?, status = ?, paid_at = CURRENT_TIMESTAMP, password_hash = NULL
            WHERE order_id = ?');
        $query->execute([$transaction, $paidAmount, $status, $id]);
        $connection->commit();
        return true;
    } catch (Throwable $error) {
        if ($connection->inTransaction()) $connection->rollBack();
        if ($error instanceof PDOException && ($error->errorInfo[1] ?? null) === 1062) return false;
        throw $error;
    }
}

function validPaymentReference(mixed $value): bool
{
    return is_string($value) && preg_match('/\A[A-Za-z0-9_-]{1,160}\z/', $value) === 1;
}
