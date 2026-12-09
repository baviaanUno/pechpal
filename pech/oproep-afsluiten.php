<?php
// Een pechverhelper sluit een eigen lopende oproep af met een foto en handtekening.
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Call;
use PechPal\Csrf;
use PechPal\Flash;
use PechPal\Pechverhelper;
use PechPal\Upload;
use PechPal\UploadException;

Auth::requireRole("pechverhelper");

$method = $_SERVER["REQUEST_METHOD"] ?? "GET";
if ($method === "POST") {
    Csrf::check();
} elseif ($method !== "GET") {
    http_response_code(405);
    exit("Enkel GET en POST is toegestaan.");
}

$pechverhelper = Pechverhelper::findByAccountId(Auth::accountId());
$mechanicId = $pechverhelper?->getId();
$callId = get_int("id");
$call = ($mechanicId !== null && $callId !== null)
    ? Call::findForPechverhelper($callId, $mechanicId)
    : null;
if (
    $call === null
    || $mechanicId === null
    || !$call->isOwnedBy($mechanicId)
    || !in_array($call->getStatus(), ["aangenomen", "onderweg"], true)
) {
    not_found("Deze lopende oproep bestaat niet of is niet aan jou toegewezen.", "/pech/oproepen.php", "Oproepen");
}

$error = null;
if ($method === "POST") {
    $picturePath = null;
    $signaturePath = null;
    $closed = false;

    try {
        $picturePath = Upload::save($_FILES["picture"] ?? null, "picture");
        $signaturePath = Upload::save($_FILES["signature"] ?? null, "signature");
        $call->close($mechanicId, $picturePath, $signaturePath);
        $closed = true;
    } catch (UploadException|\DomainException $e) {
        $error = $e->getMessage();
    } finally {
        if (!$closed) {
            foreach ([$picturePath, $signaturePath] as $uploadedPath) {
                if ($uploadedPath === null) {
                    continue;
                }
                try {
                    Upload::delete($uploadedPath);
                } catch (\Throwable $cleanupError) {
                    error_log($cleanupError);
                }
            }
        }
    }

    if ($closed) {
        Flash::set("Oproep afgesloten. Je status is nu beschikbaar.");
        redirect("/pech/oproepen.php");
    }
}

$title = "Oproep afsluiten";
$active = "Oproepen";
include_once(__DIR__ . "/../templates/header.php");
?>
<header class="header">
    <a class="back" href="<?= e(url("/pech/oproep.php?id=" . (string)$call->getId())) ?>" aria-label="Terug">‹</a>
    <h1>Oproep afsluiten</h1>
</header>
<main class="content">
    <section class="card stack-sm">
        <h2>Oproep #<?= e((string)$call->getId()) ?></h2>
        <p class="small">Voeg een foto toe en teken de handtekening om af te sluiten.</p>
        <?php if ($error !== null): ?>
            <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
        <?php endif; ?>
        <form id="close-call-form" class="stack-sm" method="post" enctype="multipart/form-data">
            <?= Csrf::field() ?>
            <label class="field" for="picture">
                Foto
                <input class="input" id="picture" name="picture" type="file"
                       accept="image/jpeg,image/png,image/webp" required>
                <span class="small muted">JPG, PNG of WebP; maximaal 5 MB.</span>
            </label>

            <p class="field">Handtekening</p>
            <canvas id="signature-canvas" class="signature-canvas" width="700" height="220"
                    aria-label="Teken hier de handtekening"></canvas>
            <input id="signature-file" name="signature" type="file" accept="image/png" hidden>
            <p id="signature-error" class="field-error" role="alert" hidden></p>
            <button class="btn btn-secondary" id="clear-signature" type="button">Handtekening wissen</button>
            <button class="btn btn-primary" id="close-call-submit" type="submit">Bevestig en sluit af</button>
        </form>
    </section>
</main>
<script src="<?= e(url("/assets/js/close-call.js")) ?>"></script>
<?php include_once(__DIR__ . "/../templates/footer.php"); ?>
