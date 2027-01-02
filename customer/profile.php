<?php
// K11 · Profiel klant
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Account;
use PechPal\Auth;
use PechPal\Csrf;
use PechPal\Db;
use PechPal\Invoice;

Auth::requireRole("klant");

$customer = Auth::customer();
if ($customer === null) {
    throw new \Exception("Je klantprofiel kon niet worden gevonden.");
}
$customerId = $customer->getId();
if ($customerId === null) {
    throw new \Exception("Je klantprofiel kon niet worden gevonden.");
}

$account = Account::findById($customer->getAccountId());
if ($account === null) {
    throw new \Exception("Je account kon niet worden gevonden.");
}

$vehicles = $customer->getVehicles();
$vehicleCount = count($vehicles);
$activeMembershipCount = count(array_filter(
    $vehicles,
    fn($vehicle) => $vehicle->hasActiveSubscription()
));
$unpaidInvoiceCount = Invoice::countUnpaidForCustomer($customerId);

$profileFirstname = $customer->getFirstname();
$profileLastname = $customer->getLastname();
$profileFullName = $customer->getFullName();
$initials = mb_strtoupper(mb_substr($profileFirstname, 0, 1) . mb_substr($profileLastname, 0, 1));

$errors = [];
$isEditing = false;
$formValues = [
    "firstname" => $customer->getFirstname(),
    "lastname" => $customer->getLastname(),
    "email" => $account->getEmail(),
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    Csrf::check();

    $action = post("action");
    if ($action === "edit") {
        $isEditing = true;
    } elseif ($action === "save") {
        $isEditing = true;
        $formValues = [
            "firstname" => post("firstname"),
            "lastname" => post("lastname"),
            "email" => post("email"),
        ];
    
        validate_field($errors, "firstname", fn() => $customer->setFirstname($formValues["firstname"]));
        validate_field($errors, "lastname", fn() => $customer->setLastname($formValues["lastname"]));
        validate_field($errors, "email", fn() => $account->setEmail($formValues["email"]));

        if (!$errors) {
            $connection = Db::getConnection();
            $connection->beginTransaction();
            try {
                $customer->save();
                $account->save();
                $connection->commit();
                redirect("/customer/profile.php");
            } catch (\Throwable $e) {
                $connection->rollBack();
                throw $e;
            }
        }
    } else {
        throw new \Exception("Ongeldige actie.");
    }
}

