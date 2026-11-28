<?php
include_once(__DIR__ . "/bootstrap.php");

use PechPal\Auth;

Auth::logout();
redirect("/index.php");
