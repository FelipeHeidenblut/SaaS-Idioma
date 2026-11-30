<?php
declare(strict_types=1);

$app = dirname(__DIR__) . '/app';
require $app . '/bootstrap.php';
require $app . '/infinitepay.php';
require $app . '/icons.php';
$selling = checkoutEnabled();
$templates = $app . '/templates';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (!in_array($path, ['/', '/index.php'], true)) {
    http_response_code(404);
    $title = 'Página não encontrada | Inglês de Campo';
    require $templates . '/head.php';
    echo '<main class="shell enrollment"><h1>Página não encontrada</h1><p><a href="/">Voltar ao início</a></p></main>';
    require $templates . '/end.php';
    exit;
}
$catalog = require $app . '/catalog.php';
$topics = array_map(fn ($id) => $catalog['lessons'][$id], [
    'passagem-de-turno', 'comunicacao-por-radio', 'relatorios-e-ocorrencias',
]);
$token = csrf();
$feedback = $_SESSION['enrollment_feedback'] ?? null;
unset($_SESSION['enrollment_feedback']);
session_write_close();
header('Cache-Control: private, no-store');
$title = 'Inglês de Campo | Inglês para petróleo e gás';
$description = 'Pratique o inglês usado na passagem de turno, na comunicação por rádio e nos relatórios de operação. Experimente uma aula de Inglês de Campo.';
$salesStyles = true;
$script = 'landing';
require $templates . '/head.php';
?>
<div class="sales-page">
  <a class="skip-link" href="#conteudo-principal">Pular para o conteúdo</a>
  <header class="sales-header">
    <div class="shell sales-header-inner">
      <?php require $templates . '/brand.php' ?>
      <nav class="sales-nav" aria-label="Navegação principal">
        <a class="sales-nav-section" href="#conteudo">O que você aprende</a>
        <a class="sales-nav-section" href="#exemplo">Aula de exemplo</a>
        <a class="sales-login" href="/dashboard/">Área do aluno <span class="sales-external-icon"><?= icon('arrow-left', 14) ?></span></a>
      </nav>
    </div>
  </header>

  <main id="conteudo-principal" tabindex="-1">
    <section class="sales-hero" aria-labelledby="sales-title">
      <img class="sales-hero-image" src="/assets/images/plataforma-p51.webp" width="1440" height="960" fetchpriority="high" alt="">
      <div class="shell sales-hero-inner">
        <div class="sales-intro">
          <p class="sales-kicker">Inglês técnico para petróleo e gás</p>
          <h1 id="sales-title">Fale inglês nas<br class="sales-title-break"> situações reais<br class="sales-title-break"> <em>da operação.</em></h1>
          <p>Pratique a passagem de turno, a comunicação por rádio e os relatórios em inglês com exemplos da rotina de petróleo e gás.</p>
          <div class="sales-hero-actions">
            <a class="sales-button sales-button--yellow sales-mobile-enroll" href="#inscricao">Quero me inscrever <span aria-hidden="true">↓</span></a>
            <a class="sales-button sales-button--glass" href="#exemplo"><?= icon('book-open', 16) ?> Ver aula de exemplo</a>
            <?php if ($selling): ?><a class="sales-underlink" href="/compra/">Comprar o curso <span class="sales-external-icon"><?= icon('arrow-left', 14) ?></span></a><?php endif ?>
          </div>
        </div>

        <section class="sales-form-card" id="inscricao" aria-labelledby="enrollment-title" tabindex="-1">
          <h2 id="enrollment-title">Inscreva-se para receber informações</h2>
          <p>Deixe seu contato para receber detalhes sobre o curso e as matrículas.</p>
          <form id="enrollment-form" method="post" action="/api/inscricoes.php" aria-labelledby="enrollment-title">
            <input type="hidden" name="csrf" value="<?= e($token) ?>">
            <div class="sales-field">
              <label for="enrollment-name">Nome</label>
              <input id="enrollment-name" name="name" autocomplete="name" required maxlength="120" placeholder="Seu nome">
            </div>
            <div class="sales-field">
              <label for="enrollment-email">E-mail</label>
              <input id="enrollment-email" name="email" type="email" autocomplete="email" required maxlength="254" placeholder="voce@exemplo.com">
            </div>
            <details class="sales-optional">
              <summary>Adicionar área de atuação <span>(opcional)</span></summary>
              <div class="sales-field">
                <label for="enrollment-area">Área de atuação</label>
                <input id="enrollment-area" name="area" maxlength="100" placeholder="Ex.: manutenção ou logística">
              </div>
            </details>
            <button class="sales-button sales-button--yellow" type="submit"><span data-submit-label>Enviar inscrição</span> <span aria-hidden="true">→</span></button>
            <p class="form-message<?= $feedback ? ($feedback['success'] ? ' form-message--success' : ' form-message--error') : '' ?>" role="status" data-enrollment-feedback><?= e($feedback['message'] ?? '') ?></p>
            <p class="sales-form-note">Usaremos seu e-mail para entrar em contato sobre o curso. O envio do formulário é gratuito.</p>
          </form>
        </section>
      </div>
    </section>

    <section class="sales-section" id="conteudo" aria-labelledby="topics-title">
      <div class="shell">
        <p class="sales-kicker">O que você aprende</p>
        <h2 id="topics-title">Inglês para a rotina de operação</h2>
        <div class="sales-topic-grid">
          <?php $topicIcons = ['waves', 'library-big', 'book-open']; foreach ($topics as $index => $lesson): ?>
            <article class="sales-topic">
              <span class="sales-topic-icon"><?= icon($topicIcons[$index], 21) ?></span>
              <h3><?= e($lesson['title']) ?></h3>
              <p><?= e($lesson['description']) ?></p>
              <blockquote lang="en">“<?= e($lesson['example']) ?>”</blockquote>
            </article>
          <?php endforeach ?>
        </div>
      </div>
    </section>

    <section class="sales-section sales-sample" id="exemplo" aria-labelledby="sample-title">
      <div class="shell">
        <p class="sales-kicker">Aula de exemplo</p>
        <h2 id="sample-title">Passagem de turno</h2>
        <p class="sales-section-copy">Leia o diálogo e descubra o que a próxima equipe precisa acompanhar.</p>
        <div class="sales-sample-grid">
          <div class="sales-dialogue">
            <p class="sales-speaker">Quem está saindo do turno</p>
            <p class="sales-line" lang="en">“The inspection is complete. The pump repair is still pending.”</p>
            <p class="sales-speaker">Quem está assumindo</p>
            <p class="sales-line" lang="en">“Got it. I’ll follow up with maintenance.”</p>
            <details>
              <summary><span class="translation-closed">Ver tradução</span><span class="translation-open">Ocultar tradução</span></summary>
              <p>“A inspeção foi concluída. O reparo da bomba ainda está pendente.”</p>
              <p>“Entendido. Vou acompanhar isso com a equipe de manutenção.”</p>
            </details>
          </div>

          <form class="sales-practice" id="sample-practice">
            <fieldset>
              <legend>O que ficou pendente?</legend>
              <label><input type="radio" name="handover-answer" value="inspection" required> A inspeção</label>
              <label><input type="radio" name="handover-answer" value="repair" required> O reparo da bomba</label>
              <label><input type="radio" name="handover-answer" value="report" required> O relatório do turno</label>
            </fieldset>
            <button class="sales-button sales-button--solid" type="submit">Conferir resposta <span aria-hidden="true">→</span></button>
            <p class="sales-practice-feedback" role="status" data-practice-feedback></p>
          </form>
        </div>
      </div>
    </section>

    <section class="sales-section" aria-labelledby="faq-title">
      <div class="shell sales-faq">
        <h2 id="faq-title">Perguntas frequentes</h2>
        <div>
          <details>
            <summary>Para quem é o Inglês de Campo?</summary>
            <p>Para quem trabalha ou quer trabalhar em petróleo e gás e precisa praticar a comunicação em inglês em situações de operação, em terra ou no mar.</p>
          </details>
          <details>
            <summary>Posso conhecer o conteúdo antes de me inscrever?</summary>
            <p>Sim. A <a href="#exemplo">aula de exemplo</a> tem um diálogo em inglês, tradução e um exercício com resposta na hora.</p>
          </details>
          <details>
            <summary>O que acontece depois de enviar a inscrição?</summary>
            <p>Seu interesse fica registrado para que a equipe possa enviar informações sobre o curso e as matrículas ao e-mail informado.</p>
          </details>
        </div>
      </div>
    </section>

    <div class="sales-close">
      <div class="shell">
        <p>Quer receber informações sobre o curso?</p>
        <a class="sales-button sales-button--yellow" href="#inscricao">Ir para a inscrição <span aria-hidden="true">↑</span></a>
      </div>
    </div>
  </main>

  <?php require $templates . '/footer.php'; ?>
</div>
<?php require $templates . '/end.php'; ?>
