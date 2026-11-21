<?php
/** @var string|null $active  actieve tab, bv. 'Home' */
if (is_logged_in()) {
    require __DIR__ . '/tabbar.php';
}
?>
</div>
</body>
</html>
