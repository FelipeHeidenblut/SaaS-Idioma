<?php
declare(strict_types=1);

$app = dirname(__DIR__, 2) . '/app';
require $app . '/bootstrap.php';
require $app . '/icons.php';
$student = requireStudent();
$token = csrf();
session_write_close();
require $app . '/course-lessons.php';
$catalog = studentCatalog();
$trackId = $_GET['trilha'] ?? 'intermediario';
if (!is_string($trackId) || !isset($catalog['tracks'][$trackId])) {
    $trackId = 'intermediario';
}
$track = $catalog['tracks'][$trackId];
$lessons = $catalog['lessons'];
$ids = array_merge(...array_values($track['modules']));
try {
    $query = db()->prepare('SELECT lesson_id FROM lesson_progress WHERE student_id = ?');
    $query->execute([$student['id']]);
    $completed = $query->fetchAll(PDO::FETCH_COLUMN);
} catch (Throwable $error) {
    failUnavailable($error);
}
$released = array_filter($ids, fn (string $id) => lessonAvailable($lessons[$id]));
$done = count(array_intersect($released, $completed));
$releasedCount = count($released);
$percent = $releasedCount > 0 ? (int) round($done / $releasedCount * 100) : 0;
$seconds = 0;
foreach ($ids as $id) {
    [$minutes, $remainder] = explode(':', $lessons[$id]['duration']);
    $seconds += 60 * (int) $minutes + (int) $remainder;
}
$minutes = intdiv($seconds, 60);
$duration = ($minutes >= 60 ? intdiv($minutes, 60) . 'h ' : '') . ($minutes % 60) . 'min';
$next = [];
foreach ($track['modules'] as $module => $moduleIds) {
    foreach ($moduleIds as $id) {
        if (lessonAvailable($lessons[$id]) && !in_array($id, $completed, true)) {
            $next[] = ['id' => $id, 'module' => $module];
        }
    }
}
$initial = mb_strtoupper(mb_substr($student['name'], 0, 1));
$title = 'Minhas Aulas | PetroEnglish';
$privatePage = $studentStyles = true;
$script = 'dashboard';
require $app . '/templates/head.php';
?>
<div class="petro-shell">
  <a class="skip-link" href="#conteudo-principal">Pular para o conteúdo</a>
  <aside class="petro-sidebar" aria-label="Menu do aluno">
    <?php $menuId = 'desktop'; require $app . '/templates/dashboard-menu.php' ?>
  </aside>
  <div class="petro-workspace">
    <header class="petro-header">
      <button class="petro-icon petro-mobile-toggle" type="button" aria-label="Abrir menu" aria-haspopup="dialog" data-open="menu"><?= icon('menu', 22) ?></button>
      <nav class="petro-breadcrumb" aria-label="Localização">
        <span>Minhas Trilhas</span><?= icon('chevron-right', 14) ?><strong><?= e($track['level'] . ' · ' . $track['focus']) ?></strong>
      </nav>
      <div class="petro-actions">
        <button type="button" class="petro-shortcut" aria-label="Atalho Glossário" data-open="glossary"><?= icon('search', 16) ?><span>Glossário</span></button>
        <details class="petro-profile">
          <summary><span class="petro-avatar" aria-hidden="true"><?= e($initial) ?></span><span class="petro-profile-name"><?= e($student['name']) ?></span><?= icon('chevron-down', 14) ?></summary>
          <div class="petro-profile-menu">
            <button type="button" class="petro-nav" data-open="progress">Meu Progresso</button>
            <?php if ($student['teacher']): ?><a class="petro-nav" href="/professor/">Painel do professor</a><?php endif ?>
            <a class="petro-nav" href="/">Página inicial</a>
            <form method="post" action="/logout.php">
              <input type="hidden" name="csrf" value="<?= e($token) ?>">
              <button class="petro-nav" type="submit">Sair</button>
            </form>
          </div>
        </details>
      </div>
    </header>
    <main class="petro-main" id="conteudo-principal" tabindex="-1">
      <div class="petro-heading">
        <span class="petro-heading-icon"><?= icon('waves', 25) ?></span>
        <div><h1>Inglês Técnico: <?= e($track['title']) ?></h1><p><?= count($ids) ?> aulas no catálogo · <?= e($duration) ?> previstos</p></div>
      </div>
      <?php if ($next): ?>
        <section class="petro-section" aria-labelledby="next-title">
          <h2 id="next-title">Próximas aulas</h2>
          <div class="petro-resume-grid">
            <?php foreach (array_slice($next, 0, 3) as $index => $item): $lesson = $lessons[$item['id']]; ?>
              <a class="petro-resume" href="<?= e(lessonUrl($item['id'], $trackId)) ?>">
                <span class="petro-thumb<?= $index % 2 ? ' petro-thumb--alternate' : '' ?>">
                  <span class="petro-play"><?= icon('book-open', 17) ?></span>
                  <span class="petro-duration"><?= e($lesson['duration']) ?></span>
                </span>
                <span class="petro-resume-copy">
                  <span class="petro-overline"><?= e($item['module']) ?></span>
                  <strong><?= e($lesson['title']) ?></strong>
                  <span class="petro-meta" lang="en"><?= e($lesson['english']) ?></span>
                </span>
              </a>
            <?php endforeach ?>
          </div>
        </section>
      <?php endif ?>
      <section class="petro-section" aria-labelledby="content-title">
        <div class="petro-content-heading">
          <h2 id="content-title">Conteúdo do Curso</h2>
          <label class="petro-search" data-search-control hidden><?= icon('search') ?><input id="lesson-search" type="search" aria-label="Buscar aula ou termo técnico" placeholder="Buscar aula ou termo técnico…"></label>
        </div>
        <div class="petro-filters" role="group" aria-label="Filtrar por módulo" data-filters hidden>
          <button type="button" data-filter="" aria-pressed="true">Todos os Módulos</button>
          <?php foreach (array_keys($track['modules']) as $index => $module): ?>
            <button type="button" data-filter="<?= $index ?>" aria-pressed="false"><?= e($module) ?></button>
          <?php endforeach ?>
        </div>
        <p class="petro-empty" role="status" data-empty hidden>Nenhuma aula encontrada com esses filtros.</p>
        <div class="petro-module-list">
          <?php $index = 0; foreach ($track['modules'] as $module => $moduleIds):
              $moduleDone = count(array_intersect($moduleIds, $completed)); ?>
            <details class="petro-module" data-module="<?= $index ?>"<?= $index === 0 ? ' open' : '' ?>>
              <summary class="petro-module-toggle">
                <span class="petro-chevron"><?= icon('chevron-right') ?></span>
                <span class="petro-module-title">Módulo <?= $index + 1 ?>: <?= e($module) ?></span>
                <span class="petro-count"><?= $moduleDone ?>/<?= count($moduleIds) ?> concluídas</span>
                <?php if ($moduleIds !== [] && $moduleDone === count($moduleIds)): ?><span class="petro-badge petro-badge--done">Concluído</span><?php endif ?>
              </summary>
              <ul>
                <?php foreach ($moduleIds as $id):
                    $lesson = $lessons[$id];
                    $isDone = in_array($id, $completed, true);
                    $available = lessonAvailable($lesson); ?>
                  <li data-lesson="<?= e($lesson['title'] . ' ' . $lesson['english']) ?>">
                    <a class="petro-lesson-row" href="<?= e(lessonUrl($id, $trackId)) ?>">
                      <span class="petro-lesson-status<?= $isDone ? ' petro-lesson-status--done' : '' ?>">
                        <?= icon($isDone ? 'check' : 'circle', $isDone ? 12 : 17) ?><span class="visually-hidden"><?= $isDone ? 'Concluída' : 'Pendente' ?></span>
                      </span>
                      <span class="petro-lesson-title"><strong><?= e($lesson['title']) ?></strong><span lang="en"><?= e($lesson['english']) ?></span></span>
                      <?php if (!$available): ?><span class="petro-badge petro-badge--preview">Em preparação</span><?php endif ?>
                      <span class="petro-count"><?= e($lesson['duration']) ?></span>
                      <?= icon('chevron-right', 15) ?>
                    </a>
                  </li>
                <?php endforeach ?>
              </ul>
            </details>
          <?php $index++; endforeach ?>
        </div>
      </section>
    </main>
  </div>
  <dialog id="menu" class="petro-dialog petro-drawer" aria-label="Menu do aluno">
    <form class="petro-drawer-close" method="dialog"><button type="submit" class="petro-icon" aria-label="Fechar menu"><?= icon('x', 19) ?></button></form>
    <?php $menuId = 'mobile'; require $app . '/templates/dashboard-menu.php' ?>
  </dialog>
  <dialog id="glossary" class="petro-dialog petro-utility" aria-labelledby="glossary-title">
    <div class="petro-dialog-content">
      <div class="petro-dialog-heading"><h2 id="glossary-title">Glossário Técnico</h2><form method="dialog"><button type="submit" class="petro-icon" aria-label="Fechar"><?= icon('x', 19) ?></button></form></div>
      <label class="petro-search"><?= icon('search') ?><input id="glossary-search" type="search" aria-label="Buscar no glossário" placeholder="Buscar no glossário…"></label>
      <dl class="petro-terms">
        <?php foreach ($catalog['terms'] as $term => $meaning): ?><div data-term><dt lang="en"><?= e($term) ?></dt><dd><?= e($meaning) ?></dd></div><?php endforeach ?>
      </dl>
      <p data-term-empty role="status" hidden>Nenhum termo encontrado.</p>
    </div>
  </dialog>
  <dialog id="progress" class="petro-dialog petro-utility" aria-labelledby="progress-title">
    <div class="petro-dialog-content">
      <div class="petro-dialog-heading"><h2 id="progress-title">Meu Progresso</h2><form method="dialog"><button type="submit" class="petro-icon" aria-label="Fechar"><?= icon('x', 19) ?></button></form></div>
      <?php if ($releasedCount > 0): ?>
        <p><?= $done ?> de <?= $releasedCount ?> aulas disponíveis concluídas em <?= e($track['focus']) ?>.</p>
      <?php else: ?>
        <p>As aulas desta trilha ainda estão em preparação.</p>
      <?php endif ?>
      <progress class="petro-progress" value="<?= $percent ?>" max="100" aria-label="Progresso da trilha"></progress>
    </div>
  </dialog>
  <dialog id="help" class="petro-dialog petro-utility" aria-labelledby="help-title">
    <div class="petro-dialog-content">
      <div class="petro-dialog-heading"><h2 id="help-title">Central de Ajuda</h2><form method="dialog"><button type="submit" class="petro-icon" aria-label="Fechar"><?= icon('x', 19) ?></button></form></div>
      <p>Escolha uma trilha e abra uma aula. Use o botão de conclusão para salvar seu progresso na conta e continuar em outro dispositivo.</p>
    </div>
  </dialog>
</div>
<?php require $app . '/templates/end.php' ?>
