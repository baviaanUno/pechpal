<?php
/**
 * Voertuigkaart (Figma K03 en K10). Zet vóór het includen:
 * @var \PechPal\Vehicle $vehicle   het voertuig
 * @var int              $maxCalls  max. oproepen per jaar (uit Tariff)
 * @var array|null       $price     Subscription::calculatePrice() voor dit voertuig, of null
 * @var bool             $showEdit  true = potloodje om te bewerken (Mijn voertuigen)
 */
$callsUsed = $vehicle->getCallsUsed();
$callsUsedPercent = min(100, (int)round($callsUsed / max(1, $maxCalls) * 100));
?>
<article class="card stack-sm">
    <div class="between">
        <span class="plate"><?= escape_html($vehicle->getLicensePlate()) ?></span>
        <?php if ($vehicle->hasActiveSubscription()): ?>
            <span class="badge badge-afgesloten">Actief</span>
        <?php elseif ($vehicle->getLastEndDate() !== null): ?>
            <span class="badge badge-danger">Verlopen</span>
        <?php else: ?>
            <span class="badge badge-geannuleerd">Geen lidmaatschap</span>
        <?php endif; ?>
    </div>

    <div class="between">
        <div>
            <h3><?= escape_html($vehicle->getBrand() . " " . $vehicle->getModel()) ?></h3>
            <p class="small muted"><?= escape_html($vehicle->getTypeLabel() . " · " . $vehicle->getFuelLabel()) ?></p>
        </div>
        <?php if (!empty($showEdit)): ?>
            <a class="icon-btn" href="<?= escape_html(url("/customer/edit-vehicle.php?id=" . $vehicle->getId())) ?>" aria-label="Voertuig bewerken">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
            </a>
        <?php endif; ?>
    </div>

    <hr class="divider">

    <?php if ($vehicle->hasActiveSubscription()): ?>
        <div class="between small">
            <span class="muted">Lidmaatschap tot</span>
            <strong><?= escape_html(format_date($vehicle->getEndDate())) ?></strong>
        </div>
        <div class="between small">
            <span class="muted">Oproepen dit jaar</span>
            <strong><?= escape_html($callsUsed . " / " . $maxCalls) ?></strong>
        </div>
        <div class="progress" role="progressbar" aria-valuenow="<?= escape_html($callsUsed) ?>" aria-valuemin="0" aria-valuemax="<?= escape_html($maxCalls) ?>">
            <span style="width: <?= escape_html($callsUsedPercent) ?>%" class="<?= $callsUsed >= $maxCalls ? "full" : "" ?>"></span>
        </div>
    <?php else: ?>
        <?php if ($vehicle->getLastEndDate() !== null): ?>
            <div class="between small">
                <span class="muted">Lidmaatschap verlopen op</span>
                <strong class="text-danger"><?= escape_html(format_date($vehicle->getLastEndDate())) ?></strong>
            </div>
        <?php endif; ?>
        <?php if ($price !== null): ?>
            <div class="between small">
                <span class="muted">Nieuw lidmaatschap</span>
                <strong>
                    <?= escape_html(euro($price["excl"])) ?> excl. btw
                    <?php if ($price["discount_pct"] > 0): ?>(−<?= escape_html((float)$price["discount_pct"]) ?> %)<?php endif; ?>
                </strong>
            </div>
        <?php endif; ?>
        <a class="btn btn-primary" href="<?= escape_html(url("/customer/membership.php?vehicle=" . $vehicle->getId())) ?>">
            <?= $vehicle->getLastEndDate() !== null ? "Lidmaatschap verlengen" : "Lidmaatschap kopen" ?>
        </a>
    <?php endif; ?>
</article>
