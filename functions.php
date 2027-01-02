<?php
// Kleine hulpfuncties die we op elke pagina gebruiken.

/**
 * OUTPUT-ESCAPING: escape_html() maakt tekst veilig om in HTML te tonen (met htmlspecialchars()).
 * Elke waarde die we in HTML tonen (invoer van gebruikers, waarden uit de database, foutmeldingen, links)
 * gaat door deze functie. Zo worden < > & " ' omgezet naar &lt; &gt; &amp; &quot; &#039;
 * en kan niemand HTML of JavaScript in een pagina binnensmokkelen (XSS).
 * Gebruik in een pagina: <?= escape_html($vehicle->getBrand()) ?>
 */
function escape_html(?string $value): string
{
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}

/** Volledige link maken binnen de app, bv. url("/customer/home.php") -> /pechpal/customer/home.php */
function url(string $path = "/"): string
{
    return BASE_URL . $path;
}

/** Naar een andere pagina sturen en stoppen. */
function redirect(string $path): never
{
    header("Location: " . url($path));
    exit;
}

/**
 * Toont de pagina "Niet gevonden" (code 404) en stopt.
 * Voorbeeld: not_found("Dit voertuig bestaat niet of is niet van jou.", "/customer/vehicles.php", "Voertuigen");
 */
function not_found(string $message, string $backPath, string $active = ""): never
{
    http_response_code(404);
    $title = "Niet gevonden";
    include __DIR__ . "/templates/header.php";
    include __DIR__ . "/templates/not-found.php";
    include __DIR__ . "/templates/footer.php";
    exit;
}

/**
 * Antwoord als JSON (voor de AJAX-bestanden in api/) en stoppen.
 * Voorbeeld: json(["calls" => [...]]);  of  json(["error" => "Geen toegang"], 403);
 */
function json(array $data, int $code = 200): never
{
    http_response_code($code);
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode($data);
    exit;
}

/** Bedrag als tekst: 205.7 -> "205,70 €" */
function euro(float $amount): string
{
    return number_format($amount, 2, ",", ".") . " €";
}

/** Datum uit de database als tekst: "2027-03-14" -> "14/03/2027" */
function format_date(?string $date): string
{
    return $date ? date("d/m/Y", strtotime($date)) : "";
}

/** Datum + uur uit de database als tekst: "2026-12-06 14:05:00" -> "06/12/2026 14:05" */
function format_datetime(?string $datetime): string
{
    return $datetime ? date("d/m/Y H:i", strtotime($datetime)) : "";
}

/** Waarde uit het formulier ($_POST) als tekst, nooit een array. */
function post(string $key): string
{
    return is_string($_POST[$key] ?? null) ? $_POST[$key] : "";
}

/**
 * Een id uit de URL ($_GET) als positief geheel getal, anders null.
 * Voorbeeld: customer/edit-vehicle.php?id=5  ->  get_int("id") geeft 5
 *            ?id=abc, ?id=-5, ?id=5.5 of geen id  ->  null
 */
function get_int(string $key): ?int
{
    $value = filter_var($_GET[$key] ?? null, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
    return $value === false ? null : $value;
}

/**
 * Valideert één formulierveld: voert de setter uit en bewaart de foutmelding bij dat veld.
 * Voorbeeld: validate_field($errors, "email", fn() => $account->setEmail(post("email")));
 */
function validate_field(array &$errors, string $field, callable $setter): void
{
    try {
        $setter();
    } catch (Exception $e) {
        $errors[$field] = $e->getMessage();
    }
}
