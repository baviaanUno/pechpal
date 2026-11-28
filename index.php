<?php
// K01 · Inloggen (alle rollen)
include_once(__DIR__ . "/bootstrap.php");

use PechPal\Auth;
use PechPal\Csrf;

if (Auth::isLoggedIn()) {
    redirect("/klant/home.php"); // startpagina per rol komt in issue #6
}

$error = null;
$email = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    Csrf::check();
    $email = trim(post("email"));
    if (Auth::login($email, post("password"))) {
        redirect("/klant/home.php"); // startpagina per rol komt in issue #6
    }
    $error = "E-mail of wachtwoord klopt niet.";
}

$title = "Inloggen";
$plain = true;
include_once(__DIR__ . "/templates/header.php");
?>
<main class="content content-login">
    <div class="logo"><span class="logo-icon"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.62l-3.48-4.35A1 1 0 0 0 17.52 8H14"/><circle cx="17" cy="18" r="2"/><circle cx="7" cy="18" r="2"/></svg></span> PechPal</div>
    <div>
        <h1 class="display">Welkom terug</h1>
        <p class="muted">Log in om pechhulp op te roepen of je dossiers te volgen.</p>
    </div>

    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

    <form method="post" class="stack">
        <?= Csrf::field() ?>
        <label class="field">E-mail
            <input class="input" type="email" name="email" value="<?= e($email) ?>" required autocomplete="email">
        </label>
        <label class="field">Wachtwoord
            <input class="input" type="password" name="password" required autocomplete="current-password">
        </label>
        <button class="btn btn-primary" type="submit">Inloggen</button>
    </form>

    <p class="center small muted">Nog geen klant? <a href="<?= url("/register.php") ?>">Registreer hier</a></p>
    <p class="center small muted">Pechverhelpers en medewerkers loggen hier ook in.</p>
</main>
<?php include_once(__DIR__ . "/templates/footer.php"); ?>
