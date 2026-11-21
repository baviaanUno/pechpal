<?php
// P01 · Actieve oproepen (pechverhelper)
require __DIR__ . '/../../src/bootstrap.php';
require_role('pechverhelper');

$title = 'Oproepen';
$active = 'Oproepen';
require __DIR__ . '/../../templates/header.php';
?>
<header class="header">
    <h1>Oproepen</h1>
    <a class="small" href="<?= url('/logout.php') ?>">Uitloggen</a>
</header>
<main class="content">
    <!-- TODO: beschikbaarheid (beschikbaar / bezig / offline) -> api/mechanic_status.php -->
    <div class="section-title">
        <h2>Open oproepen</h2>
        <span class="small live">● Live</span>
    </div>
    <div id="calls" class="stack"><p class="muted">Laden…</p></div>
</main>
<script>
    // Ververst de lijst elke 5 seconden (AJAX). Endpoint: public/api/open_calls.php
    const list = document.querySelector('#calls');
    async function refresh() {
        try {
            const res = await fetch('../api/open_calls.php');
            const calls = await res.json();
            list.innerHTML = calls.length ? '' : '<p class="muted">Geen open oproepen.</p>';
            for (const c of calls) {
                const el = document.createElement('article');
                el.className = 'card stack-sm';
                el.innerHTML = `
                  <div class="between"><h3>#${c.id}</h3><span class="badge badge-open">Open</span></div>
                  <p class="small"></p>
                  <span class="plate"></span>
                  <p class="small muted"></p>`;
                el.querySelector('p.small').textContent = c.address ?? `${c.latitude}, ${c.longitude}`;
                el.querySelector('.plate').textContent = c.license_plate;
                el.querySelector('p.muted').textContent = c.description;
                list.append(el);
            }
        } finally {
            setTimeout(refresh, 5000);
        }
    }
    refresh();
</script>
<?php require __DIR__ . '/../../templates/footer.php'; ?>
