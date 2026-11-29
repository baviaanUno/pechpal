<?php
// Onderkant van elke pagina. Ingelogd? Dan tonen we de tabbalk.
// Zet vóór het includen: $active = "Home"; (de tab die oranje kleurt)

use PechPal\Auth;

if (Auth::isLoggedIn()) {
    include __DIR__ . "/tabbar.php";
}
?>
</div>
</body>
</html>
