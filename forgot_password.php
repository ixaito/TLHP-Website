<?php
// forgot_password.php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reset Password – The Living History Project</title>

    <!-- Favicon -->
        <link rel="icon" href="/src/favicon.svg" type="image/svg+xml">

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Reuse your main CSS -->
    <link rel="stylesheet" href="css/style.css">
    
</head>
<body>

<div class="phone-frame">
    <div class="screen">

        <!-- Logo area -->
        <div class="logo-box">
            <img src="/src/tlhp_logo.webp" alt="TLHP" class="logo-img">
            <div class="logo-text">THE LIVING HISTORY PROJECT</div>
        </div>

        <!-- Small heading -->
        <div class="mb-2 text-center">
            <h6 class="mb-0">Reset Password</h6>
            <small class="text-muted">Enter your registered email and new password</small>
        </div>

        <div class="auth-card mt-2">

            <?php if (isset($_GET['msg'])): ?>
                <div class="success-msg">
                    <?php echo htmlspecialchars($_GET['msg']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['error'])): ?>
                <div class="error-msg">
                    <?php echo htmlspecialchars($_GET['error']); ?>
                </div>
            <?php endif; ?>

            <form action="reset_password.php" method="post">
                <div class="mb-2">
                    <label class="form-label mb-1">Email Address</label>
                    <input type="email" name="email" class="form-control form-control-sm" required>
                </div>
                <div class="mb-2">
                    <label class="form-label mb-1">New Password</label>
                    <input type="password" name="new_password" class="form-control form-control-sm" required>
                </div>
                <div class="mb-3">
                    <label class="form-label mb-1">Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control form-control-sm" required>
                </div>

                <button type="submit" class="btn btn-dark-custom w-100 btn-sm mb-2">
                    Reset Password
                </button>

                <a href="index.php" class="small-link text-decoration-none text-center d-block">
                    Back to login
                </a>
            </form>

        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
