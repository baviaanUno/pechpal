<?php

use PechPal\Auth;

// Iconen: lucide.dev (zelfde set als in Figma)
$icons = [
    'home' => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/>',
    'list' => '<path d="M8 6h13"/><path d="M8 12h13"/><path d="M8 18h13"/><path d="M3 6h.01"/><path d="M3 12h.01"/><path d="M3 18h.01"/>',
    'car' => '<path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/>',
    'user' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
    'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    'wrench' => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
    'chart' => '<path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/>',
    'file' => '<path d="M14.5 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7.5L14.5 2z"/><path d="M14 2v6h6"/>',
];

$tabs = match (Auth::role() ?? '') {
    'klant' => [
        ['Home', 'home', '/customer/home.php'],
        ['Oproepen', 'list', '/customer/calls.php'],
        ['Voertuigen', 'car', '/customer/vehicles.php'],
        ['Profiel', 'user', '/customer/profile.php'],
    ],
    'pechverhelper' => [
        ['Oproepen', 'list', '/mechanic/open-calls.php'],
        ['Mijn dossier', 'wrench', '/mechanic/active-calls.php'],
        ['Profiel', 'user', '/mechanic/profile.php'],
    ],
    'medewerker', 'admin' => [
        ['Dashboard', 'chart', '/admin/dashboard.php'],
        ['Facturen', 'file', '/admin/facturen.php'],
        ['Gebruikers', 'users', '/admin/gebruikers.php'],
        ['Profiel', 'user', '/admin/profiel.php'],
    ],
    default => [],
};
?>
<nav class="tabbar">
    <?php foreach ($tabs as [$label, $icon, $href]): ?>
        <a href="<?= escape_html(url($href)) ?>" class="<?= ($active ?? '') === $label ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round"><?= $icons[$icon] ?></svg>
            <span><?= escape_html($label) ?></span>
        </a>
    <?php endforeach; ?>
</nav>
