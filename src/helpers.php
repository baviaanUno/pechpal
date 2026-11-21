<?php
/** Escape voor HTML-uitvoer (tegen XSS). Gebruik: <?= e($naam) ?> */
function e(?string $s): string
{
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

/** Volledige URL binnen de app, bv. url('/klant/home.php') */
function url(string $path): string
{
    global $config;
    return $config['base_url'] . $path;
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/** JSON-antwoord voor de AJAX-endpoints in public/api/ */
function json(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

/** Zet dit in elk formulier: <?= csrf_field() ?> */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

/** Roep dit op bovenaan elke POST-verwerking. Werkt ook met fetch() als je de header X-CSRF meestuurt. */
function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(419);
        exit('Ongeldig formulier, herlaad de pagina.');
    }
}

/**
 * Melding die één keer getoond wordt na een redirect.
 * flash('Voertuig toegevoegd.')  -> bewaren
 * flash()                        -> ophalen en wissen (gebeurt in templates/header.php)
 */
function flash(?string $message = null, string $type = 'success'): ?array
{
    if ($message !== null) {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];
        return null;
    }
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

/** '2027-03-14' -> '14/03/2027' */
function fmt_date(?string $date): string
{
    return $date ? date('d/m/Y', strtotime($date)) : '';
}

function euro(float $n): string
{
    return number_format($n, 2, ',', '.') . ' €';
}

/** Huidige tarieven (laatste rij in tariffs). Kopieer deze bedragen naar elk dossier/factuur. */
function tariffs(PDO $pdo): array
{
    return $pdo->query('SELECT * FROM tariffs ORDER BY valid_from DESC, id DESC LIMIT 1')->fetch();
}
