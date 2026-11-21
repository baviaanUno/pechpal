<?php
const HOME_PER_ROLE = [
    'klant' => '/klant/home.php',
    'pechverhelper' => '/pech/oproepen.php',
    'medewerker' => '/admin/dashboard.php',
    'admin' => '/admin/dashboard.php',
];

function login(PDO $pdo, string $email, string $password): bool
{
    $stmt = $pdo->prepare('SELECT id, password, role FROM accounts WHERE email = ?');
    $stmt->execute([$email]);
    $account = $stmt->fetch();

    if (!$account || !password_verify($password, $account['password'])) {
        return false;
    }
    session_regenerate_id(true);
    $_SESSION['account_id'] = (int)$account['id'];
    $_SESSION['role'] = $account['role'];
    return true;
}

function logout(): void
{
    $_SESSION = [];
    session_destroy();
}

function is_logged_in(): bool
{
    return isset($_SESSION['account_id']);
}

/** Zet bovenaan elke beveiligde pagina, bv. require_role('klant') of require_role('medewerker', 'admin') */
function require_role(string ...$roles): void
{
    if (!is_logged_in() || !in_array($_SESSION['role'], $roles, true)) {
        if (str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
            json(['error' => 'Geen toegang'], 403);
        }
        redirect('/index.php');
    }
}

function current_customer_id(PDO $pdo): int
{
    $s = $pdo->prepare('SELECT id FROM customers WHERE account_id = ?');
    $s->execute([$_SESSION['account_id']]);
    return (int)$s->fetchColumn();
}

function current_mechanic_id(PDO $pdo): int
{
    $s = $pdo->prepare('SELECT id FROM mechanics WHERE account_id = ?');
    $s->execute([$_SESSION['account_id']]);
    return (int)$s->fetchColumn();
}
