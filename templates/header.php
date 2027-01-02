<?php

use PechPal\Flash;

// Bovenkant van elke pagina. Zet vóór het includen: $title = "Paginatitel";
// Optioneel: $whiteBackground = true; voor een witte achtergrond (formulieren).
?>
<!doctype html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= escape_html($title ?? "PechPal") ?> · PechPal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="<?= escape_html(url("/assets/css/app.css?v=" . filemtime(__DIR__ . "/../assets/css/app.css"))) ?>">
</head>
<body class="<?= !empty($whiteBackground) ? "bg-surface" : "" ?>">
<div class="screen">
<?php if ($flashMessage = Flash::get()): ?>
    <div class="flash alert alert-<?= escape_html($flashMessage["type"]) ?>" role="status"><?= escape_html($flashMessage["message"]) ?></div>
<?php endif; ?>
