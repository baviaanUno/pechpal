<?php
/**
 * Demo-accounts: 1 admin, 1 medewerker, 2 pechverhelpers en 2 klanten.
 * Eerst database/schema.sql uitvoeren in phpMyAdmin, daarna vanuit de projectmap:
 *   Windows: C:\xampp\php\php.exe database\seed.php
 *   Mac:     /Applications/XAMPP/xamppfiles/bin/php database/seed.php
 * Wachtwoord voor alle accounts: Pechpal123!
 */
if (PHP_SAPI !== "cli") {
    exit("Enkel uitvoeren via de command line.");
}

include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Account;
use PechPal\Admin;
use PechPal\Customer;
use PechPal\Pechverhelper;

const PASSWORD = "Pechpal123!";

/** Maakt een account aan en geeft het terug */
function newAccount(string $email, string $role): Account
{
    $account = new Account();
    $account->setEmail($email)->setPassword(PASSWORD)->setRole($role)->save();
    return $account;
}

// Firma: admin en medewerker
$employees = [
    ["admin@pechpal.be", "admin", "Beheer", "PechPal"],
    ["medewerker@pechpal.be", "medewerker", "Mia", "Medewerker"],
];
foreach ($employees as [$email, $role, $first, $last]) {
    $admin = new Admin();
    $admin->setAccountId(newAccount($email, $role)->getId())
        ->setFirstname($first)->setLastname($last)->save();
}

// Pechverhelpers
$pechverhelpers = [
    ["tom@pechpal.be", "Tom", "Vermeulen"],
    ["lotte@pechpal.be", "Lotte", "Claes"],
];
foreach ($pechverhelpers as [$email, $first, $last]) {
    $pechverhelper = new Pechverhelper();
    $pechverhelper->setAccountId(newAccount($email, "pechverhelper")->getId())
        ->setFirstname($first)->setLastname($last)->setStatus("beschikbaar")->save();
}

// Klanten (hun voertuigen komen in issue #11)
$customers = [
    ["sarah@mail.be", "Sarah", "Peeters"],
    ["jan@mail.be", "Jan", "De Smet"],
];
foreach ($customers as [$email, $first, $last]) {
    $customer = new Customer();
    $customer->setFirstname($first)->setLastname($last);
    Customer::register((new Account())->setEmail($email)->setPassword(PASSWORD), $customer);
}

echo "Demo-accounts aangemaakt. Wachtwoord voor alle accounts: " . PASSWORD . "\n";
