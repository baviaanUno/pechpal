<?php
// JSON: alle open oproepen (voor P01, ververst via AJAX)
require __DIR__ . '/../../src/bootstrap.php';
require_role('pechverhelper');

$calls = $pdo->query("SELECT c.id, c.address, c.latitude, c.longitude, c.description, c.time_request,
                             v.license_plate, v.brand, v.model, v.type, v.fuel
                      FROM calls c
                      JOIN subscriptions s ON s.id = c.subscription_id
                      JOIN vehicles v ON v.id = s.vehicle_id
                      WHERE c.status = 'open'
                      ORDER BY c.time_request DESC")->fetchAll();
json($calls);
