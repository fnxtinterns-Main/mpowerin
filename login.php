<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sign in to your MPowerIn account.">
    <title>Login | MPowerIn</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="assets/style.css?v=brand-palette-8">
</head>
<body class="login-page">
    <header class="site-header">
        <div class="container navbar">
            <a href="index.php" class="logo" aria-label="MPowerIn home">
                <img src="assets/mpowerin-logo.jpg" alt="MPowerIn - Unleash your potential">
            </a>
            <nav class="nav-links" aria-label="Main navigation">
                <a class="nav-link" href="index.php">Home</a>
                <a class="nav-link" href="apply.php">Apply</a>
                <a class="nav-link" href="companies.php">Companies</a>
                <a class="nav-link" href="counseling.php">Counseling</a>
                <a class="nav-link" href="about.php">About Us</a>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <a class="nav-link" href="dashboard.php">Dashboard</a>
                    <a class="nav-link" href="logout.php">Logout</a>
                <?php else: ?>
                    <a class="nav-link active" href="login.php" aria-current="page">Login</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="login-main">
        <section class="container login-layout" aria-labelledby="login-title">
            <div class="login-intro">
                <div>
                    <h1 id="login-title">Welcome back.</h1>
                    <p>Sign in to continue to your MPowerIn account.</p>
                </div>
                <p class="login-intro-note">Your next career step starts here.</p>
            </div>

            <div class="login-form-panel">
                <h2>Sign in</h2>
                <p class="login-preview-note">This sign-in preview is not connected to account authentication. Your details will not be sent or checked.</p>
                <form class="login-form" id="login-form">
                    <div class="login-field">
                        <label for="login-email">Email address</label>
                        <input id="login-email" name="email" type="email" autocomplete="email" required>
                    </div>
                    <div class="login-field">
                        <label for="login-password">Password</label>
                        <input id="login-password" name="password" type="password" autocomplete="current-password" required>
                    </div>
                    <button class="btn login-submit" id="login-submit" type="button">Sign in</button>
                </form>
                <p class="login-status" id="login-status" role="status" aria-live="polite" hidden></p>
                <p class="login-profile-prompt">Looking for opportunities? <a href="companies.php">Browse jobs</a>.</p>
            </div>
        </section>
    </main>

    <footer class="site-footer login-footer">
        <div class="container footer-grid">
            <div class="footer-col">
                <a href="index.php" class="logo" aria-label="MPowerIn home">
                    <img src="assets/mpowerin-logo.jpg" alt="MPowerIn - Unleash your potential">
                </a>
                <p>Connecting talent with opportunity across every career path.</p>
            </div>
            <div class="footer-col"><strong>Explore</strong><a href="index.php">Home</a><a href="apply.php">Apply</a><a href="companies.php">Companies</a><a href="counseling.php">Counseling</a></div>
            <div class="footer-col"><strong>Company</strong><a href="about.php">About Us</a><a href="mailto:support@mpowerin.com">Contact</a></div>
            <div class="footer-col"><strong>Connect</strong><a href="mailto:support@mpowerin.com">support@mpowerin.com</a><a href="tel:+918935910555">+91 89359 10555</a></div>
        </div>
        <div class="container footer-bottom"><span>&copy; <?= date('Y') ?> MPowerIn</span><span>All rights reserved</span></div>
    </footer>

    <script>
        const loginForm = document.getElementById('login-form');
        const loginStatus = document.getElementById('login-status');

        document.getElementById('login-submit').addEventListener('click', () => {
            if (!loginForm.reportValidity()) {
                return;
            }

            loginStatus.hidden = false;
            loginStatus.textContent = 'Sign-in is not connected yet. Your details were not sent.';
        });
    </script>
</body>
</html>