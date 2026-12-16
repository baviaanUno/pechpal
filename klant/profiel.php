<?php
// K11 · Profiel klant
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Account;
use PechPal\Auth;
use PechPal\Csrf;
use PechPal\Db;

Auth::requireRole("klant");

$customer = Auth::customer();
if ($customer === null) {
    throw new \Exception("Je klantprofiel kon niet worden gevonden.");
}

$account = Account::findById($customer->getAccountId());
if ($account === null) {
    throw new \Exception("Je account kon niet worden gevonden.");
}

$profileFirstname = $customer->getFirstname();
$profileLastname = $customer->getLastname();
$profileFullName = $customer->getFullName();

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
    
        attempt($errors, "firstname", fn() => $customer->setFirstname($formValues["firstname"]));
        attempt($errors, "lastname", fn() => $customer->setLastname($formValues["lastname"]));
        attempt($errors, "email", fn() => $account->setEmail($formValues["email"]));

        if (!$errors) {
            $conn = Db::getConnection();
            $conn->beginTransaction();
            try {
                $customer->save();
                $account->save();
                $conn->commit();
                redirect("/klant/profiel.php");
            } catch (\Throwable $e) {
                $conn->rollBack();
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
        <span class="profile-avatar" aria-hidden="true"><?= e($initials) ?></span>
        <div>
            <h2><?= e($profileFullName) ?></h2>
            <p class="small muted">Klant sinds <?= e(fmt_date($account->getCreatedAt())) ?></p>
        </div>
    </section>

    <section class="card profile-data" aria-labelledby="personal-data-title">
        <form method="post" class="stack">
            <?= Csrf::field() ?>
            <div class="section-title">
                <h2 id="personal-data-title">Persoonlijke gegevens</h2>
                <?php if (!$isEditing): ?>
                    <button class="btn btn-secondary profile-edit" type="submit" name="action" value="edit">Bewerken</button>
                <?php endif; ?>
            </div>
            <?php if ($isEditing): ?>
                <div class="stack-sm">
                    <label class="field">Voornaam
                        <input class="input <?= isset($errors["firstname"]) ? "is-invalid" : "" ?>" name="firstname"
                               value="<?= e($formValues["firstname"]) ?>" maxlength="100" required>
                        <?php if (isset($errors["firstname"])): ?>
                            <span class="field-error"><?= e($errors["firstname"]) ?></span>
                        <?php endif; ?>
                    </label>
                    <label class="field">Achternaam
                        <input class="input <?= isset($errors["lastname"]) ? "is-invalid" : "" ?>" name="lastname"
                               value="<?= e($formValues["lastname"]) ?>" maxlength="100" required>
                        <?php if (isset($errors["lastname"])): ?>
                            <span class="field-error"><?= e($errors["lastname"]) ?></span>
                        <?php endif; ?>
                    </label>
                    <label class="field">E-mail
                        <input class="input <?= isset($errors["email"]) ? "is-invalid" : "" ?>" type="email" name="email"
                               value="<?= e($formValues["email"]) ?>" maxlength="255" required>
                        <?php if (isset($errors["email"])): ?>
                            <span class="field-error"><?= e($errors["email"]) ?></span>
                        <?php endif; ?>
                    </label>
                </div>
                <button class="btn btn-primary" type="submit" name="action" value="save">Opslaan</button>
            <?php else: ?>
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
            <?php endif; ?>
        </form>
    </section>

    <a class="btn btn-danger profile-logout" href="<?= e(url("/logout.php")) ?>">Uitloggen</a>
</main>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
