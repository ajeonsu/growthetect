<?php
require_once 'auth_helper.php';
session_destroy();
header('Location: /1/capstone/src/login.php');
exit;
?>
