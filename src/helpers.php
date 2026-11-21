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

function euro(float $n): string
{
    return number_format($n, 2, ',', '.') . ' €';
}

/** Huidige tarieven (laatste rij in tariffs). Kopieer deze bedragen naar elk dossier/factuur. */
function tariffs(PDO $pdo): array
{
    return $pdo->query('SELECT * FROM tariffs ORDER BY valid_from DESC, id DESC LIMIT 1')->fetch();
}
