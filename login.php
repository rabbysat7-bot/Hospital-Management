<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require 'config/db.php';

// Already logged in? Go to the patient page
if (isset($_SESSION['admin_id'])) {
    header('Location: patients.php');
    exit;
}

$error = '';
$login = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login    = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($login === '' || $password === '') {
        $error = 'Please enter your username/email and password.';
    } else {
        // Allow login with username OR email
        $stmt = $pdo->prepare('SELECT admin_id, username, password_hash FROM admin WHERE username = ? OR email = ?');
        $stmt->execute([$login, $login]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);          // prevents session fixation
            $_SESSION['admin_id']  = $user['admin_id'];
            $_SESSION['username'] = $user['username'];
            header('Location: patients.php');
            exit;
        }
        // Same message for both cases, so attackers can't tell which part was wrong
        $error = 'Invalid username/email or password.';
    }
}

$pageTitle = 'Admin Login';
include 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h3 class="mb-3 text-center">Admin Login</h3>

                <?php if (isset($_GET['registered'])): ?>
                    <div class="alert alert-success">Admin account created. Please log in.</div>
                <?php endif; ?>
                <?php if (isset($_GET['loggedout'])): ?>
                    <div class="alert alert-info">You have been logged out.</div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="post" action="login.php" novalidate>
                    <div class="mb-3">
                        <label class="form-label" for="login">Username or Email</label>
                        <input type="text" class="form-control" id="login" name="login"
                               value="<?= htmlspecialchars($login) ?>" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Password</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Login</button>
                </form>

                <p class="text-center mt-3 mb-0">
                    Need an admin account? <a href="register.php">Register</a>
                </p>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
