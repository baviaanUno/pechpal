<?php
/**
 * Inhoud van de pagina "Niet gevonden" (404). Wordt getoond door not_found() in functions.php.
 * @var string $message   uitleg voor de gebruiker
 * @var string $backPath  waar de terugknop naartoe gaat, bv. "/customer/vehicles.php"
 */
?>
<header class="header">
    <a class="back" href="<?= escape_html(url($backPath)) ?>" aria-label="Terug">‹</a>
    <h1>Niet gevonden</h1>
</header>
<main class="content">
    <p class="muted"><?= escape_html($message) ?></p>
</main>
