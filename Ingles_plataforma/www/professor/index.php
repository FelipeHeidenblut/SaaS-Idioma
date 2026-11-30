<?php
declare(strict_types=1);

$app = dirname(__DIR__, 2) . '/app';
require $app . '/bootstrap.php';
require $app . '/course-lessons.php';
$teacher = requireTeacher();
$token = csrf();
$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) {
    header('Allow: GET, HEAD, POST');
    http_response_code(405);
    exit;
}
if ($method === 'POST' && !validCsrf()) {
    http_response_code(403);
    exit('Recarregue a página e tente novamente.');
}
$feedback = $_SESSION['teacher_feedback'] ?? '';
unset($_SESSION['teacher_feedback']);
session_write_close();

$catalog = require $app . '/catalog.php';
$placements = [];
$legacyLocations = [];
foreach ($catalog['tracks'] as $trackId => $track) {
    foreach ($track['modules'] as $module => $ids) {
        $key = $trackId . '/' . $module;
        $placements[$key] = ['track' => $trackId, 'module' => $module, 'label' => $track['level'] . ' · ' . $module];
        foreach ($ids as $lessonId) {
            $legacyLocations[$lessonId][] = $placements[$key]['label'];
        }
    }
}

try {
    $saved = savedLessons();
} catch (Throwable $error) {
    failUnavailable($error);
}
$lessons = array_replace($catalog['lessons'], $saved);
$id = $_GET['editar'] ?? null;
$creating = ($_GET['nova'] ?? null) === '1' && $id === null;
$invalid = $id !== null && (!is_string($id) || !isset($lessons[$id]));
$editing = !$invalid && ($creating || $id !== null);
if ($invalid) {
    http_response_code(404);
} elseif ($method === 'POST' && !$editing) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}
$legacy = $editing && is_string($id) && isset($catalog['lessons'][$id]);
$fields = [
    'title' => ['Título da aula', 150],
    'english' => ['Título em inglês', 150],
    'duration' => ['Duração (MM:SS)', 5],
    'youtube_id' => ['Link ou ID do YouTube', 500],
    'description' => ['Conteúdo ou transcrição da aula', 12000],
    'example' => ['Exemplo em inglês', 1500],
    'translation' => ['Tradução do exemplo', 1500],
    'practice' => ['Orientação de exercício', 4000],
];
$form = array_fill_keys(array_keys($fields), '');
if ($editing && !$creating) {
    $form = array_replace($form, array_intersect_key($lessons[$id], $fields));
}
$savedLesson = is_string($id) ? ($saved[$id] ?? null) : null;
$placement = $savedLesson ? $savedLesson['track_id'] . '/' . $savedLesson['module_name'] : '';
$revision = (int) ($savedLesson['revision'] ?? 0);
$wasPublished = $editing && !$creating && ($savedLesson['published'] ?? lessonAvailable($lessons[$id]));
$errors = [];
$action = $creating ? '/professor/?nova=1' : '/professor/?' . http_build_query(['editar' => $id]);
if ($method === 'POST' && $editing) {
    foreach ($fields as $field => [$label, $max]) {
        $form[$field] = input($field);
        if (!mb_check_encoding($form[$field], 'UTF-8') || mb_strlen($form[$field]) > $max) {
            $errors[] = 'Revise o campo ' . mb_strtolower($label) . '.';
        }
    }
    $intent = input('intent');
    $publishing = $intent === 'publish';
    $placement = input('placement');
    $videoId = $form['youtube_id'] === '' ? '' : youtubeIdFromInput($form['youtube_id']);
    if (!$legacy && !isset($placements[$placement])) $errors[] = 'Escolha a trilha e o módulo.';
    if ($form['title'] === '' || $form['english'] === '') $errors[] = 'Preencha os títulos em português e inglês.';
    if (preg_match('/\A\d{2}:[0-5]\d\z/', $form['duration']) !== 1) $errors[] = 'Informe a duração em minutos e segundos, como 08:30.';
    if ($videoId === null) $errors[] = 'Informe um link válido ou o ID de um vídeo do YouTube.';
    if ($form['translation'] !== '' && $form['example'] === '') $errors[] = 'Preencha o exemplo em inglês para adicionar uma tradução.';
    if ($publishing && $form['description'] === '' && $videoId === '') $errors[] = 'Adicione um vídeo ou conteúdo escrito para publicar a aula.';
    if (!in_array($intent, ['draft', 'publish'], true)) $errors[] = 'Escolha como salvar a aula.';
    if ($errors) {
        http_response_code(422);
    } elseif (input('revision') !== (string) $revision) {
        http_response_code(409);
        $errors[] = 'A aula foi editada em outra sessão. Abra a versão atual antes de salvar.';
    } else {
        $trackId = $legacy ? '' : $placements[$placement]['track'];
        $module = $legacy ? '' : $placements[$placement]['module'];
        $lessonId = $creating ? 'aula-' . bin2hex(random_bytes(12)) : $id;
        $databaseFields = array_replace($form, ['youtube_id' => $videoId]);
        $values = [$trackId, $module, ...array_values($databaseFields), (int) $publishing];
        try {
            if ($revision === 0) {
                $query = db()->prepare('INSERT INTO course_lessons
                    (track_id, module_name, title, english, duration, youtube_id, description, example, translation, practice, published, lesson_id)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $query->execute([...$values, $lessonId]);
            } else {
                $query = db()->prepare('UPDATE course_lessons
                    SET track_id = ?, module_name = ?, title = ?, english = ?, duration = ?, youtube_id = ?,
                        description = ?, example = ?, translation = ?, practice = ?, published = ?, revision = revision + 1
                    WHERE lesson_id = ? AND revision = ?');
                $query->execute([...$values, $lessonId, $revision]);
            }
            if ($query->rowCount() !== 1) {
                http_response_code(409);
                $errors[] = 'A aula foi alterada em outra sessão. Abra a versão atual antes de salvar.';
            } else {
                startSession();
                $_SESSION['teacher_feedback'] = $publishing ? 'Aula publicada.' : 'Rascunho salvo.';
                redirect('/professor/');
            }
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? null) !== 1062) failUnavailable($error);
            http_response_code(409);
            $errors[] = 'A aula foi alterada em outra sessão. Abra a versão atual antes de salvar.';
        }
    }
}

