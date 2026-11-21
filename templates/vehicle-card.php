<?php
/**
 * Voertuigkaart (Figma K03 en K10).
 * @var array      $v         één rij uit customer_vehicles()
 * @var int        $maxCalls  max. oproepen per jaar (uit tariffs)
 * @var bool       $showEdit  potloodje tonen (op Mijn voertuigen)
 * @var array|null $price     optioneel: membership_price() voor dit voertuig
 */
$hasActive = $v['subscription_id'] !== null;
$used = (int)$v['calls_used'];
?>
<article class="card stack-sm vehicle-card">
    <div class="between">
        <span class="plate"><?= e($v['license_plate']) ?></span>
        <?php if ($hasActive): ?>
            <span class="badge badge-afgesloten">Actief</span>
        <?php elseif ($v['last_end_date']): ?>
            <span class="badge badge-danger">Verlopen</span>
        <?php else: ?>
            <span class="badge badge-geannuleerd">Geen lidmaatschap</span>
        <?php endif; ?>
    </div>

    <div class="between">
        <div>
            <h3><?= e($v['brand'] . ' ' . $v['model']) ?></h3>
            <p class="small muted"><?= e((VEHICLE_TYPES[$v['type']] ?? $v['type']) . ' · ' . (FUELS[$v['fuel']] ?? $v['fuel'])) ?></p>
        </div>
        <?php if (!empty($showEdit)): ?>
            <a class="icon-btn" href="<?= url('/klant/voertuig-bewerken.php?id=' . (int)$v['id']) ?>" aria-label="Voertuig bewerken">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
            </a>
        <?php endif; ?>
    </div>

    <hr class="divider">

    <?php if ($hasActive): ?>
        <div class="between small"><span class="muted">Lidmaatschap tot</span><strong><?= fmt_date($v['end_date']) ?></strong></div>
        <div class="between small"><span class="muted">Oproepen dit jaar</span><strong><?= $used ?> / <?= $maxCalls ?></strong></div>
        <div class="progress" role="progressbar" aria-valuenow="<?= $used ?>" aria-valuemin="0" aria-valuemax="<?= $maxCalls ?>">
            <span style="width: <?= min(100, (int)round($used / max(1, $maxCalls) * 100)) ?>%"
                  class="<?= $used >= $maxCalls ? 'full' : '' ?>"></span>
        </div>
    <?php else: ?>
        <?php if ($v['last_end_date']): ?>
            <div class="between small"><span class="muted">Lidmaatschap verlopen op</span><strong class="text-danger"><?= fmt_date($v['last_end_date']) ?></strong></div>
        <?php endif; ?>
        <?php if (!empty($price)): ?>
            <div class="between small">
                <span class="muted">Nieuw lidmaatschap</span>
                <strong><?= euro($price['excl']) ?> excl. btw<?= $price['discount_pct'] > 0 ? ' (−' . (float)$price['discount_pct'] . ' %)' : '' ?></strong>
            </div>
        <?php endif; ?>
        <a class="btn btn-primary" href="<?= url('/klant/lidmaatschap.php?vehicle=' . (int)$v['id']) ?>">Lidmaatschap kopen</a>
    <?php endif; ?>
</article>
