<?php
declare(strict_types=1);

$app = dirname(__DIR__, 2) . '/app';
require $app . '/bootstrap.php';
require $app . '/icons.php';
require $app . '/course-lessons.php';
$student = requireStudent();
$token = csrf();
$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'POST' && !validCsrf()) {
    http_response_code(403);
    exit('Recarregue a página e tente novamente.');
}
session_write_close();
if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) {
    header('Allow: GET, HEAD, POST');
    http_response_code(405);
    exit;
}
$catalog = studentCatalog();
$id = $_GET['id'] ?? '';
$trackId = $_GET['trilha'] ?? 'intermediario';
if (!is_string($trackId) || !isset($catalog['tracks'][$trackId])) {
    $trackId = 'intermediario';
}
$lesson = is_string($id) ? ($catalog['lessons'][$id] ?? null) : null;
$backUrl = trackUrl($trackId);
$privatePage = $studentStyles = true;

if ($lesson === null) {
    http_response_code(404);
    $title = 'Aula não encontrada | PetroEnglish';
    require $app . '/templates/head.php';
    ?>
    <main class="petro-shell"><div class="petro-lesson-page"><h1>Aula não encontrada</h1><a class="petro-back" href="<?= e($backUrl) ?>">Voltar para Minhas Aulas</a></div></main>
    <?php
    require $app . '/templates/end.php';
    exit;
}

$youtubeId = lessonVideoId($lesson);
$hasVideo = $youtubeId !== null;
$available = lessonAvailable($lesson);
$completed = false;
if ($available) {
    try {
        $connection = db();
        if ($method === 'POST') {
            $state = input('completed');
            if ($state === '1') {
                $query = $connection->prepare(
                    'INSERT INTO lesson_progress (student_id, lesson_id) VALUES (?, ?)
                     ON DUPLICATE KEY UPDATE completed_at = completed_at'
                );
            } elseif ($state === '0') {
                $query = $connection->prepare('DELETE FROM lesson_progress WHERE student_id = ? AND lesson_id = ?');
            } else {
                http_response_code(422);
                exit('O status informado é inválido.');
            }
            $query->execute([$student['id'], $id]);
            redirect(lessonUrl($id, $trackId));
        }
        $query = $connection->prepare('SELECT 1 FROM lesson_progress WHERE student_id = ? AND lesson_id = ?');
        $query->execute([$student['id'], $id]);
        $completed = (bool) $query->fetchColumn();
    } catch (Throwable $error) {
        failUnavailable($error);
    }
} elseif ($method === 'POST') {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}

$title = $lesson['title'] . ' | PetroEnglish';
require $app . '/templates/head.php';
?>
<div class="petro-shell">
  <main class="petro-lesson-page">
    <a class="petro-back" href="<?= e($backUrl) ?>"><?= icon('arrow-left', 16) ?> Minhas Aulas</a>
    <article class="petro-lesson-article">
      <div class="petro-heading">
        <span class="petro-heading-icon"><?= icon('book-open', 24) ?></span>
        <div><h1><?= e($lesson['title']) ?></h1><p><span lang="en"><?= e($lesson['english']) ?></span> · <?= e($lesson['duration']) ?></p></div>
      </div>
      <?php if ($hasVideo): ?>
        <iframe class="petro-video" title="<?= e('Vídeo: ' . $lesson['title']) ?>" loading="lazy" src="https://www.youtube-nocookie.com/embed/<?= e($youtubeId) ?>" allow="encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe>
      <?php endif ?>
      <?php if ($available && array_filter(array_intersect_key($lesson, array_flip(['description', 'example', 'translation', 'practice'])))): ?>
        <div class="petro-lesson-text">
          <?php if (($lesson['description'] ?? '') !== ''): ?><p><?= nl2br(e($lesson['description'])) ?></p><?php endif ?>
          <?php if (($lesson['example'] ?? '') !== ''): ?>
            <div class="petro-lesson-example">
              <blockquote lang="en">“<?= nl2br(e($lesson['example'])) ?>”</blockquote>
              <?php if (($lesson['translation'] ?? '') !== ''): ?>
                <details><summary>Ver tradução</summary><p>“<?= nl2br(e($lesson['translation'])) ?>”</p></details>
              <?php endif ?>
            </div>
          <?php endif ?>
          <?php if (($lesson['practice'] ?? '') !== ''): ?><div><h2>Pratique</h2><p><?= nl2br(e($lesson['practice'])) ?></p></div><?php endif ?>
        </div>
      <?php elseif (!$available): ?>
        <p class="petro-lesson-text">Esta aula está em preparação. Volte ao catálogo para acessar as aulas já disponíveis.</p>
      <?php endif ?>
      <?php if ($available): ?>
        <form class="petro-completion" method="post" action="<?= e(lessonUrl($id, $trackId)) ?>">
          <input type="hidden" name="csrf" value="<?= e($token) ?>">
          <input type="hidden" name="completed" value="<?= $completed ? '0' : '1' ?>">
          <?php if ($completed): ?><p class="petro-completion-status"><?= icon('check', 15) ?> Aula concluída</p><?php endif ?>
          <button class="petro-primary" type="submit"><?= $completed ? 'Marcar como pendente' : 'Marcar como concluída' ?></button>
        </form>
      <?php endif ?>
    </article>
  </main>
</div>
<?php require $app . '/templates/end.php' ?>
