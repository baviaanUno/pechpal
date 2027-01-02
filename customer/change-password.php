<?php
// Klant · Wachtwoord wijzigen
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Account;
use PechPal\Auth;
use PechPal\Csrf;
use PechPal\Flash;

Auth::requireRole("klant");

$customer = Auth::customer();
if ($customer === null) {
    throw new \Exception("Je klantprofiel kon niet worden gevonden.");
}

$account = Account::findById($customer->getAccountId());
if ($account === null) {
    throw new \Exception("Je account kon niet worden gevonden.");
}

$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    Csrf::check();

    $currentPassword = post("current_password");
    $newPassword = post("new_password");
    $passwordConfirmation = post("password_confirmation");

    if (!$account->checkPassword($currentPassword)) {
        $errors["current_password"] = "Je huidige wachtwoord is onjuist.";
    }

    if ($newPassword !== $passwordConfirmation) {
        $errors["password_confirmation"] = "De nieuwe wachtwoorden komen niet overeen.";
    }

    validate_field($errors, "new_password", fn() => $account->setPassword($newPassword));

    if (!$errors) {
        $account->save();
        Flash::set("Je wachtwoord is gewijzigd.");
        redirect("/customer/profile.php");
    }
}

$title = "Wachtwoord wijzigen";
$active = "Profiel";
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <a class="back" href="<?= escape_html(url("/customer/profile.php")) ?>" aria-label="Terug naar profiel">‹</a>
    <h1>Wachtwoord wijzigen</h1>
</header>
<main class="content">
    <section class="card">
        <form method="post" class="stack">
            <?= Csrf::field() ?>
            <label class="field" for="current-password">Huidig wachtwoord
                <input class="input <?= isset($errors["current_password"]) ? "is-invalid" : "" ?>"
                       id="current-password" type="password" name="current_password"
                       autocomplete="current-password" required>
                <?php if (isset($errors["current_password"])): ?>
                    <span class="field-error"><?= escape_html($errors["current_password"]) ?></span>
                <?php endif; ?>
            </label>

            <label class="field" for="new-password">Nieuw wachtwoord
                <input class="input <?= isset($errors["new_password"]) ? "is-invalid" : "" ?>"
                       id="new-password" type="password" name="new_password"
                       autocomplete="new-password" minlength="<?= escape_html((string)Account::MIN_PASSWORD_LENGTH) ?>"
                       maxlength="<?= escape_html((string)Account::MAX_PASSWORD_LENGTH) ?>" required>
                <?php if (isset($errors["new_password"])): ?>
                    <span class="field-error"><?= escape_html($errors["new_password"]) ?></span>
                <?php endif; ?>
            </label>

            <label class="field" for="password-confirmation">Herhaal nieuw wachtwoord
                <input class="input <?= isset($errors["password_confirmation"]) ? "is-invalid" : "" ?>"
                       id="password-confirmation" type="password" name="password_confirmation"
                       autocomplete="new-password" minlength="<?= escape_html((string)Account::MIN_PASSWORD_LENGTH) ?>"
                       maxlength="<?= escape_html((string)Account::MAX_PASSWORD_LENGTH) ?>" required>
                <?php if (isset($errors["password_confirmation"])): ?>
                    <span class="field-error"><?= escape_html($errors["password_confirmation"]) ?></span>
                <?php endif; ?>
            </label>

            <button class="btn btn-primary" type="submit">Wachtwoord opslaan</button>
        </form>
    </section>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
