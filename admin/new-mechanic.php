<?php
// A03 · Een admin maakt een pechverhelper aan
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Account;
use PechPal\Auth;
use PechPal\Csrf;
use PechPal\Flash;
use PechPal\Mechanic;

Auth::requireRole("admin");

$errors = [];
$formValues = ["firstname" => "", "lastname" => "", "email" => ""];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    Csrf::check();
    $formValues = ["firstname" => post("firstname"), "lastname" => post("lastname"), "email" => post("email")];

    $account = new Account();
    $mechanic = new Mechanic();

    validate_field($errors, "firstname", fn() => $mechanic->setFirstname(post("firstname")));
    validate_field($errors, "lastname", fn() => $mechanic->setLastname(post("lastname")));
    validate_field($errors, "email", fn() => $account->setEmail(post("email")));
    validate_field($errors, "password", fn() => $account->setPassword(post("password")));
    if (post("password") !== post("password_repeat")) {
        $errors["password_repeat"] = "De wachtwoorden zijn niet gelijk.";
    }

    if (!$errors) {
        Mechanic::register($account, $mechanic);
        Flash::set("De pechverhelper is aangemaakt.");
        redirect("/admin/users.php?tab=pechverhelpers");
    }
}

$title = "Nieuwe pechverhelper";
$active = "Gebruikers";
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <a class="back" href="<?= escape_html(url("/admin/users.php?tab=pechverhelpers")) ?>" aria-label="Terug">‹</a>
    <h1>Nieuwe pechverhelper</h1>
</header>
<main class="content">
    <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger"><?= escape_html($error) ?></div>
    <?php endforeach; ?>

    <form method="post" class="stack">
        <?= Csrf::field() ?>
        <div class="row">
            <label class="field">Voornaam
                <input class="input" name="firstname" value="<?= escape_html($formValues["firstname"]) ?>" maxlength="100" required>
            </label>
            <label class="field">Achternaam
                <input class="input" name="lastname" value="<?= escape_html($formValues["lastname"]) ?>" maxlength="100" required>
            </label>
        </div>
        <label class="field">E-mail
            <input class="input" type="email" name="email" value="<?= escape_html($formValues["email"]) ?>" maxlength="255" required>
        </label>
        <label class="field">Tijdelijk wachtwoord
            <input class="input" type="password" name="password" minlength="8" maxlength="72" required
                   placeholder="Minstens 8 tekens">
        </label>
        <label class="field">Herhaal wachtwoord
            <input class="input" type="password" name="password_repeat" minlength="8" maxlength="72" required>
        </label>
        <button class="btn btn-primary" type="submit">Pechverhelper aanmaken</button>
    </form>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
