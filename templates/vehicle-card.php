<?php
/**
 * Voertuigkaart (Figma K03 en K10). Zet vóór het includen:
 * @var \PechPal\Vehicle $vehicle   het voertuig
 * @var int              $maxCalls  max. oproepen per jaar (uit Tariff)
 * @var array|null       $price     Subscription::calculatePrice() voor dit voertuig, of null
 */
$used = $vehicle->getCallsUsed();
$percent = min(100, (int)round($used / max(1, $maxCalls) * 100));
?>
<article class="card stack-sm">
    <div class="between">
        <span class="plate"><?= e($vehicle->getLicensePlate()) ?></span>
        <?php if ($vehicle->hasActiveSubscription()): ?>
            <span class="badge badge-afgesloten">Actief</span>
        <?php elseif ($vehicle->getLastEndDate() !== null): ?>
            <span class="badge badge-danger">Verlopen</span>
        <?php else: ?>
            <span class="badge badge-geannuleerd">Geen lidmaatschap</span>
        <?php endif; ?>
    </div>

    <div>
        <h3><?= e($vehicle->getBrand() . " " . $vehicle->getModel()) ?></h3>
        <p class="small muted"><?= e($vehicle->getTypeLabel() . " · " . $vehicle->getFuelLabel()) ?></p>
    </div>

    <hr class="divider">

    <?php if ($vehicle->hasActiveSubscription()): ?>
        <div class="between small">
            <span class="muted">Lidmaatschap tot</span>
            <strong><?= e(fmt_date($vehicle->getEndDate())) ?></strong>
        </div>
        <div class="between small">
            <span class="muted">Oproepen dit jaar</span>
            <strong><?= e($used . " / " . $maxCalls) ?></strong>
        </div>
        <div class="progress" role="progressbar" aria-valuenow="<?= e($used) ?>" aria-valuemin="0" aria-valuemax="<?= e($maxCalls) ?>">
            <span style="width: <?= e($percent) ?>%" class="<?= $used >= $maxCalls ? "full" : "" ?>"></span>
        </div>
    <?php else: ?>
        <?php if ($vehicle->getLastEndDate() !== null): ?>
            <div class="between small">
                <span class="muted">Lidmaatschap verlopen op</span>
                <strong class="text-danger"><?= e(fmt_date($vehicle->getLastEndDate())) ?></strong>
            </div>
        <?php endif; ?>
        <?php if ($price !== null): ?>
            <div class="between small">
                <span class="muted">Nieuw lidmaatschap</span>
                <strong>
                    <?= e(euro($price["excl"])) ?> excl. btw
                    <?php if ($price["discount_pct"] > 0): ?>(−<?= e((float)$price["discount_pct"]) ?> %)<?php endif; ?>
                </strong>
            </div>
        <?php endif; ?>
        <!-- de knop "Lidmaatschap kopen" komt in het issue Lidmaatschap kopen (K05) -->
    <?php endif; ?>
</article>
