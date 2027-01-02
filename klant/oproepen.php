<?php
// K09 · Mijn oproepen (klant)
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Call;

Auth::requireRole("klant");

$customer = Auth::customer();
$calls = Call::allForCustomer($customer->getId());

// lopende oproepen bovenaan, daarna de geschiedenis (de volgorde binnen elke groep blijft: nieuwste eerst)
$openCalls = array_filter($calls, fn($call) => $call->isOpen());
$pastCalls = array_filter($calls, fn($call) => !$call->isOpen());

$title = "Mijn oproepen";
$active = "Oproepen";
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <h1>Mijn oproepen</h1>
    <a class="icon-btn icon-btn-primary" href="<?= escape_html(url("/klant/oproep-nieuw.php")) ?>" aria-label="Pech melden">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M5 12h14"/><path d="M12 5v14"/></svg>
    </a>
</header>
<main class="content">
    <?php if (!$calls): ?>
        <div class="card center stack-sm">
            <h3>Nog geen oproepen</h3>
            <p class="small muted">Sta je stil met pech? Meld het hier en we sturen een pechverhelper.</p>
            <a class="btn btn-primary" href="<?= escape_html(url("/klant/oproep-nieuw.php")) ?>">Pech melden</a>
        </div>
    <?php endif; ?>

    <?php if ($openCalls): ?>
        <h2>Lopend</h2>
        <?php foreach ($openCalls as $call):
            include __DIR__ . "/../templates/call-card.php";
        endforeach; ?>
    <?php endif; ?>

    <?php if ($pastCalls): ?>
        <h2>Geschiedenis</h2>
        <?php foreach ($pastCalls as $call):
            include __DIR__ . "/../templates/call-card.php";
        endforeach; ?>
    <?php endif; ?>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
