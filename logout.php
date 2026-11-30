<?php
// Clears the session and sends the user back to the home page.

session_start();
$_SESSION = [];
session_destroy();

header('Location: index.php');
exit;