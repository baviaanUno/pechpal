<?php
// Profiel van de ingelogde pechverhelper.
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Mechanic;

Auth::requireRole("pechverhelper");

$mechanic = Mechanic::findByAccountId(Auth::accountId());
if ($mechanic === null || $mechanic->getEmail() === null) {
    throw new \Exception("Je pechverhelperprofiel kon niet worden gevonden.");
}

$firstname = $mechanic->getFirstname();
$lastname = $mechanic->getLastname();
$initials = mb_strtoupper(mb_substr($firstname, 0, 1) . mb_substr($lastname, 0, 1));
$picture = $mechanic->getPicture();
$picturePath = $picture !== null
    && preg_match('/\A[A-Za-z0-9][A-Za-z0-9_.-]*\.(?:jpe?g|png|webp)\z/i', $picture) === 1
    ? __DIR__ . "/../uploads/" . $picture
    : null;
$pictureUrl = $picturePath !== null && is_file($picturePath)
    ? url("/uploads/" . rawurlencode($picture))
    : null;
$statusLabels = [
    "beschikbaar" => "Beschikbaar",
    "bezig" => "Bezig",
    "offline" => "Offline",
];
$statusLabel = $statusLabels[$mechanic->getStatus()] ?? $mechanic->getStatus();
$completedCallCount = $mechanic->countCompletedCalls();

$title = "Profiel";
$active = "Profiel";
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <h1>Profiel</h1>
</header>
<main class="content">
    <section class="profile-intro" aria-label="Pechverhelperprofiel">
        <?php if ($pictureUrl !== null): ?>
            <img class="profile-avatar profile-avatar-image" src="<?= escape_html($pictureUrl) ?>"
                 alt="Foto van <?= escape_html($mechanic->getFullName()) ?>">
        <?php else: ?>
            <span class="profile-avatar" aria-hidden="true"><?= escape_html($initials) ?></span>
        <?php endif; ?>
        <div>
            <h2><?= escape_html($mechanic->getFullName()) ?></h2>
            <p class="small muted">Pechverhelper</p>
        </div>
    </section>

    <section class="card profile-data" aria-labelledby="profile-data-title">
        <h2 id="profile-data-title">Mijn gegevens</h2>
        <dl class="profile-details">
            <div>
                <dt>Voornaam</dt>
                <dd><?= escape_html($firstname) ?></dd>
            </div>
            <div>
                <dt>Achternaam</dt>
                <dd><?= escape_html($lastname) ?></dd>
            </div>
            <div>
                <dt>E-mail</dt>
                <dd><?= escape_html($mechanic->getEmail()) ?></dd>
            </div>
            <div>
                <dt>Status</dt>
                <dd><?= escape_html($statusLabel) ?></dd>
            </div>
            <div>
                <dt>Afgesloten oproepen</dt>
                <dd><?= escape_html((string)$completedCallCount) ?></dd>
            </div>
        </dl>
    </section>

    <a class="btn btn-secondary" href="<?= escape_html(url("/logout.php")) ?>">Uitloggen</a>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
