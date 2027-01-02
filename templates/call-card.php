<?php
/**
 * Oproepkaart (Figma K09). Zet vóór het includen:
 * @var \PechPal\Call $call  de oproep
 */
?>
<article class="card stack-sm">
    <div class="between">
        <span class="plate"><?= escape_html($call->getLicensePlate()) ?></span>
        <!-- badge-open, badge-aangenomen ... staan in app.css; de status is altijd een waarde uit Call::STATUSES -->
        <span class="badge badge-<?= escape_html($call->getStatus()) ?>"><?= escape_html($call->getStatusLabel()) ?></span>
    </div>

    <div>
        <h3><?= escape_html($call->getVehicleName()) ?></h3>
        <p class="small muted"><?= escape_html(format_datetime($call->getTimeRequested())) ?></p>
    </div>

    <p class="small"><?= escape_html($call->getDescription()) ?></p>

    <hr class="divider">

    <div class="between small">
        <span class="muted">Locatie</span>
        <strong><?= escape_html($call->getAddress() ?? "GPS-locatie") ?></strong>
    </div>
    <div class="between small">
        <span class="muted">Pechverhelper</span>
        <strong><?= escape_html($call->getMechanicName() ?? "Nog niet toegewezen") ?></strong>
    </div>
    <?php if ($call->isExtra()): ?>
        <div class="between small">
            <span class="muted">Extra oproep</span>
            <strong>+<?= escape_html(euro($call->getCustomerPrice())) ?> excl. btw</strong>
        </div>
    <?php endif; ?>

    <a class="btn btn-secondary" href="<?= escape_html(url("/customer/call.php?id=" . (string)$call->getId())) ?>">
        <?= escape_html($call->isOpen() ? "Live volgen" : "Details bekijken") ?>
    </a>
</article>
