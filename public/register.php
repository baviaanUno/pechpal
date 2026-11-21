<?php
// K02 · Registreren (enkel klanten; pechverhelpers maakt de firma aan)
require __DIR__ . '/../src/bootstrap.php';

$errors = [];
$old = ['firstname' => '', 'lastname' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $old = [
        'firstname' => trim($_POST['firstname'] ?? ''),
        'lastname' => trim($_POST['lastname'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
    ];
    $password = $_POST['password'] ?? '';

    if ($old['firstname'] === '' || $old['lastname'] === '') $errors[] = 'Vul je voor- en achternaam in.';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Geef een geldig e-mailadres in.';
    if (strlen($password) < 8) $errors[] = 'Je wachtwoord moet minstens 8 tekens hebben.';
    if ($password !== ($_POST['password_repeat'] ?? '')) $errors[] = 'De wachtwoorden zijn niet gelijk.';

    if (!$errors) {
        $s = $pdo->prepare('SELECT COUNT(*) FROM accounts WHERE email = ?');
        $s->execute([$old['email']]);
        if ($s->fetchColumn() > 0) $errors[] = 'Er bestaat al een account met dit e-mailadres.';
    }

    if (!$errors) {
        $pdo->beginTransaction();
        $pdo->prepare("INSERT INTO accounts (email, password, role) VALUES (?, ?, 'klant')")
            ->execute([$old['email'], password_hash($password, PASSWORD_DEFAULT)]);
        $pdo->prepare('INSERT INTO customers (account_id, firstname, lastname) VALUES (?, ?, ?)')
            ->execute([$pdo->lastInsertId(), $old['firstname'], $old['lastname']]);
        $pdo->commit();

        login($pdo, $old['email'], $password);
        redirect('/klant/home.php');
    }
}

$title = 'Account aanmaken';
$plain = true;
require __DIR__ . '/../templates/header.php';
?>
<header class="header">
    <a class="back" href="<?= url('/index.php') ?>" aria-label="Terug">‹</a>
    <h1>Account aanmaken</h1>
</header>
<main class="content">
    <p class="muted">Word klant en krijg een jaar lang pechhulp voor je voertuig.</p>

    <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>

    <form method="post" class="stack">
        <?= csrf_field() ?>
        <div class="row">
            <label class="field">Voornaam<input class="input" name="firstname" value="<?= e($old['firstname']) ?>" required></label>
            <label class="field">Achternaam<input class="input" name="lastname" value="<?= e($old['lastname']) ?>" required></label>
        </div>
        <label class="field">E-mail<input class="input" type="email" name="email" value="<?= e($old['email']) ?>" required></label>
        <label class="field">Wachtwoord<input class="input" type="password" name="password" minlength="8" required placeholder="Minstens 8 tekens"></label>
        <label class="field">Herhaal wachtwoord<input class="input" type="password" name="password_repeat" minlength="8" required></label>
        <div class="card card-orange small">Na registratie voeg je je voertuig toe en koop je een lidmaatschap van 200 € excl. btw per jaar.</div>
        <button class="btn btn-primary" type="submit">Account aanmaken</button>
    </form>
</main>
<?php require __DIR__ . '/../templates/footer.php'; ?>
