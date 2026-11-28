<?php
// Kleine hulpfuncties die we op elke pagina gebruiken.

/** Tekst veilig tonen in HTML (beschermt tegen XSS). */
function e(?string $value): string
{
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}

/** Volledige link maken binnen de app, bv. url("/klant/home.php") -> /pechpal/klant/home.php */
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

/** Waarde uit het formulier ($_POST) als tekst, nooit een array. */
function post(string $key): string
{
    return is_string($_POST[$key] ?? null) ? $_POST[$key] : "";
}

/**
 * Voert een setter uit en bewaart de foutmelding bij het juiste veld.
 * Voorbeeld: attempt($errors, "email", fn() => $account->setEmail(post("email")));
 */
function attempt(array &$errors, string $field, callable $setter): void
{
    try {
        $setter();
    } catch (Exception $e) {
        $errors[$field] = $e->getMessage();
    }
}
