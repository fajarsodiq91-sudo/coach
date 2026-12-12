<?php
require_once __DIR__ . '/auth.php';
startAppSession();
$_SESSION = [];
session_destroy();
header('Location: login.php');
exit;
