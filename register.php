<?php
// K02 · Registreren (enkel klanten; pechverhelpers maakt de firma aan)
include_once(__DIR__ . "/bootstrap.php");

use PechPal\Account;
use PechPal\Csrf;
use PechPal\Customer;

$errors = [];
$success = false;
$old = ["firstname" => "", "lastname" => "", "email" => ""];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    Csrf::check();
    $old = ["firstname" => post("firstname"), "lastname" => post("lastname"), "email" => post("email")];

    $account = new Account();
    $customer = new Customer();

    // Elke setter controleert zijn eigen veld en gooit een Exception bij een fout
    attempt($errors, "firstname", fn() => $customer->setFirstname(post("firstname")));
    attempt($errors, "lastname", fn() => $customer->setLastname(post("lastname")));
    attempt($errors, "email", fn() => $account->setEmail(post("email")));
    attempt($errors, "password", fn() => $account->setPassword(post("password")));
    if (post("password") !== post("password_repeat")) {
        $errors["password_repeat"] = "De wachtwoorden zijn niet gelijk.";
    }

    if (!$errors) {
        Customer::register($account, $customer);
        $success = true; // inloggen en doorsturen komt in issue #5
    }
}

$title = "Account aanmaken";
$plain = true;
include_once(__DIR__ . "/templates/header.php");
?>
<header class="header">
    <a class="back" href="<?= url("/index.php") ?>" aria-label="Terug">‹</a>
    <h1>Account aanmaken</h1>
</header>
<main class="content">
    <?php if ($success): ?>
        <div class="alert alert-success">Welkom <?= e($customer->getFullName()) ?>, je account is aangemaakt.</div>
    <?php else: ?>
        <p class="muted">Word klant en krijg een jaar lang pechhulp voor je voertuig.</p>

        <?php foreach ($errors as $error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endforeach; ?>

        <form method="post" class="stack">
            <?= Csrf::field() ?>
            <div class="row">
                <label class="field">Voornaam<input class="input" name="firstname" value="<?= e($old["firstname"]) ?>" required></label>
                <label class="field">Achternaam<input class="input" name="lastname" value="<?= e($old["lastname"]) ?>" required></label>
            </div>
            <label class="field">E-mail<input class="input" type="email" name="email" value="<?= e($old["email"]) ?>" required></label>
            <label class="field">Wachtwoord<input class="input" type="password" name="password" minlength="8" required placeholder="Minstens 8 tekens"></label>
            <label class="field">Herhaal wachtwoord<input class="input" type="password" name="password_repeat" minlength="8" required></label>
            <div class="card card-orange small">Na registratie voeg je je voertuig toe en koop je een lidmaatschap van 200 € excl. btw per jaar.</div>
            <button class="btn btn-primary" type="submit">Account aanmaken</button>
        </form>
    <?php endif; ?>
</main>
<?php include_once(__DIR__ . "/templates/footer.php"); ?>
