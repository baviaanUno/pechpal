<?php
// Profiel van de ingelogde pechverhelper.
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Pechverhelper;

Auth::requireRole("pechverhelper");

$pechverhelper = Pechverhelper::findByAccountId(Auth::accountId());
if ($pechverhelper === null || $pechverhelper->getEmail() === null) {
    throw new \Exception("Je pechverhelperprofiel kon niet worden gevonden.");
}

$firstname = $pechverhelper->getFirstname();
$lastname = $pechverhelper->getLastname();
$initials = mb_strtoupper(mb_substr($firstname, 0, 1) . mb_substr($lastname, 0, 1));
$picture = $pechverhelper->getPicture();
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
$statusLabel = $statusLabels[$pechverhelper->getStatus()] ?? $pechverhelper->getStatus();
$completedCallCount = $pechverhelper->completedCallsCount();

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
            <img class="profile-avatar profile-avatar-image" src="<?= e($pictureUrl) ?>"
                 alt="Foto van <?= e($pechverhelper->getFullName()) ?>">
        <?php else: ?>
            <span class="profile-avatar" aria-hidden="true"><?= e($initials) ?></span>
        <?php endif; ?>
        <div>
            <h2><?= e($pechverhelper->getFullName()) ?></h2>
            <p class="small muted">Pechverhelper</p>
        </div>
    </section>

    <section class="card profile-data" aria-labelledby="profile-data-title">
        <h2 id="profile-data-title">Mijn gegevens</h2>
        <dl class="profile-details">
            <div>
                <dt>Voornaam</dt>
                <dd><?= e($firstname) ?></dd>
            </div>
            <div>
                <dt>Achternaam</dt>
                <dd><?= e($lastname) ?></dd>
            </div>
            <div>
                <dt>E-mail</dt>
                <dd><?= e($pechverhelper->getEmail()) ?></dd>
            </div>
            <div>
                <dt>Status</dt>
                <dd><?= e($statusLabel) ?></dd>
            </div>
            <div>
                <dt>Afgesloten oproepen</dt>
                <dd><?= e((string)$completedCallCount) ?></dd>
            </div>
        </dl>
    </section>

    <a class="btn btn-secondary" href="<?= e(url("/logout.php")) ?>">Uitloggen</a>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
