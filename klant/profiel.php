<?php
// K11 · Profiel klant
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Account;
use PechPal\Auth;

Auth::requireRole("klant");

$customer = Auth::customer();
if ($customer === null) {
    throw new \Exception("Je klantprofiel kon niet worden gevonden.");
}

$account = Account::findById($customer->getAccountId());
if ($account === null) {
    throw new \Exception("Je account kon niet worden gevonden.");
}

$initials = mb_strtoupper(
    mb_substr($customer->getFirstname(), 0, 1) . mb_substr($customer->getLastname(), 0, 1)
);

$title = "Profiel";
$active = "Profiel";
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <h1>Profiel</h1>
</header>
<main class="content">
    <section class="profile-intro" aria-label="Klantprofiel">
        <span class="profile-avatar" aria-hidden="true"><?= e($initials) ?></span>
        <div>
            <h2><?= e($customer->getFullName()) ?></h2>
            <p class="small muted">Klant sinds <?= e(fmt_date($account->getCreatedAt())) ?></p>
        </div>
    </section>

    <section class="card profile-data" aria-labelledby="personal-data-title">
        <h2 id="personal-data-title">Persoonlijke gegevens</h2>
        <dl class="profile-details">
            <div>
                <dt>Voornaam</dt>
                <dd><?= e($customer->getFirstname()) ?></dd>
            </div>
            <div>
                <dt>Achternaam</dt>
                <dd><?= e($customer->getLastname()) ?></dd>
            </div>
            <div>
                <dt>E-mail</dt>
                <dd><?= e($account->getEmail()) ?></dd>
            </div>
        </dl>
    </section>

    <a class="btn btn-danger profile-logout" href="<?= e(url("/logout.php")) ?>">Uitloggen</a>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
