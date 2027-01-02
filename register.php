<?php
// K02 · Registreren (enkel klanten; pechverhelpers maakt de firma aan)
include_once(__DIR__ . "/bootstrap.php");

use PechPal\Account;
use PechPal\Auth;
use PechPal\Csrf;
use PechPal\Customer;

$errors = [];
$formValues = ["firstname" => "", "lastname" => "", "email" => ""];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    Csrf::check();
    $formValues = ["firstname" => post("firstname"), "lastname" => post("lastname"), "email" => post("email")];

    $account = new Account();
    $customer = new Customer();

    // Elke setter controleert zijn eigen veld en gooit een Exception bij een fout
    validate_field($errors, "firstname", fn() => $customer->setFirstname(post("firstname")));
    validate_field($errors, "lastname", fn() => $customer->setLastname(post("lastname")));
    validate_field($errors, "email", fn() => $account->setEmail(post("email")));
    validate_field($errors, "password", fn() => $account->setPassword(post("password")));
    if (post("password") !== post("password_repeat")) {
        $errors["password_repeat"] = "De wachtwoorden zijn niet gelijk.";
    }

    if (!$errors) {
        Customer::register($account, $customer);
        Auth::login($account->getEmail(), post("password")); // meteen inloggen
        redirect("/customer/home.php");
    }
}

$title = "Account aanmaken";
$whiteBackground = true;
include_once(__DIR__ . "/templates/header.php");
?>
<header class="header">
    <a class="back" href="<?= escape_html(url("/index.php")) ?>" aria-label="Terug">‹</a>
    <h1>Account aanmaken</h1>
</header>
<main class="content">
    <p class="muted">Word klant en krijg een jaar lang pechhulp voor je voertuig.</p>

    <?php foreach ($errors as $error): ?>
        <div class="alert alert-danger"><?= escape_html($error) ?></div>
    <?php endforeach; ?>

    <form method="post" class="stack">
        <?= Csrf::field() ?>
        <div class="row">
            <label class="field">Voornaam<input class="input" name="firstname" value="<?= escape_html($formValues["firstname"]) ?>" required></label>
            <label class="field">Achternaam<input class="input" name="lastname" value="<?= escape_html($formValues["lastname"]) ?>" required></label>
        </div>
        <label class="field">E-mail<input class="input" type="email" name="email" value="<?= escape_html($formValues["email"]) ?>" maxlength="255" required></label>
        <label class="field">Wachtwoord<input class="input" type="password" name="password" minlength="8" maxlength="72" required placeholder="Minstens 8 tekens"></label>
        <label class="field">Herhaal wachtwoord<input class="input" type="password" name="password_repeat" minlength="8" maxlength="72" required></label>
        <div class="card card-orange small">Na registratie voeg je je voertuig toe en koop je een lidmaatschap van 200 € excl. btw per jaar.</div>
        <button class="btn btn-primary" type="submit">Account aanmaken</button>
    </form>
</main>
<?php include_once(__DIR__ . "/templates/footer.php"); ?>
