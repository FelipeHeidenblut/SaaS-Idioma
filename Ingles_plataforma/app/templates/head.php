<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?></title>
  <?php if (isset($description)): ?><meta name="description" content="<?= e($description) ?>"><?php endif ?>
  <?php if (!empty($privatePage)): ?><meta name="robots" content="noindex, nofollow"><?php endif ?>
  <link rel="stylesheet" href="/assets/css/landing.css">
  <?php if (!empty($salesStyles)): ?><link rel="stylesheet" href="/assets/css/sales.css"><?php endif ?>
  <?php if (!empty($studentStyles)): ?><link rel="stylesheet" href="/assets/css/dashboard.css"><?php endif ?>
  <?php if (isset($script)): ?><script src="/assets/js/<?= e($script) ?>.js" defer></script><?php endif ?>
</head>
<body>
