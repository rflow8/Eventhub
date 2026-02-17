<?php
require_once '../includes/auth.php';
session_destroy();
setcookie(session_name(), '', time() - 3600, '/');
header("Location: ../index.php");
exit();
