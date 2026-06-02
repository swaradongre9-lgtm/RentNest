<?php
session_start();

/* REMOVE ADMIN SESSION ONLY */
unset($_SESSION['admin']);

/* DESTROY SESSION */
session_destroy();

/* PREVENT BACK BUTTON LOGIN */
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

header("Location: login.php");
exit;
