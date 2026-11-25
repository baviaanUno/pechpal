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
