<?php
// A05 · Profiel van de ingelogde admin of medewerker
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Account;
use PechPal\Admin;
use PechPal\Auth;

Auth::requireRole("medewerker", "admin");

// Naam uit employees (Admin), e-mail en rol uit accounts (Account)
$admin = Admin::findByAccountId(Auth::accountId());
$account = Account::findById(Auth::accountId());
if ($admin === null || $account === null) {
    throw new \Exception("Je profiel kon niet worden gevonden.");
}

$firstname = $admin->getFirstname();
$lastname = $admin->getLastname();
$initials = mb_strtoupper(mb_substr($firstname, 0, 1) . mb_substr($lastname, 0, 1));
$roleLabel = $account->getRole() === "admin" ? "Admin" : "Medewerker";

$title = "Profiel";
$active = "Profiel";
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <h1>Profiel</h1>
</header>
<main class="content">
    <section class="profile-intro" aria-label="Profiel">
        <span class="profile-avatar" aria-hidden="true"><?= escape_html($initials) ?></span>
        <div>
            <h2><?= escape_html($admin->getFullName()) ?></h2>
            <p class="small muted"><?= escape_html($roleLabel) ?></p>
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
                <dd><?= escape_html($account->getEmail()) ?></dd>
            </div>
            <div>
                <dt>Rol</dt>
                <dd><?= escape_html($roleLabel) ?></dd>
            </div>
        </dl>
    </section>

    <a class="btn btn-secondary" href="<?= escape_html(url("/logout.php")) ?>">Uitloggen</a>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
