<div class="petro-menu">
  <a href="/" class="petro-brand">
    <span><?= icon('anchor', 20) ?></span>
    <strong>PetroEnglish</strong>
  </a>

  <form class="petro-track-form" action="/dashboard/" method="get" data-track-form>
    <label for="<?= e($menuId) ?>-track">Trilha de estudo</label>
    <select id="<?= e($menuId) ?>-track" name="trilha">
      <?php foreach ($catalog['tracks'] as $key => $option): ?>
        <option value="<?= e($key) ?>"<?= $key === $trackId ? ' selected' : '' ?>><?= e($option['level'] . ' · ' . $option['focus']) ?></option>
      <?php endforeach ?>
    </select>
    <button type="submit">Abrir trilha</button>
  </form>

  <nav class="petro-menu-nav" aria-label="Estudos">
    <a class="petro-nav" href="#conteudo-principal" aria-current="page" data-lessons-link><?= icon('book-open') ?> Minhas Aulas</a>
    <button type="button" class="petro-nav" data-open="glossary"><?= icon('library-big') ?> Glossário Técnico</button>
    <button type="button" class="petro-nav" data-open="progress"><?= icon('trending-up') ?> Meu Progresso</button>
    <button type="button" class="petro-nav" data-open="help"><?= icon('circle-help') ?> Central de Ajuda</button>
  </nav>

  <div class="petro-menu-progress">
    <div><span>Progresso da trilha</span><strong><?= $percent ?>%</strong></div>
    <progress class="petro-progress" value="<?= $percent ?>" max="100" aria-label="Progresso da trilha"></progress>
  </div>
</div>
