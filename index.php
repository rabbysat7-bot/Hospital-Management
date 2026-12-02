<?php
session_start();
header('Location: ' . (isset($_SESSION['admin_id']) ? 'patients.php' : 'login.php'));
exit;
