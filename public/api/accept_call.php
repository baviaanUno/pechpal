<?php
// POST call_id -> oproep atomair aannemen (eerste pechverhelper wint)
require __DIR__ . '/../../src/bootstrap.php';
require_role('pechverhelper');
csrf_check();

$ok = accept_call($pdo, current_mechanic_id($pdo), (int)($_POST['call_id'] ?? 0));
if (!$ok) {
    json(['ok' => false, 'message' => 'Een collega heeft deze oproep net aangenomen, of je hebt al een lopende oproep.'], 409);
}
json(['ok' => true]);
