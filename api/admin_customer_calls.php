<?php
include_once(__DIR__ . "/../bootstrap.php");

use PechPal\Auth;
use PechPal\Customer;

Auth::requireRole("medewerker", "admin");

try {
    $customers = array_map(
        fn(array $customer) => [
            "id" => (int)$customer["id"],
            "call_count" => (int)$customer["call_count"],
        ],
        Customer::getOverview()
    );
    json(["customers" => $customers]);
} catch (\Throwable $e) {
    error_log($e);
    json(["error" => "Het overzicht van oproepen per klant kon niet worden opgehaald."], 500);
}
