<?php
// logout.php
session_start();

// Unset all session variables
$_SESSION = array();

// If there's a session cookie, delete it
if (ini_get("session.use_cookies")) {
	$params = session_get_cookie_params();
	setcookie(session_name(), '', time() - 42000,
		$params["path"], $params["domain"],
		$params["secure"], $params["httponly"]
	);
}

// Destroy the session
session_unset();
session_destroy();

// Preferred redirect (absolute path) and exit
$redirect = '/index.php?msg=Logged out successfully';
if (!headers_sent()) {
	header('Location: ' . $redirect);
	exit;
}

// Fallback for when headers have already been sent
echo '<!doctype html><html><head>';
echo '<meta http-equiv="refresh" content="0;url=' . htmlspecialchars($redirect, ENT_QUOTES, 'UTF-8') . '">';
echo '<script>window.location.href = ' . json_encode($redirect) . ';</script>';
echo '</head><body>If you are not redirected, <a href="/index.php">click here</a>.</body></html>';
exit;
