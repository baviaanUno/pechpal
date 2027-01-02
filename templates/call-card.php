<?php
/**
 * Oproepkaart (Figma K09). Zet vóór het includen:
 * @var \PechPal\Call $call  de oproep
 */
?>
<article class="card stack-sm">
    <div class="between">
        <span class="plate"><?= e($call->getLicensePlate()) ?></span>
        <!-- badge-open, badge-aangenomen ... staan in app.css; de status is altijd een waarde uit Call::STATUSES -->
        <span class="badge badge-<?= e($call->getStatus()) ?>"><?= e($call->getStatusLabel()) ?></span>
    </div>

    <div>
        <h3><?= e($call->getVehicleName()) ?></h3>
        <p class="small muted"><?= e(fmt_datetime($call->getTimeRequested())) ?></p>
    </div>

    <p class="small"><?= e($call->getDescription()) ?></p>

    <hr class="divider">

    <div class="between small">
        <span class="muted">Locatie</span>
        <strong><?= e($call->getAddress() ?? "GPS-locatie") ?></strong>
    </div>
    <div class="between small">
        <span class="muted">Pechverhelper</span>
        <strong><?= e($call->getMechanicName() ?? "Nog niet toegewezen") ?></strong>
    </div>
    <?php if ($call->isExtra()): ?>
        <div class="between small">
            <span class="muted">Extra oproep</span>
            <strong>+<?= e(euro($call->getCustomerPrice())) ?> excl. btw</strong>
        </div>
    <?php endif; ?>

    <a class="btn btn-secondary" href="<?= e(url("/klant/oproep.php?id=" . (string)$call->getId())) ?>">
        <?= e($call->isOpen() ? "Live volgen" : "Details bekijken") ?>
    </a>
</article>
