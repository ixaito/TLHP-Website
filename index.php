<?php
// index.php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <title>The Living History Project – Login</title>

        <!-- Favicon -->
        <link rel="icon" href="/src/favicon.svg" type="image/svg+xml">

        <!-- Bootstrap 5 CSS -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

        <!-- Your custom CSS -->
        <link rel="stylesheet" href="css/style.css">

        <!-- Tab switching JS -->
        <script src="js/auth-tabs.js" defer></script>
    </head>
<body>

<!-- Portrait lock overlay -->
<div id="portraitLockOverlay">
  <div class="box">
    <div style="font-size:16px; font-weight:600; margin-bottom:8px;">
      Please rotate your device
    </div>
    <div style="font-size:13px; opacity:0.9;">
      This website is designed for portrait mode only.
    </div>
  </div>
</div>


<div class="phone-frame">
    <div class="screen">

        <!-- Logo area -->
        <div class="logo-box">
            <img src="/src/tlhp_logo.webp" alt="TLHP" class="logo-img">
            <div class="logo-text">THE LIVING HISTORY PROJECT</div>
        </div>

        <!-- Login / Register tabs -->
        <div class="tab-buttons">
            <button id="loginTab" class="btn btn-dark-custom btn-sm ">Login</button>
            <button id="registerTab" class="btn btn-outline-dark btn-sm">Register</button>
        </div>

        <!-- Card with forms -->
        <div class="auth-card">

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

            <!-- LOGIN FORM -->
            <form id="loginForm" action="login.php" method="post">
                <div class="mb-2">
                    <label class="form-label mb-1">Username or Email Address</label>
                    <input type="text" name="login_id" class="form-control form-control-sm" required>
                </div>
                <div class="mb-2">
                    <label class="form-label mb-1">Password</label>
                    <input type="password" name="password" class="form-control form-control-sm" required>
                </div>

                <div class="remember-row">
                    <div class="form-check small-link">
                        <input class="form-check-input" type="checkbox" id="rememberMe" name="remember_me">
                        <label class="form-check-label" for="rememberMe">
                            Remember Me
                        </label>
                    </div>
                    <a href="forgot_password.php" class="small-link text-decoration-none text-muted">Forgot password?</a>
                </div>

                <button type="submit" class="btn btn-dark-custom w-100 btn-sm">Log In</button>
            </form>

            <!-- REGISTER FORM -->
            <form id="registerForm" action="register.php" method="post" class="d-none mt-1">
                <div class="mb-2">
                    <label class="form-label mb-1">Username</label>
                    <input type="text" name="username" class="form-control form-control-sm" required>
                </div>
                <div class="mb-2">
                    <label class="form-label mb-1">Email Address</label>
                    <input type="email" name="email" class="form-control form-control-sm" required>
                </div>
                <div class="mb-2">
                    <label class="form-label mb-1">Password</label>
                    <input type="password" name="password" class="form-control form-control-sm" required>
                </div>
                <div class="mb-3">
                    <label class="form-label mb-1">Confirm Password</label>
                    <input type="password" name="password_confirm" class="form-control form-control-sm" required>
                </div>
                <button type="submit" class="btn btn-dark-custom w-100 btn-sm">Register</button>
            </form>

        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>


</body>
</html>
