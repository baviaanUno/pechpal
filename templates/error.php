<?php
// Nette foutpagina, getoond door de exception handler in bootstrap.php
/** @var string|null $details  enkel ingevuld als "debug" => true in config.php */
?>
<!doctype html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Er ging iets mis · PechPal</title>
    <link rel="stylesheet" href="<?= escape_html(url("/assets/css/app.css")) ?>">
</head>
<body class="bg-surface">
<div class="screen">
    <main class="content content-login">
        <h1>Er ging iets mis</h1>
        <p class="muted">Probeer het later opnieuw. Blijft het misgaan, contacteer dan PechPal.</p>
        <?php if ($details !== null): ?>
            <div class="alert alert-danger small"><?= escape_html($details) ?></div>
        <?php endif; ?>
        <a class="btn btn-primary" href="<?= escape_html(url("/index.php")) ?>">Terug naar de startpagina</a>
    </main>
</div>
</body>
</html>