$title = 'Painel do professor | PetroEnglish';
$privatePage = $studentStyles = true;
require $app . '/templates/head.php';
?>
<div class="petro-shell teacher-shell">
  <header class="petro-header teacher-header">
    <a class="teacher-brand" href="/professor/">PetroEnglish <span>Professor</span></a>
    <div class="petro-actions">
      <a href="/dashboard/">Ver área do aluno</a>
      <form action="/logout.php" method="post">
        <input type="hidden" name="csrf" value="<?= e($token) ?>">
        <button type="submit" class="teacher-secondary">Sair</button>
      </form>
    </div>
  </header>
  <main class="petro-main teacher-main">
    <?php if ($invalid): ?>
      <h1>Aula não encontrada</h1><a href="/professor/">Voltar às aulas</a>
    <?php elseif ($editing): ?>
      <a class="petro-back" href="/professor/">← Todas as aulas</a>
      <h1><?= $creating ? 'Nova aula' : 'Editar aula' ?></h1>
      <?php if ($errors): ?>
        <div class="form-message form-message--error" role="alert">
          <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach ?></ul>
        </div>
      <?php endif ?>
      <form class="teacher-editor" action="<?= e($action) ?>" method="post">
        <input type="hidden" name="csrf" value="<?= e($token) ?>">
        <input type="hidden" name="revision" value="<?= $revision ?>">
        <?php if ($legacy): ?>
          <p class="teacher-full teacher-muted">Esta aula pertence a <?= e(implode('; ', $legacyLocations[$id])) ?>.</p>
        <?php else: ?>
          <div class="form-field teacher-full">
            <label for="placement">Trilha e módulo</label>
            <select id="placement" name="placement" required>
              <option value="">Selecione</option>
              <?php foreach ($placements as $value => $place): ?>
                <option value="<?= e($value) ?>"<?= $placement === $value ? ' selected' : '' ?>><?= e($place['label']) ?></option>
              <?php endforeach ?>
            </select>
          </div>
        <?php endif ?>
        <?php foreach ($fields as $field => [$label, $max]): ?>
          <div class="form-field<?= $max > 500 ? ' teacher-full' : '' ?>">
            <label for="<?= e($field) ?>"><?= e($label) ?></label>
            <?php if ($max > 500): ?>
              <textarea id="<?= e($field) ?>" name="<?= e($field) ?>" maxlength="<?= $max ?>" rows="<?= $field === 'description' ? 6 : 2 ?>"><?= e($form[$field]) ?></textarea>
            <?php else: ?>
              <input id="<?= e($field) ?>" name="<?= e($field) ?>" maxlength="<?= $max ?>" value="<?= e($form[$field]) ?>"
                <?= $max <= 150 ? 'required' : '' ?><?= $field === 'duration' ? ' placeholder="08:30" pattern="[0-9]{2}:[0-5][0-9]"' : '' ?>>
            <?php endif ?>
          </div>
        <?php endforeach ?>
        <?php if (http_response_code() === 409): ?>
          <a class="petro-back teacher-full" href="<?= e($action) ?>">Abrir a versão atual</a>
        <?php else: ?>
          <div class="teacher-footer teacher-full">
            <p class="teacher-muted">Para publicar, adicione um vídeo ou conteúdo escrito.</p>
            <button type="submit" name="intent" value="draft" class="teacher-secondary"><?= $wasPublished ? 'Retirar do ar e salvar rascunho' : 'Salvar rascunho' ?></button>
            <button type="submit" name="intent" value="publish" class="petro-primary"><?= $wasPublished ? 'Salvar e manter publicada' : 'Publicar aula' ?></button>
          </div>
        <?php endif ?>
      </form>
    <?php else: ?>
      <div class="teacher-heading">
        <div><p class="teacher-muted">Painel do professor</p><h1>Aulas do curso</h1></div>
        <a class="petro-primary" href="/professor/?nova=1">Nova aula</a>
      </div>
      <?php if ($feedback !== ''): ?><p class="form-message form-message--success" role="status"><?= e($feedback) ?></p><?php endif ?>
      <ul class="teacher-list" aria-label="Aulas do curso">
        <?php foreach ($lessons as $lessonId => $lesson):
            $published = $lesson['published'] ?? lessonAvailable($lesson);
            $state = $published ? 'Publicada' : (isset($saved[$lessonId]) ? 'Rascunho' : 'Em preparação');
            $key = ($lesson['track_id'] ?? '') . '/' . ($lesson['module_name'] ?? '');
            $location = isset($legacyLocations[$lessonId]) ? implode('; ', $legacyLocations[$lessonId]) : ($placements[$key]['label'] ?? 'Sem módulo'); ?>
          <li>
            <div><strong><?= e($lesson['title']) ?></strong><p class="teacher-muted"><?= e($location) ?></p></div>
            <span class="petro-badge<?= $published ? ' petro-badge--done' : ' petro-badge--preview' ?>"><?= e($state) ?></span>
            <a class="teacher-secondary" href="/professor/?<?= e(http_build_query(['editar' => $lessonId])) ?>" aria-label="<?= e('Editar ' . $lesson['title']) ?>">Editar</a>
          </li>
        <?php endforeach ?>
      </ul>
    <?php endif ?>
  </main>
</div>
<?php require $app . '/templates/end.php' ?>
