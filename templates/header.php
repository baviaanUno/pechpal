<?php
/** @var string $title  paginatitel */
/** @var bool   $plain  true = zonder kleurachtergrond (login, formulieren) */
?>
<!doctype html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= e($title ?? 'PechPal') ?> · PechPal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="<?= url('/assets/css/app.css') ?>">
    <meta name="csrf" content="<?= csrf_token() ?>">
</head>
<body class="<?= !empty($plain) ? 'bg-surface' : '' ?>">
<div class="screen">
<?php if ($flashMessage = flash()): ?>
    <div class="flash alert alert-<?= e($flashMessage['type']) ?>" role="status"><?= e($flashMessage['message']) ?></div>
<?php endif; ?>