$title = "Profiel";
$active = "Profiel";
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <h1>Profiel</h1>
</header>
<main class="content">
    <section class="profile-intro" aria-label="Klantprofiel">
        <span class="profile-avatar" aria-hidden="true"><?= escape_html($initials) ?></span>
        <div>
            <h2><?= escape_html($profileFullName) ?></h2>
            <p class="small muted">Klant sinds <?= escape_html(format_date($account->getCreatedAt())) ?></p>
        </div>
    </section>

    <section class="card profile-data" aria-labelledby="personal-data-title">
        <form method="post" class="stack">
            <?= Csrf::field() ?>
            <div class="section-title">
                <h2 id="personal-data-title">Persoonlijke gegevens</h2>
            </div>
            <?php if ($isEditing): ?>
                <div class="stack-sm">
                    <label class="field">Voornaam
                        <input class="input <?= isset($errors["firstname"]) ? "is-invalid" : "" ?>" name="firstname"
                               value="<?= escape_html($formValues["firstname"]) ?>" maxlength="100" required>
                        <?php if (isset($errors["firstname"])): ?>
                            <span class="field-error"><?= escape_html($errors["firstname"]) ?></span>
                        <?php endif; ?>
                    </label>
                    <label class="field">Achternaam
                        <input class="input <?= isset($errors["lastname"]) ? "is-invalid" : "" ?>" name="lastname"
                               value="<?= escape_html($formValues["lastname"]) ?>" maxlength="100" required>
                        <?php if (isset($errors["lastname"])): ?>
                            <span class="field-error"><?= escape_html($errors["lastname"]) ?></span>
                        <?php endif; ?>
                    </label>
                    <label class="field">E-mail
                        <input class="input <?= isset($errors["email"]) ? "is-invalid" : "" ?>" type="email" name="email"
                               value="<?= escape_html($formValues["email"]) ?>" maxlength="255" required>
                        <?php if (isset($errors["email"])): ?>
                            <span class="field-error"><?= escape_html($errors["email"]) ?></span>
                        <?php endif; ?>
                    </label>
                </div>
                <button class="btn btn-primary" type="submit" name="action" value="save">Opslaan</button>
            <?php else: ?>
                <dl class="profile-details">
                    <div>
                        <dt>Voornaam</dt>
                        <dd><?= escape_html($customer->getFirstname()) ?></dd>
                    </div>
                    <div>
                        <dt>Achternaam</dt>
                        <dd><?= escape_html($customer->getLastname()) ?></dd>
                    </div>
                    <div>
                        <dt>E-mail</dt>
                        <dd><?= escape_html($account->getEmail()) ?></dd>
                    </div>
                </dl>
                 <?php if (!$isEditing): ?>
                    <button class="btn btn-secondary profile-edit center small muted" type="submit" name="action" value="edit">Bewerken</button>
                <?php endif; ?>
            <?php endif; ?>
        </form>
    </section>

    <section class="card info-data" aria-label="Overige profielinformatie">
        <a class="profile-info-row" href="<?= escape_html(url("/customer/vehicles.php")) ?>">
            <span class="profile-info-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 17h14l1-5-2-5H6l-2 5 1 5Z"/><path d="M7 17v2m10-2v2"/><circle cx="7.5" cy="14.5" r="1.5"/><circle cx="16.5" cy="14.5" r="1.5"/>
                </svg>
            </span>
            <span class="profile-info-copy">
                <span class="profile-info-title">Mijn voertuigen</span>
                <span class="small muted"><?= escape_html($vehicleCount . ($vehicleCount === 1 ? " voertuig" : " voertuigen")) ?></span>
            </span>
            <svg class="profile-info-chevron" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="m9 18 6-6-6-6"/>
            </svg>
        </a>
        <a class="profile-info-row" href="<?= escape_html(url("/customer/invoices.php")) ?>">
            <span class="profile-info-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M7 3h7l4 4v14H7z"/><path d="M14 3v5h5m-9 4h4m-4 4h6"/>
                </svg>
            </span>
            <span class="profile-info-copy">
                <span class="profile-info-title">Facturen</span>
                <span class="small muted"><?= escape_html($unpaidInvoiceCount === 0 ? "Geen openstaande" : $unpaidInvoiceCount . " openstaand") ?></span>
            </span>
            <?php if ($unpaidInvoiceCount > 0): ?>
                <span class="badge badge-openstaand">Openstaand</span>
            <?php endif; ?>
            <svg class="profile-info-chevron" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="m9 18 6-6-6-6"/>
            </svg>
        </a>
        <a class="profile-info-row" href="<?= escape_html(url("/customer/vehicles.php")) ?>">
            <span class="profile-info-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"
                 stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/>
                </svg>
            </span>
            <span class="profile-info-copy">
                <span class="profile-info-title">Lidmaatschappen</span>
                <span class="small muted">
                    <?= escape_html($activeMembershipCount === 0
                        ? "Geen actieve lidmaatschappen"
                        : $activeMembershipCount . " actief") ?>
                </span>
            </span>
            <svg class="profile-info-chevron" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="m9 18 6-6-6-6"/>
            </svg>
        </a>
        <a class="profile-info-row" href="<?= escape_html(url("/customer/change-password.php")) ?>">
            <span class="profile-info-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>
                </svg>
            </span>
            <span class="profile-info-copy">
                <span class="profile-info-title">Wachtwoord wijzigen</span>
            </span>
            <svg class="profile-info-chevron" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="m9 18 6-6-6-6"/>
            </svg>
        </a>
    </section>

    <a class="btn btn-danger profile-logout" href="<?= escape_html(url("/logout.php")) ?>">Uitloggen</a>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
