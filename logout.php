<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/Auth.php';

$db   = (new Database())->getConnection();
$auth = new Auth($db);
$auth->logout();

header('Location: login.php');
exit;
