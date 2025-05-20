<?php
if (!isset($_SESSION['user'])) {
 header('Location: login.php');
}

// logout.php
session_start();
session_destroy();
header('Location: login.php');
exit;?>
