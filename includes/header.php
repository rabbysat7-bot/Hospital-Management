<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$pageTitle = $pageTitle ?? 'Hospital Management System';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4">
    <div class="container">
        <a class="navbar-brand" href="index.php">Hospital Management</a>
        <div class="ms-auto d-flex align-items-center">
            <?php if (isset($_SESSION['admin_id'])): ?>
                <span class="text-white me-3">Admin: <?= htmlspecialchars($_SESSION['username']) ?></span>
                <a class="btn btn-light btn-sm me-2" href="patients.php">Patients</a>
                <a class="btn btn-outline-light btn-sm" href="logout.php">Logout</a>
            <?php else: ?>
                <a class="btn btn-light btn-sm me-2" href="login.php">Login</a>
                <a class="btn btn-outline-light btn-sm" href="register.php">Register</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<div class="container">
